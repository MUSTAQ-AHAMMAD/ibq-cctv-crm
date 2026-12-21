<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchResponse;
use App\Models\Company;
use App\Models\Evidence;
use App\Models\StatusLog;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Support\Sla\EscalationService;
use App\Support\Sla\SlaService;
use App\Support\ViolationFactory;
use App\Support\Workflow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ViolationController extends Controller
{
    private const FILE_RULES = 'file|mimes:jpg,jpeg,png,webp,mp4,pdf|max:204800';

    /** Named queues = a status filter + the roles that work them. */

    public function index(Request $request)
    {
        $status = $request->query('queue') ? Workflow::queue($request->query('queue')) : $request->query('status');
        $q = Violation::with(['branch', 'company', 'type', 'evidence'])
            ->when($status && Workflow::statuses()->has($status), fn ($q) => $q->where('status', $status))
            ->when($request->query('overdue'), fn ($q) => $q->whereIn('status', Workflow::open())->where('sla_due_at', '<', now()))
            ->when($request->integer('company'), fn ($q, $c) => $q->where('company_id', $c))
            ->when($request->integer('type'), fn ($q, $t) => $q->where('violation_type_id', $t))
            ->when($request->query('q'), function ($q, $s) {
                $like = '%'.addcslashes($s, '%_\\').'%';
                $q->where(fn ($w) => $w->where('ref', 'like', $like)
                    ->orWhereHas('branch', fn ($b) => $b->where('name_ar', 'like', $like)->orWhere('name_en', 'like', $like)
                        ->orWhere('city_ar', 'like', $like)->orWhere('city_en', 'like', $like)));
            })
            ->latest('id');

        return view('violations.index', [
            'violations' => $q->paginate(12)->withQueryString(),
            'companies' => Company::all(),
            'types' => ViolationType::all(),
            'counts' => Violation::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'queue' => $request->query('queue'),
            'status' => $status,
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->hasRole('monitor', 'admin'), 403);

        return view('violations.create', [
            'branches' => Branch::visibleTo($request->user())->with('company')->orderBy('company_id')->orderBy('city_en')->get(),
            'types' => ViolationType::all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasRole('monitor', 'admin'), 403);

        $data = $request->validate([
            'branch_id' => ['required', Rule::in(Branch::visibleTo($user)->pluck('id'))],
            'observed_at' => 'required|date|before_or_equal:now +1 day',
            'items' => 'required|array|min:1|max:10',
            'items.*.violation_type_id' => 'required|exists:violation_types,id',
            'items.*.description' => 'nullable|string|max:4000',
            'items.*.files' => 'array|max:10',
            'items.*.files.*' => self::FILE_RULES,
        ]);

        $branch = Branch::findOrFail($data['branch_id']);
        // The form is in branch-local time; store UTC.
        $observed = Carbon::parse($data['observed_at'], $branch->timezone)->utc();

        $first = DB::transaction(function () use ($data, $branch, $observed, $user, $request) {
            $first = null;
            foreach ($data['items'] as $i => $item) {
                $v = ViolationFactory::create($branch, $item['violation_type_id'], $observed, $item['description'] ?? null, $user->id);
                foreach ($request->file("items.$i.files", []) as $file) {
                    $this->storeEvidence($v, $file, 'observation', $user->id);
                }
                ViolationFactory::announce($v);
                $first ??= $v;
            }

            return $first;
        });

        return redirect()->route('violations.show', $first)->with('ok', t('تم رفع الرصد وهو بانتظار المراجعة', 'Observation submitted and awaiting review'));
    }

    public function show(Violation $violation)
    {
        $violation->load(['branch.region', 'company', 'type', 'creator', 'reviewer', 'evidence', 'responses.user', 'logs.user', 'escalations', 'pointEntries']);

        return view('violations.show', [
            'v' => $violation,
            'actions' => Workflow::available(auth()->user(), $violation),
        ]);
    }

    public function transition(Request $request, Violation $violation, string $action)
    {
        abort_unless(Workflow::transitions()->has($action) && Workflow::can($request->user(), $violation, $action), 403);

        $request->validate([
            'note' => [Workflow::requiresNote($action) ? 'required' : 'nullable', 'string', 'max:4000'],
            'files' => 'array|max:10',
            'files.*' => self::FILE_RULES,
        ]);

        DB::transaction(function () use ($request, $violation, $action) {
            $user = $request->user();
            Workflow::apply($violation, $user, $action, $request->input('note'));

            if ($action === 'respond') { // shortcut: the branch-response form and proof upload are tied to the 'respond' action key
                BranchResponse::create(['violation_id' => $violation->id, 'user_id' => $user->id, 'action_taken' => $request->input('note')]);
                foreach ($request->file('files', []) as $file) {
                    $this->storeEvidence($violation, $file, 'proof', $user->id);
                }
            }
        });

        return redirect()->route('violations.show', $violation)->with('ok', t('تم تنفيذ الإجراء', 'Done'));
    }

    private function storeEvidence(Violation $v, UploadedFile $file, string $kind, int $userId): void
    {
        Evidence::create([
            'violation_id' => $v->id,
            'kind' => $kind,
            'path' => $file->store("evidence/{$v->id}"), // private disk, served only through EvidenceController
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'mime' => $file->getMimeType() ?: 'application/octet-stream', // sniffed from content, not the client header
            'size' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $userId,
        ]);
    }
}
