<?php

namespace App\Support;

use App\Models\StatusLog;
use App\Models\WorkflowStatus;
use App\Models\WorkflowTransition;
use App\Support\Penalty\PenaltyService;
use App\Support\Sla\EscalationService;
use App\Support\Sla\SlaService;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Database-defined workflow (tables workflow_statuses / workflow_transitions, edited in the admin designer).
 * The single code path that changes Violation::status. Reads are memoised per process; flush() after edits.
 */
class Workflow
{
    private static ?array $memo = null;

    public static function flush(): void
    {
        self::$memo = null;
    }

    private static function load(): array
    {
        return self::$memo ??= [
            'statuses' => WorkflowStatus::orderBy('position')->orderBy('id')->get()->keyBy('key'),
            'transitions' => WorkflowTransition::orderBy('position')->orderBy('id')->get()->keyBy('action'),
        ];
    }

    /** @return \Illuminate\Support\Collection<string, WorkflowStatus> */
    public static function statuses()
    {
        return self::load()['statuses'];
    }

    /** @return \Illuminate\Support\Collection<string, WorkflowTransition> */
    public static function transitions()
    {
        return self::load()['transitions'];
    }

    public static function initial(): string
    {
        return self::statuses()->firstWhere('initial', true)->key;
    }

    /** Statuses in which an SLA clock runs. */
    public static function open(): array
    {
        return self::statuses()->whereNotNull('sla_stage')->keys()->all();
    }

    public static function stage(string $status): ?string
    {
        return self::statuses()[$status]->sla_stage ?? null;
    }

    /** Status key whose SLA stage is $stage (the work queue for that stage), or null. */
    public static function queue(string $stage): ?string
    {
        return self::statuses()->firstWhere('sla_stage', $stage)?->key;
    }

    /** Status a closing transition leads to. */
    public static function closedKey(): ?string
    {
        return self::transitions()->firstWhere('effect', 'close')?->to_status;
    }

    public static function label(string $status): string
    {
        return self::statuses()[$status]->label ?? $status;
    }

    public static function color(string $status): string
    {
        return self::statuses()[$status]->color ?? '#64748b';
    }

    public static function can(User $user, Violation $v, string $action): bool
    {
        $t = self::transitions()[$action] ?? null;

        return $t && in_array($v->status, $t->from_statuses, true) && $user->hasRole(...$t->roles);
    }

    /** @return string[] actions the user may take now */
    public static function available(User $user, Violation $v): array
    {
        return self::transitions()->keys()->filter(fn ($a) => self::can($user, $v, $a))->values()->all();
    }

    public static function requiresNote(string $action): bool
    {
        return self::transitions()[$action]->requires_note;
    }

    public static function apply(Violation $v, User $user, string $action, ?string $note = null): Violation
    {
        if (! self::can($user, $v, $action)) {
            throw new InvalidArgumentException("Action '$action' not allowed");
        }
        $t = self::transitions()[$action];

        return DB::transaction(function () use ($v, $user, $action, $note, $t) {
            $from = $v->status;
            $v->status = $t->to_status;

            if ($t->effect === 'issue') {
                $v->reviewer_id = $user->id;
                $v->issued_at = now();
            }
            if ($t->effect === 'close') {
                $v->closed_at = now();
            }
            SlaService::begin($v); // new status => new SLA stage/clock
            $v->save();

            StatusLog::create([
                'violation_id' => $v->id,
                'user_id' => $user->id,
                'action' => $action,
                'from_status' => $from,
                'to_status' => $t->to_status,
                'note' => $note,
            ]);

            if ($t->effect === 'issue') {
                PenaltyService::onIssued($v);
            }
            if ($v->sla_stage) {
                EscalationService::assigned($v);
            }

            return $v;
        });
    }
}
