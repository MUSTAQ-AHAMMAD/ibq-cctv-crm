<?php

namespace App\Support\Penalty;

use App\Models\Branch;
use App\Models\PenaltyRule;
use App\Models\PointEntry;
use App\Models\SanctionEvent;
use App\Models\SanctionLevel;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\SanctionNotification;
use Carbon\CarbonInterface;

/**
 * Points ledger + sanction ladder. Points belong to the branch. See docs/ARCHITECTURE.md §7.
 * All entry points are idempotent (dedupe_key) so retries and re-runs never double-award.
 */
class PenaltyService
{
    /** A violation was issued: type points + any matching "issued" rules. */
    public static function onIssued(Violation $v, ?CarbonInterface $at = null): void
    {
        $at ??= now();
        $v->loadMissing('type', 'branch');

        if ($v->type->points > 0) {
            self::award($v->branch, $v, 'type', null, $v->type->points, $v->type->name_ar, $v->type->name_en, $at,
                $at->copy()->addDays($v->type->points_valid_days), "v{$v->id}:type");
        }
        self::applyRules($v, 'issued', $at, "v{$v->id}:rule");
        self::sync($v->branch);
    }

    /** An SLA step flagged as a breach fired for this violation's current stage. */
    public static function onSlaBreach(Violation $v, ?CarbonInterface $at = null): void
    {
        $at ??= now();
        $v->loadMissing('type', 'branch');
        self::applyRules($v, 'sla_breached', $at, "v{$v->id}:sla:".($v->sla_started_at?->getTimestamp() ?? 0));
        self::sync($v->branch);
    }

    public static function manual(Branch $b, int $points, string $reason, User $by, ?CarbonInterface $at = null): ?PointEntry
    {
        $at ??= now();
        $e = self::award($b, null, 'manual', null, $points, $reason, $reason, $at, null, null, $by->id);
        self::sync($b);

        return $e;
    }

    private static function applyRules(Violation $v, string $event, CarbonInterface $at, string $keyPrefix): void
    {
        foreach (PenaltyRule::where('event', $event)->where('active', true)->get() as $rule) {
            if (! self::matches($rule, $v, $at)) {
                continue;
            }
            $entry = self::award($v->branch, $v, $event === 'issued' ? 'rule' : 'sla', $rule->id, $rule->points, $rule->name_ar, $rule->name_en, $at,
                $at->copy()->addDays($v->type->points_valid_days), "$keyPrefix:{$rule->id}");
            if ($entry && $rule->notify_manager) {
                User::covering($v->branch)->where('role', 'manager')->get()
                    ->each(fn (User $u) => $u->notify(new \App\Notifications\SlaNotification($v, 'escalated', 0)));
            }
        }
    }

    private static function matches(PenaltyRule $r, Violation $v, CarbonInterface $at): bool
    {
        if ($r->violation_type_id && $r->violation_type_id !== $v->violation_type_id) {
            return false;
        }
        if ($r->severity && $r->severity !== $v->type->severity) {
            return false;
        }
        if ($r->min_repeats) {
            $count = Violation::withoutGlobalScopes()->where('branch_id', $v->branch_id)
                ->whereNotNull('issued_at')->whereBetween('issued_at', [$at->copy()->subDays($r->window_days), $at])
                ->when($r->violation_type_id, fn ($q) => $q->where('violation_type_id', $r->violation_type_id))
                ->when(! $r->violation_type_id && $r->severity, fn ($q) => $q->whereHas('type', fn ($t) => $t->where('severity', $r->severity)))
                ->count();
            if ($count < $r->min_repeats) {
                return false;
            }
        }

        return true;
    }

    private static function award(Branch $b, ?Violation $v, string $source, ?int $ruleId, int $points, string $ar, string $en,
        CarbonInterface $at, ?CarbonInterface $expires, ?string $key, ?int $by = null): ?PointEntry
    {
        if ($points === 0 || ($key && PointEntry::withoutGlobalScopes()->where('dedupe_key', $key)->exists())) {
            return null;
        }

        return PointEntry::create([
            'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'violation_id' => $v?->id,
            'penalty_rule_id' => $ruleId, 'source' => $source, 'points' => $points, 'reason_ar' => $ar, 'reason_en' => $en,
            'awarded_at' => $at, 'expires_at' => $expires, 'created_by' => $by, 'dedupe_key' => $key,
        ]);
    }

    public static function activeTotal(Branch $b, ?CarbonInterface $now = null): int
    {
        return (int) PointEntry::withoutGlobalScopes()->where('branch_id', $b->id)->active($now)->sum('points');
    }

    /**
     * Recompute the branch's sanction level from its active points. A sanction event fires only when the
     * level goes UP; when points expire the level drops silently so a later climb triggers again.
     */
    public static function sync(Branch $b, ?CarbonInterface $now = null): void
    {
        $total = self::activeTotal($b, $now);
        $cur = SanctionLevel::where('min_points', '<=', $total)->orderByDesc('min_points')->first();
        $last = $b->sanctionLevel;

        if ($cur && (! $last || $cur->min_points > $last->min_points)) {
            SanctionEvent::create([
                'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id,
                'sanction_level_id' => $cur->id, 'points' => $total, 'refer_hr' => $cur->refer_hr, 'triggered_at' => $now ?? now(),
            ]);
            User::covering($b)->whereIn('role', ['manager', 'admin'])->get()
                ->each(fn (User $u) => $u->notify(new SanctionNotification($b, $cur, $total)));
            // HR hand-off: integration is not built; refer_hr is recorded on the event and shown in the UI.
        }
        if (($cur?->id) !== $b->sanction_level_id) {
            $b->forceFill(['sanction_level_id' => $cur?->id])->saveQuietly();
        }
    }
}
