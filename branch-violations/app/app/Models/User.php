<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['monitor', 'reviewer', 'supervisor', 'manager', 'admin'];

    protected $fillable = ['name', 'email', 'password', 'role', 'company_id', 'region_id', 'branch_id', 'active', 'cameras'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }

    /** Active users whose scope covers the violation (null scope column = unrestricted at that level). */
    public function scopeCovering(Builder $q, Violation|Branch $v): Builder
    {
        $branchId = $v instanceof Branch ? $v->id : $v->branch_id;

        return $q->where('active', true)
            ->where(fn ($w) => $w->whereNull('company_id')->orWhere('company_id', $v->company_id))
            ->where(fn ($w) => $w->whereNull('region_id')->orWhere('region_id', $v->region_id))
            ->where(fn ($w) => $w->whereNull('branch_id')->orWhere('branch_id', $branchId));
    }

    /** Camera names this user may see detections from, or null for all. */
    public function cameraList(): ?array
    {
        $l = array_values(array_filter(array_map('trim', explode(',', (string) $this->cameras))));

        return $l ?: null;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1).mb_substr(strrchr(' '.$this->name, ' '), 1, 1));
    }

    /**
     * The single place scope rules live: restrict a query to the user's org node.
     * Admin sees everything; otherwise the narrowest set scope applies, plus any broader ones.
     * $branchCol is the column holding the branch id ('id' when querying branches).
     */
    public function applyScope(Builder $q, string $branchCol = 'branch_id', ?string $table = null): Builder
    {
        if ($this->role === 'admin') {
            return $q;
        }
        $col = fn (string $c) => ($table ? $table.'.' : $q->getModel()->getTable().'.').$c;

        if ($this->branch_id) {
            $q->where($col($branchCol), $this->branch_id);
        }
        if ($this->region_id) {
            $q->where($col('region_id'), $this->region_id);
        }
        if ($this->company_id) {
            $q->where($col('company_id'), $this->company_id);
        }

        return $q;
    }
}
