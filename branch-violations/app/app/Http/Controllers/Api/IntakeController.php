<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Detection;
use App\Models\DetectionMedia;
use App\Models\IntakeKey;
use App\Models\ViolationType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class IntakeController extends Controller
{
    public function store(Request $request)
    {
        $key = IntakeKey::fromToken($request->bearerToken());
        if (! $key) {
            return response()->json(['error' => 'unauthorized'], 401);
        }
        $key->forceFill(['last_used_at' => now()])->saveQuietly();

        $v = Validator::make($request->all(), [
            'external_id' => 'required|string|max:100',
            'branch_code' => 'required|string|exists:branches,code',
            'type' => 'required|string|max:120', // violation type id, or its English/Arabic name
            'title' => 'required|string|max:200',
            'camera' => 'nullable|string|max:100',
            'detected_at' => 'required|date|before_or_equal:now +1 day',
            'files' => 'array|max:10',
            'files.*' => 'file|mimes:jpg,jpeg,png,webp,mp4|max:204800',
            'cameras' => 'array|max:10', // optional camera/angle name per file, same order as files
            'cameras.*' => 'nullable|string|max:100',
        ]);
        if ($v->fails()) {
            return response()->json(['error' => 'invalid', 'details' => $v->errors()], 422);
        }
        $d = $v->validated();

        $branch = Branch::where('code', $d['branch_code'])->first();
        if ($key->company_id && $branch->company_id !== $key->company_id) {
            return response()->json(['error' => 'branch_not_allowed'], 403);
        }
        $type = ViolationType::where('id', ctype_digit($d['type']) ? (int) $d['type'] : 0)->orWhere('name_en', $d['type'])->orWhere('name_ar', $d['type'])->first();
        if (! $type) {
            return response()->json(['error' => 'unknown_type', 'types' => ViolationType::pluck('name_en', 'id')], 422);
        }

        // Idempotent: a retried delivery returns the original detection instead of creating a duplicate.
        $existing = Detection::withoutGlobalScopes()->where('intake_key_id', $key->id)->where('external_id', $d['external_id'])->first();
        if ($existing) {
            return response()->json(['id' => $existing->id, 'status' => $existing->status, 'duplicate' => true]);
        }

        try {
            $det = $this->create($d, $key, $branch, $type, $request);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) { // two identical deliveries raced
            $dup = Detection::withoutGlobalScopes()->where('intake_key_id', $key->id)->where('external_id', $d['external_id'])->firstOrFail();

            return response()->json(['id' => $dup->id, 'status' => $dup->status, 'duplicate' => true]);
        }

        return response()->json(['id' => $det->id, 'status' => $det->refresh()->status, 'duplicate' => false], 201);
    }

    private function create(array $d, IntakeKey $key, Branch $branch, ViolationType $type, Request $request): Detection
    {
        return DB::transaction(function () use ($d, $key, $branch, $type, $request) {
            $det = Detection::create([
                'intake_key_id' => $key->id, 'external_id' => $d['external_id'], 'branch_id' => $branch->id, 'company_id' => $branch->company_id,
                'region_id' => $branch->region_id, 'violation_type_id' => $type->id, 'title' => $d['title'], 'camera' => $d['camera'] ?? null,
                'detected_at' => Carbon::parse($d['detected_at'], 'UTC')->utc(), // timezone offsets in the string are honoured; bare times are UTC
            ]);
            foreach (array_values($request->file('files', [])) as $i => $f) {
                DetectionMedia::create([
                    'detection_id' => $det->id, 'camera' => $d['cameras'][$i] ?? $d['camera'] ?? null, 'path' => $f->store("detections/{$det->id}"), 'original_name' => mb_substr($f->getClientOriginalName(), 0, 200),
                    'mime' => $f->getMimeType() ?: 'application/octet-stream', 'size' => $f->getSize(), 'sha256' => hash_file('sha256', $f->getRealPath()),
                ]);
            }

            return $det;
        });
    }
}
