<?php

namespace App\Console\Commands;

use App\Models\EscalationStep;
use App\Models\Violation;
use App\Support\Sla\EscalationService;
use App\Support\Sla\SlaService;
use Illuminate\Console\Command;

class SlaTick extends Command
{
    protected $signature = 'sla:tick';
    protected $description = 'Fire due SLA escalation steps for open violations';

    public function handle(): int
    {
        $steps = EscalationStep::orderBy('threshold_percent')->get();
        $fired = 0;

        Violation::withoutGlobalScopes()->whereIn('status', \App\Support\Workflow::open())->whereNotNull('sla_due_at')
            ->with('branch.region')->chunkById(200, function ($batch) use ($steps, &$fired) {
                foreach ($batch as $v) {
                    $fired += EscalationService::process($v, $steps);
                }
            });

        $this->info("Escalation steps fired: $fired");

        return self::SUCCESS;
    }
}
