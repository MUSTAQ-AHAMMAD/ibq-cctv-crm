<?php

namespace App\Models\Concerns;

trait Bilingual
{
    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }
}
