<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenaltyRule extends Model
{
    use Bilingual;

    public const EVENTS = ['issued', 'sla_breached'];

    protected $guarded = [];
    protected $casts = ['notify_manager' => 'boolean', 'active' => 'boolean'];

    public function type(): BelongsTo { return $this->belongsTo(ViolationType::class, 'violation_type_id'); }
}
