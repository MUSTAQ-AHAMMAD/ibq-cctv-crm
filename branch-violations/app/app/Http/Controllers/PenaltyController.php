<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PointEntry;
use App\Models\SanctionEvent;
use Illuminate\Http\Request;

class PenaltyController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::visibleTo($request->user())->with(['company', 'sanctionLevel'])
            ->withSum(['points as active_points' => fn ($q) => $q->active()], 'points')
            ->orderByDesc('active_points')->orderBy('id')->paginate(15);

        return view('penalties.index', [
            'branches' => $branches,
            'totalActive' => (int) PointEntry::active()->sum('points'),
            'sanctioned' => Branch::visibleTo($request->user())->whereNotNull('sanction_level_id')->count(),
            'recent' => SanctionEvent::with(['branch.company', 'level'])->latest('id')->limit(6)->get(),
        ]);
    }

    public function branch(Request $request, int $id)
    {
        $branch = Branch::visibleTo($request->user())->with(['company', 'region', 'sanctionLevel'])->findOrFail($id);

        return view('penalties.branch', [
            'branch' => $branch,
            'entries' => PointEntry::where('branch_id', $branch->id)->with('violation')->latest('awarded_at')->latest('id')->paginate(15),
            'active' => (int) PointEntry::where('branch_id', $branch->id)->active()->sum('points'),
            'events' => SanctionEvent::where('branch_id', $branch->id)->with('level')->latest('id')->limit(10)->get(),
        ]);
    }
}
