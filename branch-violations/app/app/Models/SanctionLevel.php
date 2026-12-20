<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SanctionLevel extends Model
{
    protected $guarded = [];
    protected $casts = ['refer_hr' => 'boolean'];

    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : $this->label_en;
    }
}
