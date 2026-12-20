<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowStatus extends Model
{
    protected $guarded = [];
    protected $casts = ['track' => 'boolean', 'initial' => 'boolean'];

    public function getLabelAttribute(): string
    {
        return t($this->label_ar, $this->label_en);
    }
}
