<?php

namespace App\Http\Controllers;

use App\Models\Detection;
use App\Models\PointEntry;
use App\Models\Violation;
use App\Support\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $days = (int) $from->diffInDays($to) + 1;
        $pFrom = $from->subDays($days);
        $pTo = $from->subSecond();
        $user = $request->user();
        $seesDetections = $user->hasRole('monitor', 'reviewer', 'manager', 'admin');
        $seesPoints = ! $user->hasRole('monitor');

        $m = fn ($a, $b) => $this->metrics($a, $b, $seesDetections, $seesPoints);
        $cur = $m($from, $to);
        $prev = $m($pFrom, $pTo);

        $rows = Violation::whereBetween('observed_at', [$from, $to])->with(['type', 'branch'])->get(['id', 'violation_type_id', 'branch_id', 'observed_at']);
        $perDay = $rows->countBy(fn ($v) => $v->observed_at->format('Y-m-d'));
        $series = collect(range(0, $days - 1))->map(fn ($i) => (int) ($perDay[$from->addDays($i)->format('Y-m-d')] ?? 0))->all();

        return view('analytics', [
            'from' => $from, 'to' => $to, 'pFrom' => $pFrom, 'pTo' => $pTo, 'days' => $days,
            'cur' => $cur, 'prev' => $prev, 'series' => $series,
            'byType' => $rows->groupBy('violation_type_id')->map(fn ($g) => [$g->first()->type->name, $g->count()])->sortByDesc(1)->values(),
            'byBranch' => $rows->groupBy('branch_id')->map(fn ($g) => [$g->first()->branch->label, $g->count(), $g->first()->branch_id])->sortByDesc(1)->take(10)->values(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $name = 'violations_'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($from, $to) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF"); // BOM so Excel reads Arabic as UTF-8
            fputcsv($o, ['ref', 'branch_code', 'branch', 'company', 'type', 'observed_at_utc', 'status', 'issued_at_utc', 'closed_at_utc']);
            // CSV injection: a cell starting with = + - @ would run as a formula in Excel.
            $safe = fn ($s) => is_string($s) && $s !== '' && str_contains("=+-@\t\r", $s[0]) ? "'".$s : $s;
            Violation::whereBetween('observed_at', [$from, $to])->with(['branch', 'company', 'type'])->orderBy('id')->chunk(500, function ($chunk) use ($o, $safe) {
                foreach ($chunk as $v) {
                    fputcsv($o, array_map($safe, [$v->ref, $v->branch->code, $v->branch->name, $v->company->name, $v->type->name, $v->observed_at->format('Y-m-d H:i'),
                        Workflow::label($v->status), $v->issued_at?->format('Y-m-d H:i'), $v->closed_at?->format('Y-m-d H:i')]));
                }
            });
            fclose($o);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} inclusive range, at most a year. shortcut: days are UTC, not branch-local; upgrade if reports must match branch midnight. */
    private function range(Request $request): array
    {
        $v = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $to = CarbonImmutable::parse($v['to'] ?? now()->toDateString(), 'UTC')->endOfDay();
        $from = CarbonImmutable::parse($v['from'] ?? $to->subDays(29)->toDateString(), 'UTC')->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }
        if ($from->diffInDays($to) > 365) {
            $from = $to->subDays(365)->startOfDay();
        }

        return [$from, $to];
    }

    private function metrics($a, $b, bool $detections, bool $points): array
    {
        $closed = Violation::whereBetween('closed_at', [$a, $b])->get(['observed_at', 'closed_at']);
        $r = [
            'violations' => Violation::whereBetween('observed_at', [$a, $b])->count(),
            'closed' => $closed->count(),
            'avg_close_days' => $closed->isEmpty() ? null : round($closed->avg(fn ($v) => $v->observed_at->diffInHours($v->closed_at)) / 24, 1),
        ];
        if ($detections) {
            $r['detections'] = Detection::whereBetween('detected_at', [$a, $b])->count();
            $r['escalated'] = Detection::where('status', 'escalated')->whereBetween('handled_at', [$a, $b])->count();
            $r['dismissed'] = Detection::where('status', 'dismissed')->whereBetween('handled_at', [$a, $b])->count();
        }
        if ($points) {
            $r['points'] = (int) PointEntry::where('points', '>', 0)->whereBetween('awarded_at', [$a, $b])->sum('points');
        }

        return $r;
    }
}
