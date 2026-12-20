<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('code', 8)->unique();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('color', 7)->default('#1f7a5a');
            $t->timestamps();
        });

        Schema::create('regions', function (Blueprint $t) {
            $t->id();
            $t->string('country', 2); // ISO-3166 alpha-2
            $t->string('name_ar');
            $t->string('name_en');
            $t->timestamps();
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('region_id')->constrained();
            $t->string('code', 16)->unique();
            $t->string('city_ar');
            $t->string('city_en');
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('timezone')->default('Asia/Riyadh');
            $t->timestamps();
            $t->index(['company_id', 'region_id']);
        });

        Schema::create('violation_types', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('severity', 8); // high | medium | low
            $t->unsignedSmallInteger('response_sla_days')->default(5);
            $t->unsignedSmallInteger('points')->default(0);
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 16)->default('monitor')->after('email');
            // Single-node scope (null = no restriction at that level). See docs/ARCHITECTURE.md §6.
            $t->foreignId('company_id')->nullable()->constrained();
            $t->foreignId('region_id')->nullable()->constrained();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->boolean('active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('company_id');
            $t->dropConstrainedForeignId('region_id');
            $t->dropConstrainedForeignId('branch_id');
            $t->dropColumn(['role', 'active']);
        });
        Schema::dropIfExists('violation_types');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('companies');
    }
};
