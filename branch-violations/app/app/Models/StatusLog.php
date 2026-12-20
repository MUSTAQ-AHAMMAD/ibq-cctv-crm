<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only audit trail of status changes. */
class StatusLog extends Model
{
    protected $table = 'status_log';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('status_log is append-only'));
        static::deleting(fn () => throw new LogicException('status_log is append-only'));
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
