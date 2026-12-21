<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Camera;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCameraController extends Controller
{
    public function index()
    {
        return view('admin.cameras', ['cameras' => Camera::with('branch')->orderBy('branch_id')->orderBy('name')->get(), 'branches' => Branch::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $d = $this->validated($request, null);
        $b = Branch::findOrFail($d['branch_id']);
        Camera::create($d + ['company_id' => $b->company_id, 'region_id' => $b->region_id]);

        return back()->with('ok', t('أُضيفت الكاميرا', 'Camera added'));
    }

    public function update(Request $request, Camera $camera)
    {
        $camera->update($this->validated($request, $camera));

        return back()->with('ok', t('حُفظت الكاميرا', 'Camera saved'));
    }

    private function validated(Request $request, ?Camera $camera): array
    {
        $d = $request->validate([
            'branch_id' => $camera ? 'prohibited' : 'required|exists:branches,id', // moving a camera would orphan its denormalised company/region
            'name' => ['required', 'string', 'max:100', Rule::unique('cameras', 'name')->where('branch_id', $camera?->branch_id ?? $request->input('branch_id'))->ignore($camera)],
            'kind' => ['required', Rule::in(Camera::KINDS)],
            'stream_url' => ['nullable', 'url:http,https', 'max:500'],
            'active' => 'nullable|boolean',
        ]);
        $d['active'] = (bool) ($d['active'] ?? false);
        $d['stream_url'] = ($d['stream_url'] ?? '') ?: null;

        return $d;
    }
}
