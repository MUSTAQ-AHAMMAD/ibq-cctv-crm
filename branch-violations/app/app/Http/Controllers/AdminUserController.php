<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.users', [
            'users' => User::with(['company', 'branch'])->orderBy('id')->get(),
            'companies' => Company::orderBy('id')->get(), 'regions' => Region::orderBy('country')->orderBy('id')->get(), 'branches' => Branch::orderBy('company_id')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['password'] = $request->validate(['password' => ['required', Password::min(10)]])['password'];
        User::create($data);

        return back()->with('ok', t('أُضيف المستخدم', 'User added'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($request->filled('password')) {
            $data['password'] = $request->validate(['password' => [Password::min(10)]])['password'];
        }
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['active'])) {
            return back()->withErrors(['user' => t('لا يمكنك تعطيل حسابك أو خفض صلاحيتك', 'You cannot deactivate or demote your own account')]);
        }
        $user->update($data);

        return back()->with('ok', t('حُفظ المستخدم', 'User saved'));
    }

    private function validated(Request $request, ?User $user): array
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(User::ROLES)],
            'company_id' => 'nullable|exists:companies,id', 'region_id' => 'nullable|exists:regions,id', 'branch_id' => 'nullable|exists:branches,id',
            'active' => 'nullable|boolean', 'cameras' => 'nullable|string|max:1000',
        ]);
        $d['cameras'] = implode(',', array_filter(array_map('trim', explode(',', (string) ($d['cameras'] ?? '')))) ) ?: null;
        $d['active'] = (bool) ($d['active'] ?? false);
        // A branch supervisor must be pinned to a branch, otherwise "no scope" would mean every branch.
        abort_if($d['role'] === 'supervisor' && empty($d['branch_id']), 422, t('مشرف الفرع يحتاج فرعًا', 'A supervisor needs a branch'));

        return $d;
    }
}
