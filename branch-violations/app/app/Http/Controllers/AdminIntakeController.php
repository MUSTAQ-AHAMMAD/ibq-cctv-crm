<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\IntakeKey;
use Illuminate\Http\Request;

class AdminIntakeController extends Controller
{
    public function index()
    {
        return view('admin.intake', ['keys' => IntakeKey::with('company')->latest('id')->get(), 'companies' => Company::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'company_id' => 'nullable|exists:companies,id']);
        [, $token] = IntakeKey::issue($data['name'], $data['company_id'] ?? null);

        return back()->with('token', $token)->with('ok', t('أُنشئ المفتاح. انسخه الآن: لن يظهر مرة أخرى.', 'Key created. Copy it now: it will not be shown again.'));
    }

    public function toggle(IntakeKey $key)
    {
        $key->update(['active' => ! $key->active]);

        return back();
    }
}
