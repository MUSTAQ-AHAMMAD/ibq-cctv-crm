<?php

namespace App\Http\Controllers;

use App\Models\EscalationStep;
use App\Models\Holiday;
use App\Models\SlaRule;
use App\Models\ViolationType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminSlaController extends Controller
{
    public function edit()
    {
        return view('admin.sla', [
            'types' => ViolationType::all(),
            'rules' => SlaRule::all()->groupBy('violation_type_id')->map->keyBy('stage'),
            'steps' => EscalationStep::orderBy('threshold_percent')->get(),
            'holidays' => Holiday::orderBy('date')->get(),
        ]);
    }

    public function updateRules(Request $request)
    {
        $data = $request->validate([
            'rules' => 'required|array',
            'rules.*' => 'array',
            'rules.*.*' => 'required|integer|between:1,60',
        ]);
        $types = ViolationType::pluck('id')->all();
        foreach ($data['rules'] as $typeId => $stages) {
            abort_unless(in_array((int) $typeId, $types, true), 422);
            foreach ($stages as $stage => $days) {
                abort_unless(in_array($stage, SlaRule::STAGES, true), 422);
                SlaRule::updateOrCreate(['violation_type_id' => $typeId, 'stage' => $stage], ['business_days' => $days]);
            }
        }

        return back()->with('ok', t('تم حفظ المواعيد. تسري على المراحل التي تبدأ من الآن.', 'Deadlines saved. They apply to stages that start from now on.'));
    }

    /** shortcut: editing thresholds while items are in flight can re-fire or skip steps for those items; acceptable for now. */
    public function updateSteps(Request $request)
    {
        $data = $request->validate([
            'steps' => 'required|array',
            'steps.*.threshold_percent' => 'required|integer|between:1,500',
            'steps.*.targets' => 'required|array|min:1',
            'steps.*.targets.*' => Rule::in(EscalationStep::TARGETS),
            'steps.*.triggers_penalty' => 'nullable|boolean',
        ]);
        $thresholds = array_column($data['steps'], 'threshold_percent');
        if (count($thresholds) !== count(array_unique($thresholds))) {
            return back()->withErrors(['steps' => t('لا يمكن تكرار النسبة نفسها', 'Thresholds must be unique')])->withInput();
        }
        foreach ($data['steps'] as $id => $s) {
            EscalationStep::findOrFail($id)->update(['threshold_percent' => $s['threshold_percent'], 'targets' => array_values($s['targets']), 'triggers_penalty' => (bool) ($s['triggers_penalty'] ?? false)]);
        }

        return back()->with('ok', t('تم حفظ سلّم التصعيد', 'Escalation ladder saved'));
    }

    public function storeStep(Request $request)
    {
        $data = $request->validate([
            'threshold_percent' => 'required|integer|between:1,500|unique:escalation_steps,threshold_percent',
            'targets' => 'required|array|min:1',
            'targets.*' => Rule::in(EscalationStep::TARGETS),
            'label_ar' => 'required|string|max:120',
            'label_en' => 'required|string|max:120',
            'triggers_penalty' => 'nullable|boolean',
        ]);
        $data['triggers_penalty'] = (bool) ($data['triggers_penalty'] ?? false);
        EscalationStep::create($data);

        return back()->with('ok', t('أُضيفت الخطوة', 'Step added'));
    }

    public function destroyStep(EscalationStep $step)
    {
        $step->delete();

        return back()->with('ok', t('حُذفت الخطوة', 'Step removed'));
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate(['date' => 'required|date', 'country' => 'nullable|string|size:2', 'name' => 'required|string|max:120']);
        $data['country'] = $data['country'] ? strtoupper($data['country']) : null;
        Holiday::firstOrCreate(['date' => $data['date'], 'country' => $data['country']], ['name' => $data['name']]);

        return back()->with('ok', t('أُضيفت العطلة', 'Holiday added'));
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('ok', t('حُذفت العطلة', 'Holiday removed'));
    }
}
