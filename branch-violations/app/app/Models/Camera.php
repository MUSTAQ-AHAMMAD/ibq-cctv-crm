<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Camera extends Model
{
    public const KINDS = ['hls', 'video', 'image'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('org', function (Builder $q) {
            $u = auth()->user();
            $u?->applyScope($q);
            if ($cams = $u?->cameraList()) {
                $q->whereIn('name', $cams);
            }
        });
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
