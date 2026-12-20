<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointEntry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['awarded_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('org', function (Builder $q) {
            auth()->user()?->applyScope($q);
        });
        static::updating(fn () => throw new \LogicException('point_entries is append-only; add a correcting entry instead'));
        static::deleting(fn () => throw new \LogicException('point_entries is append-only; add a correcting entry instead'));
    }

    public function scopeActive(Builder $q, ?CarbonInterface $now = null): Builder
    {
        $now ??= now();

        return $q->where(fn ($w) => $w->whereNull($this->getTable().'.expires_at')->orWhere($this->getTable().'.expires_at', '>', $now));
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function violation(): BelongsTo { return $this->belongsTo(Violation::class); }

    public function getReasonAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->reason_ar : $this->reason_en;
    }
}
