<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntakeKey extends Model
{
    protected $guarded = [];
    protected $hidden = ['token_hash'];
    protected $casts = ['active' => 'boolean', 'last_used_at' => 'datetime'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }

    /** @return array{0: self, 1: string} the key and its plain token (shown once) */
    public static function issue(string $name, ?int $companyId): array
    {
        $token = 'cctv_'.bin2hex(random_bytes(24));

        return [self::create(['name' => $name, 'company_id' => $companyId, 'token_hash' => hash('sha256', $token)]), $token];
    }

    public static function fromToken(?string $token): ?self
    {
        return $token ? self::where('token_hash', hash('sha256', $token))->where('active', true)->first() : null;
    }
}
