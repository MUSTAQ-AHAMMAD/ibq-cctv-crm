<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Detection;
use App\Models\EscalationStep;
use App\Models\PenaltyRule;
use App\Models\SanctionLevel;
use App\Support\Penalty\PenaltyService;
use App\Models\Region;
use App\Models\SlaRule;
use App\Support\Sla\SlaService;
use App\Models\StatusLog;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;

/** Local demo data only. Demo users share the password in SEED_PASSWORD (default: "password"). Never seed production. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $companies = collect([
            ['IBQ', 'إبراق', 'Ibraq', '#1f7a5a'], ['MTC', 'ماتش', 'Match', '#2563eb'],
            ['SLF', 'سالفة', 'Salfa', '#b45309'], ['FLN', 'فيلين', 'Feelin', '#7c3aed'],
        ])->map(fn ($c) => Company::create(['code' => $c[0], 'name_ar' => $c[1], 'name_en' => $c[2], 'color' => $c[3]]));

        $regions = collect([
            ['SA', 'الوسطى', 'Central'], ['SA', 'الغربية', 'Western'], ['SA', 'الشرقية', 'Eastern'],
            ['SA', 'الجنوبية', 'Southern'], ['SA', 'الشمالية', 'Northern'], ['AE', 'الإمارات', 'UAE'],
            ['OM', 'عُمان', 'Oman'], ['KW', 'الكويت', 'Kuwait'], ['BH', 'البحرين', 'Bahrain'],
        ])->map(fn ($r) => Region::create(['country' => $r[0], 'name_ar' => $r[1], 'name_en' => $r[2]]));

        $tz = ['SA' => 'Asia/Riyadh', 'AE' => 'Asia/Dubai', 'OM' => 'Asia/Muscat', 'KW' => 'Asia/Kuwait', 'BH' => 'Asia/Bahrain'];
        $places = [ // company idx, region idx, city ar, city en, name ar, name en
            [0, 0, 'الرياض', 'Riyadh', 'العليا', 'Olaya'], [0, 0, 'الرياض', 'Riyadh', 'الملقا', 'Malqa'],
            [0, 7, 'الكويت', 'Kuwait', 'السالمية', 'Salmiya'], [1, 1, 'جدة', 'Jeddah', 'الروضة', 'Rawdah'],
            [1, 3, 'أبها', 'Abha', 'المنهل', 'Manhal'], [2, 2, 'الدمام', 'Dammam', 'الشاطئ', 'Shatie'],
            [2, 4, 'تبوك', 'Tabuk', 'المروج', 'Muruj'], [3, 5, 'دبي', 'Dubai', 'مارينا', 'Marina'],
            [3, 0, 'الرياض', 'Riyadh', 'النخيل', 'Nakheel'], [1, 8, 'المنامة', 'Manama', 'السيف', 'Seef'],
        ];
        $coords = [[24.69, 46.68], [24.81, 46.60], [29.33, 48.07], [21.54, 39.17], [18.22, 42.50], [26.45, 50.10], [28.38, 36.57], [25.08, 55.14], [24.74, 46.66], [26.24, 50.54]];
        $branches = collect($places)->map(fn ($p, $i) => Branch::create([
            'lat' => $coords[$i][0], 'lng' => $coords[$i][1],
            'company_id' => $companies[$p[0]]->id, 'region_id' => $regions[$p[1]]->id,
            'code' => sprintf('B%03d', 201 + $i), 'city_ar' => $p[2], 'city_en' => $p[3], 'name_ar' => $p[4], 'name_en' => $p[5],
            'timezone' => $tz[$regions[$p[1]]->country],
            'weekend' => $regions[$p[1]]->country === 'AE' ? '6,7' : '5,6', // UAE Sat-Sun, others Fri-Sat
        ]));

        $types = collect([
            ['الإغلاق المبكر', 'Early closing', 'high', [1, 3, 2], 10], ['استخدام الجوال', 'Mobile phone use', 'medium', [1, 5, 3], 5],
            ['عدم ارتداء الزي', 'Uniform violation', 'low', [2, 7, 5], 3], ['نظافة الفرع', 'Branch cleanliness', 'medium', [2, 5, 3], 5],
        ])->map(function ($t) {
            $type = ViolationType::create(['name_ar' => $t[0], 'name_en' => $t[1], 'severity' => $t[2], 'points' => $t[4]]);
            foreach (['review', 'response', 'approval'] as $i => $stage) {
                SlaRule::create(['violation_type_id' => $type->id, 'stage' => $stage, 'business_days' => $t[3][$i]]);
            }

            return $type;
        });

        foreach ([
            [50, ['owner', 'manager'], 'تذكير للمسؤول والمدير', 'Reminder to owner and manager'],
            [100, ['manager'], 'تصعيد للمدير وتمييزها متأخرة', 'Escalate to manager, overdue'],
            [150, ['admin'], 'تصعيد للإدارة العامة', 'Escalate to general management'],
        ] as $s) {
            EscalationStep::create(['threshold_percent' => $s[0], 'targets' => $s[1], 'label_ar' => $s[2], 'label_en' => $s[3], 'triggers_penalty' => $s[0] === 150]);
        }

        foreach ([
            [1, 'تنبيه شفهي', 'Verbal notice', false], [10, 'إنذار كتابي', 'Written warning', false],
            [20, 'خصم + إحالة للموارد البشرية', 'Deduction + refer to HR', true], [30, 'إحالة للإدارة العليا', 'Escalate to senior management', true],
        ] as $l) {
            SanctionLevel::create(['min_points' => $l[0], 'label_ar' => $l[1], 'label_en' => $l[2], 'refer_hr' => $l[3]]);
        }
        PenaltyRule::create(['name_ar' => 'تكرار المخالفة العالية', 'name_en' => 'Repeat high-severity', 'event' => 'issued', 'severity' => 'high', 'min_repeats' => 3, 'window_days' => 90, 'points' => 5, 'notify_manager' => true]);
        PenaltyRule::create(['name_ar' => 'تأخر الإفادة', 'name_en' => 'Late response', 'event' => 'sla_breached', 'points' => 2]);

        $pw = env('SEED_PASSWORD', 'password');
        $mk = fn ($name, $email, $role, $scope = []) => User::create(['name' => $name, 'email' => $email, 'password' => $pw, 'role' => $role] + $scope);
        $admin = $mk('Admin', 'admin@example.test', 'admin');
        $monitor = $mk('Fahad Al-Salem', 'monitor@example.test', 'monitor');
        $reviewer = $mk('Noura Al-Otaibi', 'reviewer@example.test', 'reviewer', ['company_id' => $companies[0]->id]);
        $sup = $mk('Khalid Al-Harbi', 'supervisor@example.test', 'supervisor', ['branch_id' => $branches[0]->id]);
        $mk('Salman Al-Dosari', 'supervisor2@example.test', 'supervisor', ['branch_id' => $branches[1]->id]);
        $manager = $mk('Reem Al-Qahtani', 'manager@example.test', 'manager', ['company_id' => $companies[0]->id]);

        // ~40 historical violations spread over 30 days, each with a consistent status_log.
        mt_srand(7);
        $paths = ['obs' => [], 'rej' => ['reject'], 'wait' => ['issue'], 'resp' => ['issue', 'respond'], 'closed' => ['issue', 'respond', 'approve']];
        $weights = ['obs' => 4, 'rej' => 2, 'wait' => 7, 'resp' => 4, 'closed' => 12];
        for ($i = 0; $i < 40; $i++) {
            $b = $branches[mt_rand(0, $branches->count() - 1)];
            $type = $types[mt_rand(0, 3)];
            $status = collect($weights)->flatMap(fn ($w, $s) => array_fill(0, $w, $s))->values()[mt_rand(0, 28)];
            $created = now()->subDays(mt_rand(0, 29))->subHours(mt_rand(0, 12));
            $v = Violation::withoutGlobalScopes()->create([
                'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'violation_type_id' => $type->id,
                'observed_at' => $created->copy()->subHours(2), 'description' => 'Demo observation '.($i + 1), 'status' => $status,
                'created_by' => $monitor->id, 'created_at' => $created, 'updated_at' => $created,
                'reviewer_id' => $status === 'obs' ? null : $reviewer->id,
                'issued_at' => in_array($status, ['wait', 'resp', 'closed']) ? $created->copy()->addDay() : null,
                'closed_at' => $status === 'closed' ? $created->copy()->addDays(4) : null,
            ]);
            $v->ref = sprintf('V-%04d', 1000 + $v->id);
            SlaService::begin($v, $status === 'obs' ? $created : $created->copy()->addHours(6));
            $v->save();
            if ($v->issued_at) {
                PenaltyService::onIssued($v, $v->issued_at);
            }
            $from = null; $to = 'obs';
            StatusLog::create(['violation_id' => $v->id, 'user_id' => $monitor->id, 'action' => 'observe', 'to_status' => 'obs', 'created_at' => $created]);
            foreach ($paths[$status] as $step) {
                $from = $to; $to = ['issue' => 'wait', 'reject' => 'rej', 'respond' => 'resp', 'approve' => 'closed'][$step];
                $actor = ['issue' => $reviewer, 'reject' => $reviewer, 'respond' => $sup, 'approve' => $manager][$step];
                StatusLog::create(['violation_id' => $v->id, 'user_id' => $actor->id, 'action' => $step, 'from_status' => $from, 'to_status' => $to,
                    'note' => in_array($step, ['reject', 'respond']) ? 'Demo note' : null, 'created_at' => $created->copy()->addHours(6)]);
            }
        }

        // CCTV triage demo: mostly waiting, a few dismissed, a few already escalated into the violations above.
        $types = ViolationType::all();
        foreach (range(1, 28) as $n) {
            $b = $branches->random(); $type = $types->random();
            $status = $n <= 20 ? 'triage' : ($n <= 24 ? 'dismissed' : 'escalated');
            $viol = $status === 'escalated' ? Violation::withoutGlobalScopes()->where('branch_id', $b->id)->first() ?? Violation::withoutGlobalScopes()->first() : null;
            Detection::withoutGlobalScopes()->create([
                'external_id' => (string) (101000000 + $n * 37), 'branch_id' => $viol->branch_id ?? $b->id, 'company_id' => $viol->company_id ?? $b->company_id,
                'region_id' => $viol->region_id ?? $b->region_id, 'violation_type_id' => $viol->violation_type_id ?? $type->id,
                'title' => ($viol?->type ?? $type)->name_en, 'camera' => 'Camera '.mt_rand(1, 12), 'detected_at' => now()->subHours(mt_rand(2, 200)),
                'status' => $status, 'violation_id' => $viol?->id, 'handled_by' => $status === 'triage' ? null : $monitor->id,
                'handled_at' => $status === 'triage' ? null : now()->subHour(), 'dismiss_reason' => $status === 'dismissed' ? 'False alarm (demo)' : null,
            ]);
        }
    }
}
