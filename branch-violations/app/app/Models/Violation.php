<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Violation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'observed_at' => 'datetime',
            'issued_at' => 'datetime',
            'sla_started_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** Every query is restricted to the signed-in user's org scope (route binding included). */
    protected static function booted(): void
    {
        static::addGlobalScope('org', function (Builder $q) {
            if ($user = auth()->user()) {
                $user->applyScope($q);
            }
        });
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function type(): BelongsTo { return $this->belongsTo(ViolationType::class, 'violation_type_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function evidence(): HasMany { return $this->hasMany(Evidence::class); }
    public function responses(): HasMany { return $this->hasMany(BranchResponse::class)->latest(); }
    public function escalations(): HasMany { return $this->hasMany(EscalationEvent::class)->with('step')->orderByDesc('id'); }
    public function pointEntries(): HasMany { return $this->hasMany(PointEntry::class)->orderBy('id'); }
    public function logs(): HasMany { return $this->hasMany(StatusLog::class)->orderByDesc('id'); }

    public function isOverdue(): bool
    {
        return in_array($this->status, \App\Support\Workflow::open(), true) && $this->sla_due_at && $this->sla_due_at->isPast();
    }
}
