<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 16)->nullable()->unique();
            $t->foreignId('branch_id')->constrained();
            // Denormalised so scope filters and reports never join up the org tree.
            $t->foreignId('company_id')->constrained();
            $t->foreignId('region_id')->constrained();
            $t->foreignId('violation_type_id')->constrained();
            $t->dateTime('observed_at'); // stored UTC
            $t->text('description')->nullable();
            $t->string('status', 12)->default('obs')->index(); // obs|wait|resp|closed|rej
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->dateTime('issued_at')->nullable();
            $t->dateTime('response_due_at')->nullable()->index();
            $t->dateTime('closed_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
            $t->index(['region_id', 'status']);
        });

        Schema::create('evidence', function (Blueprint $t) {
            $t->id();
            $t->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 12)->default('observation'); // observation | proof
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->char('sha256', 64);
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('branch_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->text('action_taken');
            $t->timestamps();
        });

        // Append-only: no updated_at, no update/delete code path (see StatusLog model).
        Schema::create('status_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('action', 16);
            $t->string('from_status', 12)->nullable();
            $t->string('to_status', 12);
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['violation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_log');
        Schema::dropIfExists('branch_responses');
        Schema::dropIfExists('evidence');
        Schema::dropIfExists('violations');
    }
};
