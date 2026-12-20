<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Violation;
use App\Models\WorkflowRevision;
use App\Models\WorkflowStatus;
use App\Models\WorkflowTransition;
use App\Support\Workflow;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminWorkflowController extends Controller
{
    public function edit()
    {
        $statuses = WorkflowStatus::orderBy('position')->orderBy('id')->get();
        $transitions = WorkflowTransition::orderBy('position')->orderBy('id')->get();

        // Soft checks shown as warnings; the engine itself never gets stuck on them.
        $warnings = [];
        foreach ($statuses as $s) {
            $out = $transitions->filter(fn ($t) => in_array($s->key, $t->from_statuses, true));
            if ($s->kind === 'open' && $out->isEmpty()) {
                $warnings[] = t("الحالة «{$s->label_ar}» مفتوحة ولا يخرج منها أي إجراء", "Status \"{$s->label_en}\" is open but has no way out");
            }
            if ($s->kind === 'final' && $out->isNotEmpty()) {
                $warnings[] = t("الحالة «{$s->label_ar}» نهائية ولها إجراءات خارجة", "Status \"{$s->label_en}\" is final but has outgoing actions");
            }
            if (! $s->initial && $transitions->where('to_status', $s->key)->isEmpty()) {
                $warnings[] = t("الحالة «{$s->label_ar}» لا يمكن الوصول إليها", "Status \"{$s->label_en}\" can never be reached");
            }
        }

        return view('admin.workflow', [
            'statuses' => $statuses, 'transitions' => $transitions, 'warnings' => $warnings,
            'inUse' => Violation::withoutGlobalScopes()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'revisions' => WorkflowRevision::with('user')->latest('id')->limit(8)->get(),
        ]);
    }

    public function updateStatuses(Request $request)
    {
        $data = $request->validate([
            'statuses' => 'required|array',
            'statuses.*.label_ar' => 'required|string|max:80', 'statuses.*.label_en' => 'required|string|max:80',
            'statuses.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'statuses.*.kind' => ['required', Rule::in(['open', 'final'])],
            'statuses.*.sla_stage' => ['nullable', Rule::in(['review', 'response', 'approval'])],
            'statuses.*.track' => 'nullable|boolean',
            'statuses.*.position' => 'required|integer|between:0,99',
            'initial' => 'required|exists:workflow_statuses,id',
        ]);
        foreach ($data['statuses'] as $id => $row) {
            if ($row['kind'] === 'final' && ! empty($row['sla_stage'])) {
                return back()->withErrors(['statuses' => t('الحالة النهائية لا يمكن أن يكون لها مؤقّت SLA', 'A final status cannot run an SLA clock')])->withInput();
            }
        }
        $kindOfInitial = $data['statuses'][$data['initial']]['kind'] ?? null;
        if ($kindOfInitial !== 'open') {
            return back()->withErrors(['statuses' => t('الحالة الابتدائية يجب أن تكون مفتوحة', 'The initial status must be open')])->withInput();
        }
        foreach ($data['statuses'] as $id => $row) {
            WorkflowStatus::findOrFail($id)->update([
                'label_ar' => $row['label_ar'], 'label_en' => $row['label_en'], 'color' => $row['color'], 'kind' => $row['kind'],
                'sla_stage' => $row['sla_stage'] ?: null, 'track' => (bool) ($row['track'] ?? false), 'position' => $row['position'],
                'initial' => (int) $id === (int) $data['initial'],
            ]);
        }

        return $this->saved($request, t('تم حفظ الحالات', 'Statuses saved'), 'statuses');
    }

    public function storeStatus(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'regex:/^[a-z][a-z0-9_]{1,15}$/', 'unique:workflow_statuses,key'],
            'label_ar' => 'required|string|max:80', 'label_en' => 'required|string|max:80',
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'kind' => ['required', Rule::in(['open', 'final'])],
        ]);
        WorkflowStatus::create($data + ['sla_stage' => null, 'track' => false, 'position' => (int) WorkflowStatus::max('position') + 1]);

        return $this->saved($request, t('أُضيفت الحالة', 'Status added'), "add status {$data['key']}");
    }

    public function destroyStatus(Request $request, WorkflowStatus $status)
    {
        $uses = WorkflowTransition::all()->filter(fn ($t) => $t->to_status === $status->key || in_array($status->key, $t->from_statuses, true))->count();
        if ($status->initial || $uses || Violation::withoutGlobalScopes()->where('status', $status->key)->exists()) {
            return back()->withErrors(['statuses' => t('لا يمكن حذف حالة ابتدائية أو مستخدمة في إجراء أو مخالفة', 'Cannot delete an initial status, or one used by an action or a violation')]);
        }
        $status->delete();

        return $this->saved($request, t('حُذفت الحالة', 'Status removed'), "remove status {$status->key}");
    }

    public function updateTransitions(Request $request)
    {
        $data = $request->validate([
            'transitions' => 'required|array',
            'transitions.*.label_ar' => 'required|string|max:80', 'transitions.*.label_en' => 'required|string|max:80',
            'transitions.*.verb_ar' => 'required|string|max:80', 'transitions.*.verb_en' => 'required|string|max:80',
            'transitions.*.from_statuses' => 'required|array|min:1', 'transitions.*.from_statuses.*' => 'exists:workflow_statuses,key',
            'transitions.*.to_status' => 'required|exists:workflow_statuses,key',
            'transitions.*.roles' => 'required|array|min:1', 'transitions.*.roles.*' => Rule::in(User::ROLES),
            'transitions.*.requires_note' => 'nullable|boolean',
            'transitions.*.effect' => ['nullable', Rule::in(WorkflowTransition::EFFECTS)],
            'transitions.*.style' => ['nullable', Rule::in(['', 'd', 'w'])],
        ]);
        foreach ($data['transitions'] as $id => $row) {
            WorkflowTransition::findOrFail($id)->update($this->fields($row));
        }

        return $this->saved($request, t('تم حفظ الإجراءات', 'Actions saved'), 'actions');
    }

    public function storeTransition(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'regex:/^[a-z][a-z0-9_]{1,23}$/', 'unique:workflow_transitions,action'],
            'label_ar' => 'required|string|max:80', 'label_en' => 'required|string|max:80',
            'verb_ar' => 'required|string|max:80', 'verb_en' => 'required|string|max:80',
            'from_statuses' => 'required|array|min:1', 'from_statuses.*' => 'exists:workflow_statuses,key',
            'to_status' => 'required|exists:workflow_statuses,key',
            'roles' => 'required|array|min:1', 'roles.*' => Rule::in(User::ROLES),
            'requires_note' => 'nullable|boolean',
            'effect' => ['nullable', Rule::in(WorkflowTransition::EFFECTS)],
        ]);
        WorkflowTransition::create($this->fields($data) + ['action' => $data['action'], 'position' => (int) WorkflowTransition::max('position') + 1]);

        return $this->saved($request, t('أُضيف الإجراء', 'Action added'), "add action {$data['action']}");
    }

    public function destroyTransition(Request $request, WorkflowTransition $transition)
    {
        $transition->delete(); // past log rows keep their action key; the activity view falls back to it

        return $this->saved($request, t('حُذف الإجراء', 'Action removed'), "remove action {$transition->action}");
    }

    private function fields(array $r): array
    {
        return [
            'label_ar' => $r['label_ar'], 'label_en' => $r['label_en'], 'verb_ar' => $r['verb_ar'], 'verb_en' => $r['verb_en'],
            'from_statuses' => array_values($r['from_statuses']), 'to_status' => $r['to_status'], 'roles' => array_values($r['roles']),
            'requires_note' => (bool) ($r['requires_note'] ?? false), 'effect' => $r['effect'] ?? null, 'style' => $r['style'] ?? '',
        ];
    }

    private function saved(Request $request, string $msg, string $summary)
    {
        Workflow::flush();
        WorkflowRevision::create([
            'user_id' => $request->user()->id, 'summary' => $summary,
            'snapshot' => ['statuses' => WorkflowStatus::orderBy('position')->get()->toArray(), 'transitions' => WorkflowTransition::orderBy('position')->get()->toArray()],
        ]);

        return back()->with('ok', $msg);
    }
}
