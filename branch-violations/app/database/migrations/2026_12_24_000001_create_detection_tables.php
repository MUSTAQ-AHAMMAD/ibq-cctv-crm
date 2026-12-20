<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('intake_keys', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->char('token_hash', 64)->unique(); // sha256 of the token; the token itself is shown once and never stored
            $t->foreignId('company_id')->nullable()->constrained(); // null = may submit for any company
            $t->boolean('active')->default(true);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('detections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('intake_key_id')->nullable()->constrained()->nullOnDelete();
            $t->string('external_id', 100);
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('region_id')->constrained();
            $t->foreignId('violation_type_id')->constrained();
            $t->string('title');
            $t->string('camera', 100)->nullable();
            $t->dateTime('detected_at');
            $t->string('status', 10)->default('triage'); // triage | dismissed | escalated
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('handled_at')->nullable();
            $t->string('dismiss_reason', 300)->nullable();
            $t->foreignId('violation_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['intake_key_id', 'external_id']);
            $t->index(['status', 'violation_type_id', 'detected_at']);
            $t->index(['status', 'branch_id', 'detected_at']);
        });

        Schema::create('detection_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('detection_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->char('sha256', 64);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detection_media');
        Schema::dropIfExists('detections');
        Schema::dropIfExists('intake_keys');
    }
};
