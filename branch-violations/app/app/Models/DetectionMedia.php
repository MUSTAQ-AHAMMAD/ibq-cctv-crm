<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetectionMedia extends Model
{
    protected $table = 'detection_media';
    protected $guarded = [];

    public function detection(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Detection::class); }

    public function isImage(): bool { return str_starts_with($this->mime, 'image/'); }
    public function isVideo(): bool { return str_starts_with($this->mime, 'video/'); }
}
