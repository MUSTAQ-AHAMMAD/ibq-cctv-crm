<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscalationEvent extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['notified_user_ids' => 'array', 'fired_at' => 'datetime', 'sla_started_at' => 'datetime'];
    }

    public function step(): BelongsTo { return $this->belongsTo(EscalationStep::class, 'escalation_step_id'); }
}
