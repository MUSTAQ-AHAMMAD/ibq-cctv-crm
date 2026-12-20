<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowTransition extends Model
{
    public const EFFECTS = ['issue', 'close'];

    protected $guarded = [];
    protected $casts = ['from_statuses' => 'array', 'roles' => 'array', 'requires_note' => 'boolean'];

    public function getLabelAttribute(): string
    {
        return t($this->label_ar, $this->label_en);
    }

    public function getVerbAttribute(): string
    {
        return t($this->verb_ar, $this->verb_en);
    }
}
