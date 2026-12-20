<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sla_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('violation_type_id')->constrained()->cascadeOnDelete();
            $t->string('stage', 12); // review | response | approval
            $t->unsignedSmallInteger('business_days');
            $t->timestamps();
            $t->unique(['violation_type_id', 'stage']);
        });

        Schema::create('escalation_steps', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('threshold_percent')->unique(); // % of the stage's SLA elapsed
            $t->json('targets'); // subset of: owner, manager, admin
            $t->string('label_ar');
            $t->string('label_en');
            $t->timestamps();
        });

        // One row per (violation, stage run, step): the unique key makes the ticker idempotent.
        Schema::create('escalation_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('escalation_step_id')->constrained()->cascadeOnDelete();
            $t->string('stage', 12);
            $t->dateTime('sla_started_at');
            $t->unsignedSmallInteger('percent');
            $t->json('notified_user_ids');
            $t->timestamp('fired_at')->useCurrent();
            $t->unique(['violation_id', 'escalation_step_id', 'sla_started_at'], 'esc_once');
        });

        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('country', 2)->nullable(); // null = every country
            $t->string('name');
            $t->timestamps();
            $t->unique(['date', 'country']);
        });

        Schema::table('branches', function (Blueprint $t) {
            $t->string('weekend', 8)->default('5,6'); // ISO weekdays, 1=Mon..7=Sun (Fri,Sat)
        });

        Schema::table('violations', function (Blueprint $t) {
            $t->string('sla_stage', 12)->nullable();
            $t->dateTime('sla_started_at')->nullable();
            $t->dateTime('sla_due_at')->nullable()->index();
            $t->unsignedSmallInteger('escalation_level')->default(0);
        });

        // Carry the old per-type response deadline over, then retire the old columns.
        foreach (DB::table('violation_types')->get() as $type) {
            foreach (['review' => 2, 'response' => $type->response_sla_days, 'approval' => 2] as $stage => $days) {
                DB::table('sla_rules')->insert(['violation_type_id' => $type->id, 'stage' => $stage, 'business_days' => $days, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        DB::table('violations')->whereNotNull('response_due_at')->update(['sla_stage' => 'response', 'sla_due_at' => DB::raw('response_due_at'), 'sla_started_at' => DB::raw('issued_at')]);

        Schema::table('violations', function (Blueprint $t) {
            $t->dropIndex(['response_due_at']);
            $t->dropColumn('response_due_at');
        });
        Schema::table('violation_types', fn (Blueprint $t) => $t->dropColumn('response_sla_days'));
    }

    public function down(): void
    {
        Schema::table('violation_types', fn (Blueprint $t) => $t->unsignedSmallInteger('response_sla_days')->default(5));
        Schema::table('violations', function (Blueprint $t) {
            $t->dateTime('response_due_at')->nullable()->index();
            $t->dropIndex(['sla_due_at']);
            $t->dropColumn(['sla_stage', 'sla_started_at', 'sla_due_at', 'escalation_level']);
        });
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('weekend'));
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('escalation_events');
        Schema::dropIfExists('escalation_steps');
        Schema::dropIfExists('sla_rules');
    }
};
