<?php

namespace App\Support\Sla;

use App\Models\EscalationEvent;
use App\Models\EscalationStep;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\SlaNotification;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EscalationService
{
    /** Role that owns each stage. */
    private const OWNER = ['review' => ['reviewer'], 'response' => ['supervisor'], 'approval' => ['manager']];

    /** @return Collection<int,User> */
    public static function recipients(Violation $v, array $targets): Collection
    {
        $roles = [];
        foreach ($targets as $t) {
            $roles = array_merge($roles, match ($t) {
                'owner' => self::OWNER[$v->sla_stage] ?? [],
                'manager' => ['manager'],
                'admin' => ['admin'],
                default => [],
            });
        }

        return $roles ? User::covering($v)->whereIn('role', array_unique($roles))->get() : collect();
    }

    /** T+0: tell the stage owner there is work waiting. */
    public static function assigned(Violation $v): void
    {
        self::recipients($v, ['owner'])->each(fn (User $u) => $u->notify(new SlaNotification($v, 'assigned')));
    }

    /**
     * Fire every step whose threshold has been reached and not yet fired for this stage run.
     * Safe to call repeatedly (unique key on escalation_events). @param Collection<int,EscalationStep> $steps
     * @return int steps fired
     */
    public static function process(Violation $v, Collection $steps, ?CarbonInterface $now = null): int
    {
        $pct = SlaService::percent($v, $now);
        if ($pct === null) {
            return 0;
        }
        $fired = 0;
        foreach ($steps as $i => $step) {
            if ($pct < $step->threshold_percent || $v->escalation_level > $i) {
                continue;
            }
            try {
                DB::transaction(function () use ($v, $step, $i, $pct) {
                    $users = self::recipients($v, $step->targets);
                    EscalationEvent::create([
                        'violation_id' => $v->id, 'escalation_step_id' => $step->id, 'stage' => $v->sla_stage,
                        'sla_started_at' => $v->sla_started_at, 'percent' => (int) round($pct), 'notified_user_ids' => $users->pluck('id')->all(),
                    ]);
                    $kind = $step->threshold_percent < 100 ? 'reminder' : ($step->threshold_percent == 100 ? 'overdue' : 'escalated');
                    $users->each(fn (User $u) => $u->notify(new SlaNotification($v, $kind, (int) round($pct))));
                    $v->forceFill(['escalation_level' => $i + 1])->saveQuietly();
                    if ($step->triggers_penalty) {
                        \App\Support\Penalty\PenaltyService::onSlaBreach($v);
                    }
                });
                $fired++;
            } catch (UniqueConstraintViolationException) {
                $v->forceFill(['escalation_level' => $i + 1])->saveQuietly(); // another worker already fired it
            }
        }

        return $fired;
    }
}
