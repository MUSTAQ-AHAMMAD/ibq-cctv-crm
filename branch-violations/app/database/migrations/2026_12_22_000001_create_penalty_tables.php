<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sanction_levels', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('min_points')->unique();
            $t->string('label_ar');
            $t->string('label_en');
            $t->boolean('refer_hr')->default(false);
            $t->timestamps();
        });

        Schema::create('penalty_rules', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('event', 16); // issued | sla_breached
            $t->foreignId('violation_type_id')->nullable()->constrained()->nullOnDelete();
            $t->string('severity', 8)->nullable();
            $t->unsignedSmallInteger('min_repeats')->nullable(); // same branch, within window_days, incl. this one
            $t->unsignedSmallInteger('window_days')->default(90);
            $t->smallInteger('points');
            $t->boolean('notify_manager')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // Ledger: rows are only ever added (corrections are new negative rows), never edited.
        Schema::create('point_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('region_id')->constrained();
            $t->foreignId('violation_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('penalty_rule_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source', 8); // type | rule | sla | manual
            $t->smallInteger('points');
            $t->string('reason_ar');
            $t->string('reason_en');
            $t->dateTime('awarded_at');
            $t->dateTime('expires_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('dedupe_key')->nullable()->unique();
            $t->timestamps();
            $t->index(['branch_id', 'expires_at']);
        });

        Schema::table('branches', function (Blueprint $t) {
            $t->foreignId('sanction_level_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('sanction_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('region_id')->constrained();
            $t->foreignId('sanction_level_id')->constrained()->cascadeOnDelete();
            $t->integer('points');
            $t->boolean('refer_hr')->default(false);
            $t->timestamp('triggered_at')->useCurrent();
            $t->index(['branch_id', 'triggered_at']);
        });

        Schema::table('violation_types', fn (Blueprint $t) => $t->unsignedSmallInteger('points_valid_days')->default(90));
        Schema::table('escalation_steps', fn (Blueprint $t) => $t->boolean('triggers_penalty')->default(false));
    }

    public function down(): void
    {
        Schema::table('escalation_steps', fn (Blueprint $t) => $t->dropColumn('triggers_penalty'));
        Schema::table('violation_types', fn (Blueprint $t) => $t->dropColumn('points_valid_days'));
        Schema::dropIfExists('sanction_events');
        Schema::table('branches', fn (Blueprint $t) => $t->dropConstrainedForeignId('sanction_level_id'));
        Schema::dropIfExists('point_entries');
        Schema::dropIfExists('penalty_rules');
        Schema::dropIfExists('sanction_levels');
    }
};
