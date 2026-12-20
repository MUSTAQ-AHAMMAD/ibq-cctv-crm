<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscalationStep extends Model
{
    public const TARGETS = ['owner', 'manager', 'admin'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['targets' => 'array'];
    }

    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : $this->label_en;
    }
}
