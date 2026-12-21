<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Camera;
use Illuminate\Http\Request;

class LiveController extends Controller
{
    public function index(Request $request)
    {
        $branchId = (int) $request->query('branch');
        $cams = Camera::with('branch')->where('active', true)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('branch_id')->orderBy('name')->get();

        return view('live', [
            'cams' => $cams->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'branch' => $c->branch->label, 'kind' => $c->kind, 'url' => $c->stream_url]),
            'branches' => Branch::visibleTo($request->user())->orderBy('id')->get(),
            'branchId' => $branchId,
        ]);
    }
}
