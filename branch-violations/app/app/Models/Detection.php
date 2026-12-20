<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Detection extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['detected_at' => 'datetime', 'handled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('org', function (Builder $q) {
            $u = auth()->user();
            $u?->applyScope($q);
            if ($cams = $u?->cameraList()) {
                $q->whereIn('camera', $cams); // a camera allow-list also hides detections with no camera
            }
        });
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function type(): BelongsTo { return $this->belongsTo(ViolationType::class, 'violation_type_id'); }
    public function violation(): BelongsTo { return $this->belongsTo(Violation::class); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function media(): HasMany { return $this->hasMany(DetectionMedia::class)->orderBy('id'); }
}
