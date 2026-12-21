<?php

namespace App\Http\Controllers;

use App\Models\Detection;
use App\Models\Violation;
use App\Support\Workflow;

class DashboardController extends Controller
{
    /** The home screen: a few big doors into the product, not a wall of figures (those live under Analyze). */
    public function __invoke()
    {
        $u = auth()->user();

        return view('dashboard', [
            'triage' => $u->hasRole('monitor', 'reviewer', 'manager', 'admin') ? Detection::where('status', 'triage')->count() : null,
            'open' => Violation::whereIn('status', Workflow::open())->count(),
            'overdue' => Violation::whereIn('status', Workflow::open())->where('sla_due_at', '<', now())->count(),
        ]);
    }
}
