<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrgController extends Controller
{
    private const COUNTRIES = ['SA', 'AE', 'OM', 'KW', 'BH'];

    public function index()
    {
        return view('admin.org', [
            'companies' => Company::withCount('branches')->orderBy('id')->get(),
            'regions' => Region::withCount('branches')->orderBy('country')->orderBy('id')->get(),
            'branches' => Branch::with(['company', 'region'])->orderBy('company_id')->orderBy('id')->paginate(25),
            'allCompanies' => Company::orderBy('id')->get(),
            'allRegions' => Region::orderBy('country')->orderBy('id')->get(),
            'countries' => self::COUNTRIES,
        ]);
    }

    public function storeCompany(Request $request)
    {
        Company::create($request->validate($this->companyRules()));

        return back()->with('ok', t('أُضيفت الشركة', 'Company added'));
    }

    public function updateCompany(Request $request, Company $company)
    {
        $company->update($request->validate($this->companyRules($company)));

        return back()->with('ok', t('حُفظت الشركة', 'Company saved'));
    }

    public function storeRegion(Request $request)
    {
        Region::create($request->validate($this->regionRules()));

        return back()->with('ok', t('أُضيفت المنطقة', 'Region added'));
    }

    public function updateRegion(Request $request, Region $region)
    {
        $region->update($request->validate($this->regionRules()));

        return back()->with('ok', t('حُفظت المنطقة', 'Region saved'));
    }

    public function storeBranch(Request $request)
    {
        Branch::create($request->validate($this->branchRules()) + ['weekend' => '5,6']);

        return back()->with('ok', t('أُضيف الفرع', 'Branch added'));
    }

    public function updateBranch(Request $request, Branch $branch)
    {
        $data = $request->validate($this->branchRules($branch));
        // Violations and points carry company/region copies; moving a branch that has history would orphan them.
        if (($data['company_id'] != $branch->company_id || $data['region_id'] != $branch->region_id)
            && ($branch->points()->withoutGlobalScopes()->exists() || \App\Models\Violation::withoutGlobalScopes()->where('branch_id', $branch->id)->exists())) {
            return back()->withErrors(['branch' => t('لا يمكن نقل فرع له مخالفات أو نقاط إلى شركة أو منطقة أخرى', 'A branch with violations or points cannot move to another company or region')]);
        }
        $branch->update($data);

        return back()->with('ok', t('حُفظ الفرع', 'Branch saved'));
    }

    private function companyRules(?Company $c = null): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:8', Rule::unique('companies', 'code')->ignore($c)],
            'name_ar' => 'required|string|max:120', 'name_en' => 'required|string|max:120',
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    private function regionRules(): array
    {
        return ['country' => ['required', Rule::in(self::COUNTRIES)], 'name_ar' => 'required|string|max:120', 'name_en' => 'required|string|max:120'];
    }

    private function branchRules(?Branch $b = null): array
    {
        return [
            'company_id' => 'required|exists:companies,id', 'region_id' => 'required|exists:regions,id',
            'code' => ['required', 'alpha_dash', 'max:16', Rule::unique('branches', 'code')->ignore($b)],
            'city_ar' => 'required|string|max:120', 'city_en' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120', 'name_en' => 'required|string|max:120',
            'timezone' => 'required|timezone:all',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'weekend' => ['sometimes', 'regex:/^[1-7](,[1-7])?$/'],
        ];
    }
}
