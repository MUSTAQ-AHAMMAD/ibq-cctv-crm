<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Detection;
use App\Models\PointEntry;
use App\Models\SanctionEvent;
use App\Models\Violation;
use App\Support\Workflow;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $since = now()->subDays($days);
        $count = Violation::where('observed_at', '>=', $since)->selectRaw('branch_id, count(*) n')->groupBy('branch_id')->pluck('n', 'branch_id');
        $open = Violation::whereIn('status', Workflow::open())->selectRaw('branch_id, count(*) n')->groupBy('branch_id')->pluck('n', 'branch_id');
        $triage = $request->user()->hasRole('monitor', 'reviewer', 'manager', 'admin')
            ? Detection::where('status', 'triage')->selectRaw('branch_id, count(*) n')->groupBy('branch_id')->pluck('n', 'branch_id') : collect();

        $branches = Branch::visibleTo($request->user())->with('company')->orderBy('id')->get()->map(function ($b) use ($count, $open, $triage) {
            $b->n = (int) ($count[$b->id] ?? 0);
            $b->open = (int) ($open[$b->id] ?? 0);
            $b->triage = (int) ($triage[$b->id] ?? 0);

            return $b;
        });

        return view('map', ['branches' => $branches, 'days' => $days, 'max' => max(1, (int) $branches->max('n'))]);
    }

    /** One branch's history in a single feed: violations, CCTV detections, sanctions and point entries. */
    public function branch(Request $request, int $id)
    {
        $branch = Branch::visibleTo($request->user())->with(['company', 'region', 'sanctionLevel'])->findOrFail($id);
        $user = $request->user();
        $ev = collect();

        foreach (Violation::where('branch_id', $id)->with('type')->latest('observed_at')->limit(60)->get() as $v) {
            $ev->push(['at' => $v->observed_at, 'kind' => 'violation', 'title' => $v->ref.' · '.$v->type->name, 'sub' => Workflow::label($v->status), 'url' => route('violations.show', $v)]);
        }
        if ($user->hasRole('monitor', 'reviewer', 'manager', 'admin')) {
            foreach (Detection::where('branch_id', $id)->latest('detected_at')->limit(60)->get() as $d) {
                $ev->push(['at' => $d->detected_at, 'kind' => 'detection', 'title' => $d->title, 'sub' => ['triage' => t('بانتظار الفرز', 'Awaiting triage'), 'dismissed' => t('مستبعد', 'Dismissed'), 'escalated' => t('مصعّد', 'Escalated')][$d->status], 'url' => route('triage.show', $d)]);
            }
        }
        if (! $user->hasRole('monitor')) {
            foreach (SanctionEvent::where('branch_id', $id)->with('level')->latest('triggered_at')->limit(30)->get() as $s) {
                $ev->push(['at' => $s->triggered_at, 'kind' => 'sanction', 'title' => $s->level->label, 'sub' => $s->points.' '.t('نقطة', 'pts'), 'url' => route('penalties.branch', $id)]);
            }
        }

        return view('branch', [
            'branch' => $branch,
            'events' => $ev->sortByDesc('at')->take(80)->values(),
            'active' => $user->hasRole('monitor') ? null : (int) PointEntry::where('branch_id', $id)->active()->sum('points'),
        ]);
    }
}
