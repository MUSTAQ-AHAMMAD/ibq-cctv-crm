<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use Bilingual;

    protected $guarded = [];

    public function branches(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Branch::class); }

    public function initials(): string
    {
        return strtoupper(substr($this->name_en, 0, 2));
    }
}
