<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\StatusLog;
use App\Models\Violation;
use App\Support\Sla\EscalationService;
use App\Support\Sla\SlaService;
use Carbon\CarbonInterface;

/** The one place a new violation is born (manual form and CCTV escalation both use it). Call inside a transaction. */
class ViolationFactory
{
    public static function create(Branch $branch, int $typeId, CarbonInterface $observedAtUtc, ?string $description, int $userId): Violation
    {
        $v = Violation::create([
            'branch_id' => $branch->id, 'company_id' => $branch->company_id, 'region_id' => $branch->region_id,
            'violation_type_id' => $typeId, 'observed_at' => $observedAtUtc, 'description' => $description,
            'status' => Workflow::initial(), 'created_by' => $userId,
        ]);
        $v->ref = sprintf('V-%04d', 1000 + $v->id);
        SlaService::begin($v);
        $v->save();
        StatusLog::create(['violation_id' => $v->id, 'user_id' => $userId, 'action' => 'observe', 'from_status' => null, 'to_status' => Workflow::initial()]);

        return $v;
    }

    /** Notify after the evidence is attached. */
    public static function announce(Violation $v): void
    {
        EscalationService::assigned($v);
    }
}
