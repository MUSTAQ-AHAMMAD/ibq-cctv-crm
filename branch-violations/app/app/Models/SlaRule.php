<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaRule extends Model
{
    public const STAGES = ['review', 'response', 'approval'];

    protected $guarded = [];
}
