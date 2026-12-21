<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Camera;
use App\Models\Detection;
use App\Models\Evidence;
use App\Models\DetectionMedia;
use Illuminate\Support\Facades\Storage;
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

        // Demo cameras: two point at a public HLS test stream, the rest show as offline until an admin sets a URL.
        foreach ($branches->take(4) as $i => $b) {
            foreach (['Entrance', 'Cash desk'] as $j => $name) {
                Camera::create(['branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'name' => $name, 'kind' => 'hls',
                    'stream_url' => $i < 1 ? 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8' : null]);
            }
        }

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
            if (! app()->runningUnitTests()) {
                $this->evidenceFrame($v);
            }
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
            $det = Detection::withoutGlobalScopes()->create([
                'external_id' => (string) (101000000 + $n * 37), 'branch_id' => $viol->branch_id ?? $b->id, 'company_id' => $viol->company_id ?? $b->company_id,
                'region_id' => $viol->region_id ?? $b->region_id, 'violation_type_id' => $viol->violation_type_id ?? $type->id,
                'title' => ($viol?->type ?? $type)->name_en, 'camera' => ['Entrance', 'Cash desk', 'Stockroom', 'Shop floor'][mt_rand(0, 3)], 'detected_at' => now()->subHours(mt_rand(2, 200)),
                'status' => $status, 'violation_id' => $viol?->id, 'handled_by' => $status === 'triage' ? null : $monitor->id,
                'handled_at' => $status === 'triage' ? null : now()->subHour(), 'dismiss_reason' => $status === 'dismissed' ? 'False alarm (demo)' : null,
            ]);
            if (! app()->runningUnitTests()) { // tests would otherwise write files on every run
                foreach (range(1, mt_rand(1, 3)) as $f) {
                    $this->frame($det, $f);
                }
            }
        }
    }

    /** A stylised CCTV still (SVG), so the demo boards have pictures. Real deployments upload jpg/png/mp4 through the intake API. */
    private function frame(Detection $d, int $n): void
    {
        $svg = $this->svg($d->id * 47 + $n * 31, $d->camera, $d->detected_at->format('Y-m-d H:i:s'));
        $path = "detections/{$d->id}/frame{$n}.svg";
        Storage::disk('local')->put($path, $svg);
        DetectionMedia::create(['detection_id' => $d->id, 'camera' => $d->camera, 'path' => $path, 'original_name' => "frame{$n}.svg", 'mime' => 'image/svg+xml', 'size' => strlen($svg), 'sha256' => hash('sha256', $svg)]);
    }

    private function evidenceFrame(Violation $v): void
    {
        $svg = $this->svg($v->id * 53, 'Camera', $v->observed_at->format('Y-m-d H:i:s'));
        $path = "evidence/{$v->id}/frame.svg";
        Storage::disk('local')->put($path, $svg);
        Evidence::create(['violation_id' => $v->id, 'kind' => 'observation', 'path' => $path, 'original_name' => 'frame.svg', 'mime' => 'image/svg+xml', 'size' => strlen($svg), 'sha256' => hash('sha256', $svg), 'uploaded_by' => $v->created_by]);
    }

    private function svg(int $seed, string $label, string $time): string
    {
        $h = $seed % 360;
        $shelves = '';
        foreach (range(0, 3) as $i) {
            $shelves .= sprintf('<rect x="%d" y="%d" width="120" height="%d" rx="4" fill="hsl(%d,18%%,%d%%)"/>', 30 + $i * 150, 70 + ($i % 2) * 20, 190 - ($i % 2) * 20, $h, 16 + $i * 3);
        }
        $people = '';
        foreach (range(1, mt_rand(1, 2)) as $i) {
            $x = mt_rand(120, 520);
            $people .= sprintf('<g fill="#0b1220" opacity=".88"><circle cx="%d" cy="205" r="16"/><rect x="%d" y="222" width="36" height="86" rx="14"/></g>', $x, $x - 18);
        }
        return sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="hsl(%d,25%%,30%%)"/><stop offset="1" stop-color="hsl(%d,30%%,10%%)"/></linearGradient><radialGradient id="v"><stop offset=".6" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".55"/></radialGradient></defs><rect width="640" height="360" fill="url(#g)"/>%s%s<rect width="640" height="360" fill="url(#v)"/><g font-family="monospace" font-size="15" fill="#e8eef0"><text x="14" y="26">%s</text><text x="14" y="346">%s</text></g><circle cx="618" cy="20" r="5" fill="#ef4444"/></svg>',
            $h, $h, $shelves, $people, htmlspecialchars($label), $time);
    }
}
