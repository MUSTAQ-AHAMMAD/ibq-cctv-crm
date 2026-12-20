<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PenaltyRule;
use App\Models\PointEntry;
use App\Models\SanctionLevel;
use App\Models\ViolationType;
use App\Support\Penalty\PenaltyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPenaltyController extends Controller
{
    public function edit()
    {
        return view('admin.penalties', [
            'types' => ViolationType::all(),
            'levels' => SanctionLevel::orderBy('min_points')->get(),
            'rules' => PenaltyRule::with('type')->orderBy('id')->get(),
            'branches' => Branch::orderBy('company_id')->orderBy('city_en')->get(),
            'manual' => PointEntry::where('source', 'manual')->with('branch')->latest('id')->limit(8)->get(),
        ]);
    }

    public function updateTypes(Request $request)
    {
        $data = $request->validate([
            'types' => 'required|array',
            'types.*.points' => 'required|integer|between:0,100',
            'types.*.points_valid_days' => 'required|integer|between:1,730',
        ]);
        foreach ($data['types'] as $id => $row) {
            ViolationType::findOrFail($id)->update($row);
        }

        return back()->with('ok', t('تم حفظ النقاط. تسري على المخالفات التي تصدر من الآن.', 'Points saved. They apply to violations issued from now on.'));
    }

    public function updateLevels(Request $request)
    {
        $data = $request->validate([
            'levels' => 'required|array',
            'levels.*.min_points' => 'required|integer|between:1,1000',
            'levels.*.label_ar' => 'required|string|max:120',
            'levels.*.label_en' => 'required|string|max:120',
            'levels.*.refer_hr' => 'nullable|boolean',
        ]);
        $mins = array_column($data['levels'], 'min_points');
        if (count($mins) !== count(array_unique($mins))) {
            return back()->withErrors(['levels' => t('لا يمكن تكرار الحد الأدنى', 'Thresholds must be unique')])->withInput();
        }
        foreach ($data['levels'] as $id => $row) {
            SanctionLevel::findOrFail($id)->update($row + ['refer_hr' => false]);
        }

        return back()->with('ok', t('تم حفظ سلّم العقوبات', 'Sanction ladder saved'));
    }

    public function storeLevel(Request $request)
    {
        $data = $request->validate([
            'min_points' => 'required|integer|between:1,1000|unique:sanction_levels,min_points',
            'label_ar' => 'required|string|max:120', 'label_en' => 'required|string|max:120', 'refer_hr' => 'nullable|boolean',
        ]);
        SanctionLevel::create($data + ['refer_hr' => false]);

        return back()->with('ok', t('أُضيف المستوى', 'Level added'));
    }

    public function destroyLevel(SanctionLevel $level)
    {
        $level->delete(); // branches.sanction_level_id is set null; the next sync recomputes it

        return back()->with('ok', t('حُذف المستوى', 'Level removed'));
    }

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'name_ar' => 'required|string|max:120', 'name_en' => 'required|string|max:120',
            'event' => ['required', Rule::in(PenaltyRule::EVENTS)],
            'violation_type_id' => 'nullable|exists:violation_types,id',
            'severity' => ['nullable', Rule::in(['high', 'medium', 'low'])],
            'min_repeats' => 'nullable|integer|between:2,50',
            'window_days' => 'required|integer|between:1,730',
            'points' => 'required|integer|between:-100,100|not_in:0',
            'notify_manager' => 'nullable|boolean',
        ]);
        PenaltyRule::create($data + ['notify_manager' => false]);

        return back()->with('ok', t('أُضيفت القاعدة', 'Rule added'));
    }

    public function toggleRule(PenaltyRule $rule)
    {
        $rule->update(['active' => ! $rule->active]);

        return back();
    }

    public function destroyRule(PenaltyRule $rule)
    {
        $rule->delete();

        return back()->with('ok', t('حُذفت القاعدة', 'Rule removed'));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'points' => 'required|integer|between:-100,100|not_in:0',
            'reason' => 'required|string|max:200',
        ]);
        PenaltyService::manual(Branch::findOrFail($data['branch_id']), $data['points'], $data['reason'], $request->user());

        return back()->with('ok', t('سُجّل التعديل', 'Adjustment recorded'));
    }
}
