<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workflow_statuses', function (Blueprint $t) {
            $t->id();
            $t->string('key', 16)->unique();
            $t->string('label_ar');
            $t->string('label_en');
            $t->string('color', 7)->default('#64748b');
            $t->string('kind', 8)->default('open');       // open | final
            $t->string('sla_stage', 16)->nullable();      // review | response | approval: which SLA clock runs here
            $t->boolean('track')->default(true);          // shown in the progress bar on the violation page
            $t->boolean('initial')->default(false);       // where new observations start (exactly one)
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('workflow_transitions', function (Blueprint $t) {
            $t->id();
            $t->string('action', 24)->unique();
            $t->string('label_ar');
            $t->string('label_en');
            $t->string('verb_ar');
            $t->string('verb_en');
            $t->json('from_statuses');
            $t->string('to_status', 16);
            $t->json('roles');
            $t->boolean('requires_note')->default(false);
            $t->string('effect', 8)->nullable();          // issue (sets reviewer/issued_at, awards points) | close (sets closed_at)
            $t->string('style', 1)->default('');          // '' | d (danger) | w (warning)
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('workflow_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('summary');
            $t->json('snapshot');
            $t->timestamp('created_at')->useCurrent();
        });

        $now = now();
        foreach ([
            ['obs', 'بانتظار المراجعة', 'Awaiting review', '#2563eb', 'open', 'review', true, true],
            ['wait', 'بانتظار الإفادة', 'Awaiting response', '#ea580c', 'open', 'response', true, false],
            ['resp', 'تم تقديم الإفادة', 'Response submitted', '#7c3aed', 'open', 'approval', true, false],
            ['closed', 'مغلقة', 'Closed', '#15803d', 'final', null, true, false],
            ['rej', 'مرفوضة', 'Rejected', '#b91c1c', 'final', null, false, false],
        ] as $i => $s) {
            DB::table('workflow_statuses')->insert(['key' => $s[0], 'label_ar' => $s[1], 'label_en' => $s[2], 'color' => $s[3], 'kind' => $s[4],
                'sla_stage' => $s[5], 'track' => $s[6], 'initial' => $s[7], 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach ([
            ['issue', 'إصدار المخالفة', 'Issue violation', 'أُصدرت المخالفة', 'Issued', ['obs'], 'wait', ['reviewer', 'manager', 'admin'], false, 'issue', ''],
            ['reject', 'رفض الرصد', 'Reject', 'رُفض الرصد', 'Rejected', ['obs'], 'rej', ['reviewer', 'manager', 'admin'], true, null, 'd'],
            ['respond', 'إرسال الإفادة', 'Submit response', 'قُدمت الإفادة', 'Response submitted', ['wait'], 'resp', ['supervisor', 'admin'], true, null, ''],
            ['approve', 'اعتماد الإغلاق', 'Approve closure', 'اعتُمد الإغلاق', 'Closure approved', ['resp'], 'closed', ['manager', 'admin'], false, 'close', ''],
            ['send_back', 'إعادة للفرع', 'Send back', 'أُعيدت للفرع', 'Sent back to branch', ['resp'], 'wait', ['manager', 'admin'], true, null, 'w'],
        ] as $i => $x) {
            DB::table('workflow_transitions')->insert(['action' => $x[0], 'label_ar' => $x[1], 'label_en' => $x[2], 'verb_ar' => $x[3], 'verb_en' => $x[4],
                'from_statuses' => json_encode($x[5]), 'to_status' => $x[6], 'roles' => json_encode($x[7]), 'requires_note' => $x[8], 'effect' => $x[9],
                'style' => $x[10], 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_revisions');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_statuses');
    }
};
