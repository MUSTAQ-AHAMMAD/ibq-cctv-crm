<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Detection;
use App\Models\DetectionMedia;
use App\Models\Evidence;
use App\Models\ViolationType;
use App\Support\ViolationFactory;
use App\Support\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TriageController extends Controller
{
    private const PER_COLUMN = 30;

    private function days(Request $r): int
    {
        return in_array((int) $r->query('days'), [7, 30, 90], true) ? (int) $r->query('days') : 30;
    }

    private function by(Request $r): string
    {
        return $r->query('by') === 'branch' ? 'branch' : 'type';
    }

    /** Groups of detections still waiting for triage, oldest first. */
    public function index(Request $request)
    {
        $by = $this->by($request);
        $col = $by === 'branch' ? 'branch_id' : 'violation_type_id';
        $since = now()->subDays($this->days($request));

        $groups = Detection::where('status', 'triage')->where('detected_at', '>=', $since)
            ->selectRaw("$col as gid, count(*) as open, min(detected_at) as oldest, max(detected_at) as newest")->groupBy($col)
            ->when($request->query('q'), fn ($q, $s) => $q->whereIn($col, $by === 'branch'
                ? Branch::where('name_en', 'like', "%$s%")->orWhere('name_ar', 'like', "%$s%")->orWhere('city_en', 'like', "%$s%")->orWhere('city_ar', 'like', "%$s%")->pluck('id')
                : ViolationType::where('name_en', 'like', "%$s%")->orWhere('name_ar', 'like', "%$s%")->pluck('id')))
            ->get();
        $names = $by === 'branch' ? Branch::whereIn('id', $groups->pluck('gid'))->get()->keyBy('id') : ViolationType::whereIn('id', $groups->pluck('gid'))->get()->keyBy('id');
        $sort = $request->query('sort');
        $groups = $groups->map(function ($g) use ($names, $col, $since) {
            $g->name = $names[$g->gid]->label ?? $names[$g->gid]->name;
            $g->thumbs = DetectionMedia::whereHas('detection', fn ($q) => $q->where('status', 'triage')->where($col, $g->gid)->where('detected_at', '>=', $since))
                ->where('mime', 'like', 'image/%')->latest('id')->limit(3)->pluck('id');

            return $g;
        })->sortBy(match ($sort) { 'open' => fn ($g) => -$g->open, 'newest' => fn ($g) => -strtotime($g->newest), 'name' => fn ($g) => $g->name, default => fn ($g) => strtotime($g->oldest) })->values();

        return view('triage.index', ['groups' => $groups, 'by' => $by, 'days' => $this->days($request), 'sort' => $sort, 'totalOpen' => $groups->sum('open')]);
    }

    /** Kanban for one group: Triage | Dismissed | one column per workflow status of the escalated violations. */
    public function board(Request $request, string $by, int $id)
    {
        abort_unless(in_array($by, ['type', 'branch'], true), 404);
        $col = $by === 'branch' ? 'branch_id' : 'violation_type_id';
        $group = $by === 'branch' ? Branch::visibleTo($request->user())->findOrFail($id) : ViolationType::findOrFail($id);
        $since = now()->subDays($this->days($request));

        $base = Detection::where($col, $id)->where('detected_at', '>=', $since)
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('external_id', 'like', "%$s%")->orWhere('camera', 'like', "%$s%")))
            ->with(['branch', 'type', 'violation:id,ref,status', 'media' => fn ($m) => $m->where('mime', 'like', 'image/%')])->withCount('media');

        $columns = collect([
            ['key' => 'triage', 'label' => t('الفرز', 'Triage'), 'color' => '#0f172a'],
            ['key' => 'dismissed', 'label' => t('مستبعدة', 'Dismissed'), 'color' => '#64748b'],
        ])->concat(Workflow::statuses()->map(fn ($s) => ['key' => $s->key, 'label' => $s->label, 'color' => $s->color])->values());

        $cards = $columns->mapWithKeys(function ($c) use ($base) {
            $q = (clone $base)->latest('detected_at');
            match ($c['key']) {
                'triage', 'dismissed' => $q->where('status', $c['key']),
                default => $q->where('status', 'escalated')->whereHas('violation', fn ($v) => $v->withoutGlobalScopes()->where('status', $c['key'])),
            };

            return [$c['key'] => ['total' => (clone $q)->count(), 'items' => $q->limit(self::PER_COLUMN)->get()]];
        });

        return view('triage.board', ['by' => $by, 'group' => $group, 'groupName' => $group->label ?? $group->name, 'columns' => $columns, 'cards' => $cards,
            'days' => $this->days($request), 'perColumn' => self::PER_COLUMN]);
    }

    public function show(Request $request, Detection $detection)
    {
        $detection->load(['branch.region', 'company', 'type', 'media', 'violation', 'handler']);
        $by = $this->by($request);
        $col = $by === 'branch' ? 'branch_id' : 'violation_type_id';
        $ids = Detection::where('status', 'triage')->where($col, $detection->$col)->orderBy('detected_at', 'desc')->orderBy('id')->pluck('id');
        $i = $ids->search($detection->id);

        return view('triage.show', [
            'd' => $detection, 'by' => $by, 'pos' => $i === false ? null : $i + 1, 'total' => $ids->count(),
            'prev' => $i ? $ids[$i - 1] : null, 'next' => $i !== false ? ($ids[$i + 1] ?? null) : null,
        ]);
    }

    public function escalate(Request $request, int $id)
    {
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $user = $request->user();

        $violation = DB::transaction(function () use ($id, $data, $user) {
            $d = Detection::lockForUpdate()->findOrFail($id);
            abort_unless($d->status === 'triage', 409, t('تمت معالجة هذا الرصد بالفعل', 'This detection was already handled'));
            $d->load('branch', 'media');

            $desc = trim($d->title.($d->camera ? " — {$d->camera}" : '')."\n".($data['note'] ?? ''));
            $v = ViolationFactory::create($d->branch, $d->violation_type_id, $d->detected_at, $desc, $user->id);
            foreach ($d->media as $m) { // shortcut: evidence rows point at the same private file instead of copying it
                Evidence::create(['violation_id' => $v->id, 'kind' => 'observation', 'path' => $m->path, 'original_name' => $m->original_name,
                    'mime' => $m->mime, 'size' => $m->size, 'sha256' => $m->sha256, 'uploaded_by' => $user->id]);
            }
            ViolationFactory::announce($v);
            $d->update(['status' => 'escalated', 'violation_id' => $v->id, 'handled_by' => $user->id, 'handled_at' => now()]);

            return $v;
        });

        return redirect()->route('violations.show', $violation)->with('ok', t('صُعّد الرصد إلى مخالفة بانتظار المراجعة', 'Escalated to a violation awaiting review'));
    }

    public function dismiss(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'required|string|max:300']);

        DB::transaction(function () use ($id, $data, $request) {
            $d = Detection::lockForUpdate()->findOrFail($id);
            abort_unless($d->status === 'triage', 409, t('تمت معالجة هذا الرصد بالفعل', 'This detection was already handled'));
            $d->update(['status' => 'dismissed', 'dismiss_reason' => $data['reason'], 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        });

        return redirect()->route('triage.board', ['by' => 'type', 'id' => Detection::findOrFail($id)->violation_type_id])->with('ok', t('استُبعد الرصد', 'Detection dismissed'));
    }

    public function media(DetectionMedia $media)
    {
        Detection::findOrFail($media->detection_id); // org scope check: 404 outside the user's scope

        return Storage::disk('local')->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
