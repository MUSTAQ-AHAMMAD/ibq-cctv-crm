<?php

namespace App\Support\Sla;

use App\Models\Holiday;
use App\Models\SlaRule;
use App\Models\Violation;
use Carbon\CarbonInterface;

class SlaService
{
    public static function businessDays(Violation $v, string $stage): int
    {
        return (int) (SlaRule::where('violation_type_id', $v->violation_type_id)->where('stage', $stage)->value('business_days') ?? 3);
    }

    /**
     * (Re)start the SLA clock for the violation's current status. Sets attributes only; caller saves.
     * Call whenever the status changes or the violation is created.
     */
    public static function begin(Violation $v, ?CarbonInterface $at = null): void
    {
        $stage = \App\Support\Workflow::stage($v->status);
        $v->escalation_level = 0;

        if (! $stage) {
            $v->sla_stage = $v->sla_started_at = $v->sla_due_at = null;

            return;
        }
        $at ??= now();
        $v->loadMissing('branch.region');
        $b = $v->branch;
        // shortcut: holiday lookup per call; cache per country if this ever shows in a profile.
        $holidays = Holiday::where(fn ($q) => $q->whereNull('country')->orWhere('country', $b->region->country))
            ->whereBetween('date', [$at->copy()->toDateString(), $at->copy()->addDays(90)->toDateString()])
            ->pluck('date')->map(fn ($d) => $d->format('Y-m-d'))->all();

        $v->sla_stage = $stage;
        $v->sla_started_at = $at;
        $v->sla_due_at = BusinessCalendar::add($at, self::businessDays($v, $stage), $b->timezone, array_map('intval', explode(',', $b->weekend)), $holidays);
    }

    /** Percent of the current stage's allowed time that has elapsed (can exceed 100), or null if no clock runs. */
    public static function percent(Violation $v, ?CarbonInterface $now = null): ?float
    {
        if (! $v->sla_started_at || ! $v->sla_due_at) {
            return null;
        }
        $now ??= now();
        $total = max(1, $v->sla_due_at->getTimestamp() - $v->sla_started_at->getTimestamp());

        return max(0, ($now->getTimestamp() - $v->sla_started_at->getTimestamp()) / $total * 100);
    }
}
