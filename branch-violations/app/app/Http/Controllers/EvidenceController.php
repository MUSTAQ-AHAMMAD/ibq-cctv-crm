<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Models\Violation;
use Illuminate\Support\Facades\Storage;

class EvidenceController extends Controller
{
    public function __invoke(Evidence $evidence)
    {
        Violation::findOrFail($evidence->violation_id); // org scope check: 404 outside the user's scope

        return Storage::disk('local')->response($evidence->path, $evidence->original_name, [
            'Content-Type' => $evidence->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
