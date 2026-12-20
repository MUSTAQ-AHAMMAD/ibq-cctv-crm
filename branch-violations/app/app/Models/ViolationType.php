<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;

class ViolationType extends Model
{
    use Bilingual;

    protected $guarded = [];
}
