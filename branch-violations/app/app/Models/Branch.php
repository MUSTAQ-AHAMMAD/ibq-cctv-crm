<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Branch extends Model
{
    use Bilingual;

    protected $guarded = [];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function region(): BelongsTo { return $this->belongsTo(Region::class); }

    public function sanctionLevel(): BelongsTo { return $this->belongsTo(SanctionLevel::class); }
    public function points(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PointEntry::class); }

    public function getLabelAttribute(): string
    {
        return (app()->getLocale() === 'ar' ? $this->city_ar : $this->city_en).' - '.$this->name;
    }

    /** Branches the user may log violations against. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->applyScope($q, 'id', 'branches');
    }
}
