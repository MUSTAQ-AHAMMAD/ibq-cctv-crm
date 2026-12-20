<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SanctionEvent extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['triggered_at' => 'datetime', 'refer_hr' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('org', fn (Builder $q) => auth()->user()?->applyScope($q));
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function level(): BelongsTo { return $this->belongsTo(SanctionLevel::class, 'sanction_level_id'); }
}
