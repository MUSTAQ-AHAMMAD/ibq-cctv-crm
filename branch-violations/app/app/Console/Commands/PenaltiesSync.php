<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Support\Penalty\PenaltyService;
use Illuminate\Console\Command;

class PenaltiesSync extends Command
{
    protected $signature = 'penalties:sync';
    protected $description = 'Recompute branch sanction levels (points expire over time)';

    public function handle(): int
    {
        $n = 0;
        Branch::query()->where(fn ($q) => $q->whereNotNull('sanction_level_id')->orWhereHas('points'))->each(function (Branch $b) use (&$n) {
            PenaltyService::sync($b);
            $n++;
        });
        $this->info("Branches synced: $n");

        return self::SUCCESS;
    }
}
