<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\EscalationEvent;
use App\Models\EscalationStep;
use App\Models\Holiday;
use App\Models\SlaRule;
use App\Models\User;
use App\Models\Violation;
use App\Support\Sla\BusinessCalendar;
use App\Support\Sla\SlaService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-12-20 09:00:00'); // Sunday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /** Notifications this user received about one violation (the seeded demo data also triggers the ticker). */
    private function notifs(string $email, Violation $v): int
    {
        return $this->user($email)->notifications->filter(fn ($n) => $n->data['violation_id'] === $v->id)->count();
    }

    private function open(string $status = 'wait', ?Carbon $start = null): Violation
    {
        $b = Branch::orderBy('id')->first(); // Riyadh, Fri-Sat weekend
        $v = Violation::withoutGlobalScopes()->create([
            'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'violation_type_id' => 2, // phone: 1/5/3 days
            'observed_at' => now(), 'status' => $status, 'created_by' => $this->user('monitor@example.test')->id,
        ]);
        $v->ref = 'T-'.$v->id;
        SlaService::begin($v, $start);
        $v->save();

        return $v;
    }

    public function test_business_days_skip_weekend_and_holidays(): void
    {
        $thu = Carbon::parse('2026-12-17 10:00', 'Asia/Riyadh');
        $this->assertSame('2026-12-20 10:00', BusinessCalendar::add($thu, 1, 'Asia/Riyadh', [5, 6])->setTimezone('Asia/Riyadh')->format('Y-m-d H:i')); // Fri+Sat skipped
        $this->assertSame('2026-12-21 10:00', BusinessCalendar::add($thu, 2, 'Asia/Riyadh', [5, 6])->setTimezone('Asia/Riyadh')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-18 10:00', BusinessCalendar::add($thu, 1, 'Asia/Dubai', [6, 7])->setTimezone('Asia/Riyadh')->format('Y-m-d H:i')); // UAE works Fri (11:00 Dubai)
        $this->assertSame('2026-12-21 10:00', BusinessCalendar::add($thu, 1, 'Asia/Riyadh', [5, 6], ['2026-12-20'])->setTimezone('Asia/Riyadh')->format('Y-m-d H:i'));
        $this->assertSame($thu->copy()->utc()->toIso8601String(), BusinessCalendar::add($thu, 0, 'Asia/Riyadh', [5, 6])->toIso8601String());
    }

    public function test_begin_sets_stage_from_status_and_clears_when_closed(): void
    {
        $v = $this->open('obs');
        $this->assertSame('review', $v->sla_stage); // phone: 1 business day, Sun 09:00 UTC -> Mon
        $this->assertSame('2026-12-21 09:00', $v->sla_due_at->format('Y-m-d H:i'));

        $v->status = 'closed';
        SlaService::begin($v);
        $this->assertNull($v->sla_stage);
        $this->assertNull($v->sla_due_at);
        $this->assertFalse($v->isOverdue());
    }

    public function test_holiday_pushes_deadline(): void
    {
        Holiday::create(['date' => '2026-12-21', 'country' => 'SA', 'name' => 'Test holiday']);
        $v = $this->open('obs');
        $this->assertSame('2026-12-22 09:00', $v->sla_due_at->format('Y-m-d H:i'));
    }

    public function test_workflow_transition_restarts_clock_and_notifies_stage_owner(): void
    {
        $v = $this->open('obs');
        $this->actingAs($this->user('reviewer@example.test'))->post("/violations/{$v->id}/issue")->assertRedirect();
        $v->refresh();
        $this->assertSame('response', $v->sla_stage);
        $this->assertSame(0, $v->escalation_level);
        $this->assertSame(1, $this->user('supervisor@example.test')->notifications()->count()); // branch supervisor, not supervisor2
        $this->assertSame(0, $this->user('supervisor2@example.test')->notifications()->count());
    }

    public function test_tick_fires_steps_once_and_notifies_the_right_people(): void
    {
        // phone/response = 5 business days (Fri/Sat weekend): started Mon 14th -> due Mon 21st (7 wall days). Now Tue 22nd = ~114%.
        Carbon::setTestNow('2026-12-22 09:00:00');
        $v = $this->open('wait', Carbon::parse('2026-12-14 09:00:00'));
        $pct = SlaService::percent($v);
        $this->assertGreaterThan(100, $pct);
        $this->assertLessThan(150, $pct);

        $this->artisan('sla:tick')->assertSuccessful();

        $this->assertSame(2, EscalationEvent::where('violation_id', $v->id)->count()); // 50% and 100%
        $this->assertSame(2, $v->fresh()->escalation_level);
        $this->assertSame(1, $this->notifs('supervisor@example.test', $v)); // 50% owner
        $this->assertSame(2, $this->notifs('manager@example.test', $v));    // 50% + 100%
        $this->assertSame(0, $this->notifs('admin@example.test', $v));      // 150% not reached

        $this->artisan('sla:tick')->assertSuccessful(); // idempotent
        $this->assertSame(2, EscalationEvent::where('violation_id', $v->id)->count());
        $this->assertSame(2, $this->notifs('manager@example.test', $v));

        Carbon::setTestNow(now()->addDays(10));
        $this->artisan('sla:tick')->assertSuccessful();
        $this->assertSame(3, EscalationEvent::where('violation_id', $v->id)->count());
        $this->assertSame(1, $this->notifs('admin@example.test', $v));
        $this->assertTrue($v->fresh()->isOverdue());
    }

    public function test_new_stage_gets_a_fresh_escalation_run(): void
    {
        Carbon::setTestNow('2026-12-22 09:00:00');
        $v = $this->open('wait', Carbon::parse('2026-12-14 09:00:00'));
        $this->artisan('sla:tick');
        $this->assertSame(2, $v->fresh()->escalation_level);

        $this->actingAs($this->user('supervisor@example.test'))->post("/violations/{$v->id}/respond", ['note' => 'done'])->assertRedirect();
        $v->refresh();
        $this->assertSame('approval', $v->sla_stage);
        $this->assertSame(0, $v->escalation_level);

        $this->artisan('sla:tick'); // brand new clock: nothing to fire
        $this->assertSame(2, EscalationEvent::where('violation_id', $v->id)->count());
    }

    public function test_closed_violations_are_ignored_by_the_ticker(): void
    {
        $v = $this->open('wait', now()->subDays(30));
        $v->update(['status' => 'closed']);
        $this->artisan('sla:tick');
        $this->assertSame(0, EscalationEvent::where('violation_id', $v->id)->count());
    }

    public function test_only_admin_can_open_and_edit_sla_settings(): void
    {
        $this->actingAs($this->user('reviewer@example.test'))->get('/admin/sla')->assertForbidden();
        $this->put('/admin/sla/rules', ['rules' => [1 => ['review' => 3]]])->assertForbidden();

        $admin = $this->user('admin@example.test');
        $this->actingAs($admin)->get('/admin/sla')->assertOk();

        $this->put('/admin/sla/rules', ['rules' => [1 => ['review' => 4, 'response' => 6, 'approval' => 2]]])->assertRedirect();
        $this->assertSame(6, SlaRule::where(['violation_type_id' => 1, 'stage' => 'response'])->value('business_days'));

        $this->put('/admin/sla/rules', ['rules' => [1 => ['review' => 0]]])->assertSessionHasErrors('rules.1.review');
        $this->assertSame(4, SlaRule::where(['violation_type_id' => 1, 'stage' => 'review'])->value('business_days'));
    }

    public function test_admin_manages_escalation_steps_and_holidays(): void
    {
        $this->actingAs($this->user('admin@example.test'));

        $this->post('/admin/sla/steps', ['threshold_percent' => 75, 'targets' => ['manager'], 'label_ar' => 'x', 'label_en' => 'x'])->assertRedirect();
        $this->assertSame(4, EscalationStep::count());
        $this->post('/admin/sla/steps', ['threshold_percent' => 75, 'targets' => ['manager'], 'label_ar' => 'x', 'label_en' => 'x'])->assertSessionHasErrors('threshold_percent');
        $this->post('/admin/sla/steps', ['threshold_percent' => 80, 'targets' => ['bogus'], 'label_ar' => 'x', 'label_en' => 'x'])->assertSessionHasErrors('targets.0');

        $steps = EscalationStep::orderBy('threshold_percent')->get();
        $dup = [];
        foreach ($steps as $s) { $dup[$s->id] = ['threshold_percent' => 50, 'targets' => ['owner']]; }
        $this->put('/admin/sla/steps', ['steps' => $dup])->assertSessionHasErrors('steps');

        $this->delete('/admin/sla/steps/'.$steps->first()->id)->assertRedirect();
        $this->assertSame(3, EscalationStep::count());

        $this->post('/admin/sla/holidays', ['date' => '2027-01-01', 'country' => 'sa', 'name' => 'New year'])->assertRedirect();
        $this->assertDatabaseHas('holidays', ['country' => 'SA']);
    }

    public function test_notifications_page_lists_and_marks_read(): void
    {
        $v = $this->open('obs');
        $sup = $this->user('reviewer@example.test');
        $sup->notify(new \App\Notifications\SlaNotification($v, 'assigned'));

        $this->actingAs($sup)->get('/notifications')->assertOk()->assertSee($v->ref);
        $this->assertSame(1, $sup->unreadNotifications()->count());
        $this->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $sup->unreadNotifications()->count());
    }
}
