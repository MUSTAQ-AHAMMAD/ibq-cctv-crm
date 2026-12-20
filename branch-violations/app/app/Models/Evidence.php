<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    protected $table = 'evidence';
    protected $guarded = [];

    public function violation(): BelongsTo { return $this->belongsTo(Violation::class); }

    public function isImage(): bool { return str_starts_with($this->mime, 'image/'); }
}
