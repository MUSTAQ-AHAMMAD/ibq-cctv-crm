<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Violation;
use App\Models\ViolationType;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $byStatus = Violation::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $overdue = Violation::whereIn('status', \App\Support\Workflow::open())->where('sla_due_at', '<', now())->count();

        $days = collect(range(29, 0))->map(fn ($d) => now()->subDays($d)->startOfDay());
        $perDay = Violation::where('created_at', '>=', $days->first())->get(['created_at'])
            ->countBy(fn ($v) => $v->created_at->format('Y-m-d'));
        $trend = $days->map(fn ($d) => (int) ($perDay[$d->format('Y-m-d')] ?? 0))->all();

        return view('dashboard', [
            'total' => $byStatus->sum(),
            'byStatus' => $byStatus,
            'overdue' => $overdue,
            'trend' => $trend,
            'byCompany' => Company::all()->map(fn ($c) => [$c, Violation::where('company_id', $c->id)->count()])->filter(fn ($r) => $r[1] > 0),
            'byType' => ViolationType::all()->map(fn ($t) => [$t, Violation::where('violation_type_id', $t->id)->count()]),
            'recent' => Violation::with(['branch', 'company', 'type'])->latest('id')->limit(6)->get(),
        ]);
    }
}
