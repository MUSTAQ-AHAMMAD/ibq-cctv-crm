<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\PenaltyRule;
use App\Models\PointEntry;
use App\Models\SanctionEvent;
use App\Models\SanctionLevel;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Support\Penalty\PenaltyService;
use App\Support\Sla\SlaService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PenaltyTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // The seeder also creates demo points; start every test from a clean ledger.
        PointEntry::withoutGlobalScopes()->delete();
        SanctionEvent::withoutGlobalScopes()->delete();
        Branch::query()->update(['sanction_level_id' => null]);
        \DB::table('notifications')->delete();
        Carbon::setTestNow('2026-12-22 09:00:00');
        $this->branch = Branch::orderBy('id')->first(); // Ibraq Riyadh Olaya (supervisor@ branch)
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

    private function observation(int $typeId = 1, ?Branch $b = null, string $status = 'obs', ?Carbon $start = null): Violation
    {
        $b ??= $this->branch;
        $v = Violation::withoutGlobalScopes()->create([
            'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'violation_type_id' => $typeId,
            'observed_at' => now(), 'status' => $status, 'created_by' => $this->user('monitor@example.test')->id,
        ]);
        $v->ref = 'T-'.$v->id;
        SlaService::begin($v, $start);
        $v->save();

        return $v;
    }

    private function issue(Violation $v): void
    {
        $this->actingAs($this->user('reviewer@example.test'))->post("/violations/{$v->id}/issue")->assertRedirect();
    }

    private function total(?Branch $b = null): int
    {
        return PenaltyService::activeTotal($b ?? $this->branch);
    }

    public function test_issuing_awards_type_points_once_with_expiry(): void
    {
        $v = $this->observation(1); // early closing: 10 pts, valid 90 days
        $this->issue($v);

        $e = PointEntry::withoutGlobalScopes()->where('violation_id', $v->id)->sole();
        $this->assertSame(10, $e->points);
        $this->assertSame('type', $e->source);
        $this->assertSame('2027-03-22', $e->expires_at->format('Y-m-d'));

        PenaltyService::onIssued($v->fresh()); // retry must not double-award
        $this->assertSame(10, $this->total());
    }

    public function test_repeat_rule_adds_points_only_from_the_third_high_severity_issue(): void
    {
        $this->issue($this->observation(1));
        $this->issue($this->observation(1));
        $this->assertSame(20, $this->total()); // no repeat bonus yet

        $this->issue($this->observation(1));
        $this->assertSame(35, $this->total()); // +10 type +5 repeat rule
        $this->assertSame(1, PointEntry::withoutGlobalScopes()->where('source', 'rule')->count());
    }

    public function test_low_severity_does_not_trigger_the_high_severity_repeat_rule(): void
    {
        foreach (range(1, 3) as $_) {
            $this->issue($this->observation(3)); // uniform: low, 3 pts
        }
        $this->assertSame(9, $this->total());
    }

    public function test_sanction_fires_when_level_rises_notifies_and_is_idempotent(): void
    {
        $this->issue($this->observation(1)); // 10 -> written warning
        $this->assertSame(1, SanctionEvent::withoutGlobalScopes()->count());
        $this->assertSame('Written warning', $this->branch->fresh()->sanctionLevel->label_en);
        $sanctionAlerts = fn (string $email) => $this->user($email)->notifications->filter(fn ($n) => $n->data['kind'] === 'sanction')->count();
        $this->assertSame(1, $sanctionAlerts('manager@example.test'));
        $this->assertSame(1, $sanctionAlerts('admin@example.test'));
        $this->assertSame(0, $sanctionAlerts('supervisor@example.test')); // supervisors are not told about their own sanction

        PenaltyService::sync($this->branch->fresh()); // same level again: nothing new
        $this->assertSame(1, SanctionEvent::withoutGlobalScopes()->count());

        $this->issue($this->observation(1)); // 20 -> deduction + HR
        $this->assertSame(2, SanctionEvent::withoutGlobalScopes()->count());
        $this->assertTrue(SanctionEvent::withoutGlobalScopes()->latest('id')->first()->refer_hr);
    }

    public function test_points_expire_level_drops_and_a_new_climb_triggers_again(): void
    {
        $this->issue($this->observation(1));
        $this->assertSame(1, SanctionEvent::withoutGlobalScopes()->count());

        Carbon::setTestNow('2027-04-01 09:00:00'); // past the 90-day expiry
        $this->artisan('penalties:sync')->assertSuccessful();
        $this->assertSame(0, $this->total());
        $this->assertNull($this->branch->fresh()->sanction_level_id);

        PenaltyService::manual($this->branch->fresh(), 12, 'test', $this->user('admin@example.test'));
        $this->assertSame(2, SanctionEvent::withoutGlobalScopes()->count());
    }

    public function test_sla_breach_step_awards_points_once_per_stage_run(): void
    {
        // phone use, response stage: started Mon 14th, due Mon 21st. Jump far past 150%.
        $v = $this->observation(2, null, 'wait', Carbon::parse('2026-12-14 09:00:00'));
        Carbon::setTestNow('2026-12-31 09:00:00');

        $this->artisan('sla:tick')->assertSuccessful();
        $entries = PointEntry::withoutGlobalScopes()->where('violation_id', $v->id)->get();
        $this->assertCount(1, $entries);
        $this->assertSame('sla', $entries[0]->source);
        $this->assertSame(2, $entries[0]->points);

        $this->artisan('sla:tick')->assertSuccessful();
        $this->assertSame(1, PointEntry::withoutGlobalScopes()->where('violation_id', $v->id)->count());
    }

    public function test_ledger_is_append_only(): void
    {
        PenaltyService::manual($this->branch, 3, 'x', $this->user('admin@example.test'));
        $e = PointEntry::withoutGlobalScopes()->firstOrFail();
        $this->expectException(LogicException::class);
        $e->update(['points' => 99]);
    }

    public function test_manual_adjustment_is_admin_only_and_validated(): void
    {
        $payload = ['branch_id' => $this->branch->id, 'points' => 7, 'reason' => 'Audit finding'];
        $this->actingAs($this->user('manager@example.test'))->post('/admin/penalties/adjust', $payload)->assertForbidden();

        $this->actingAs($this->user('admin@example.test'));
        $this->post('/admin/penalties/adjust', ['points' => 0] + $payload)->assertSessionHasErrors('points');
        $this->post('/admin/penalties/adjust', ['reason' => ''] + $payload)->assertSessionHasErrors('reason');

        $this->post('/admin/penalties/adjust', $payload)->assertRedirect();
        $this->assertSame(7, $this->total());
        $this->post('/admin/penalties/adjust', ['points' => -3, 'reason' => 'Appeal granted'] + $payload)->assertRedirect();
        $this->assertSame(4, $this->total());
        $this->assertSame($this->user('admin@example.test')->id, PointEntry::withoutGlobalScopes()->first()->created_by);
    }

    public function test_admin_configures_points_ladder_and_rules(): void
    {
        $this->actingAs($this->user('reviewer@example.test'))->get('/admin/penalties')->assertForbidden();
        $this->actingAs($this->user('admin@example.test'))->get('/admin/penalties')->assertOk();

        $type = ViolationType::first();
        $this->put('/admin/penalties/types', ['types' => [$type->id => ['points' => 101, 'points_valid_days' => 90]]])->assertSessionHasErrors();
        $this->put('/admin/penalties/types', ['types' => [$type->id => ['points' => 12, 'points_valid_days' => 30]]])->assertRedirect();
        $this->assertSame(12, $type->fresh()->points);
        $this->assertSame(30, $type->fresh()->points_valid_days);

        $this->post('/admin/penalties/levels', ['min_points' => 10, 'label_ar' => 'x', 'label_en' => 'x'])->assertSessionHasErrors('min_points'); // duplicate
        $this->post('/admin/penalties/levels', ['min_points' => 50, 'label_ar' => 'ص', 'label_en' => 'Max', 'refer_hr' => 1])->assertRedirect();
        $this->assertTrue(SanctionLevel::where('min_points', 50)->first()->refer_hr);

        $this->post('/admin/penalties/rules', ['name_ar' => 'ق', 'name_en' => 'Rule', 'event' => 'bogus', 'window_days' => 30, 'points' => 1])->assertSessionHasErrors('event');
        $this->post('/admin/penalties/rules', ['name_ar' => 'ق', 'name_en' => 'Rule', 'event' => 'issued', 'window_days' => 30, 'points' => 0])->assertSessionHasErrors('points');
        $this->post('/admin/penalties/rules', ['name_ar' => 'ق', 'name_en' => 'Rule', 'event' => 'issued', 'window_days' => 30, 'points' => 4])->assertRedirect();
        $rule = PenaltyRule::where('name_en', 'Rule')->firstOrFail();
        $this->post("/admin/penalties/rules/{$rule->id}/toggle")->assertRedirect();
        $this->assertFalse($rule->fresh()->active);
    }

    public function test_inactive_rule_is_not_applied_and_new_rule_is(): void
    {
        PenaltyRule::query()->update(['active' => false]);
        PenaltyRule::create(['name_ar' => 'ق', 'name_en' => 'Any issue', 'event' => 'issued', 'points' => 4, 'window_days' => 30]);
        $this->issue($this->observation(3)); // low: 3 + 4
        $this->assertSame(7, $this->total());
    }

    public function test_standings_and_ledger_respect_org_scope(): void
    {
        $other = Branch::where('id', '!=', $this->branch->id)->where('company_id', $this->branch->company_id)->first(); // supervisor2's branch
        $foreign = Branch::where('company_id', '!=', $this->branch->company_id)->first();
        PenaltyService::manual($this->branch, 5, 'own', $this->user('admin@example.test'));
        PenaltyService::manual($other, 6, 'sibling', $this->user('admin@example.test'));
        PenaltyService::manual($foreign, 7, 'foreign', $this->user('admin@example.test'));

        $sup = $this->user('supervisor@example.test');
        $this->actingAs($sup)->get('/penalties')->assertOk()->assertSee($this->branch->name_ar)->assertDontSee($other->name_ar);
        $this->get("/penalties/branches/{$this->branch->id}")->assertOk()->assertSee('own');
        $this->get("/penalties/branches/{$other->id}")->assertNotFound();
        $this->get("/penalties/branches/{$foreign->id}")->assertNotFound();

        $this->actingAs($this->user('reviewer@example.test'))->get("/penalties/branches/{$foreign->id}")->assertNotFound(); // other company
        $this->get("/penalties/branches/{$other->id}")->assertOk();
        $this->actingAs($this->user('admin@example.test'))->get("/penalties/branches/{$foreign->id}")->assertOk();
    }

    public function test_pages_load_in_both_languages_and_violation_shows_points(): void
    {
        $v = $this->observation(1);
        $this->issue($v);
        foreach (['admin', 'manager', 'reviewer', 'supervisor'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->actingAs($this->user("$role@example.test"))->withSession(['lang' => $lang]);
                $this->get('/penalties')->assertOk();
                $this->get("/penalties/branches/{$this->branch->id}")->assertOk();
                $this->get('/notifications')->assertOk();
            }
        }
        $this->actingAs($this->user('admin@example.test'))->withSession(['lang' => 'en'])->get("/violations/{$v->id}")->assertOk()->assertSee('Branch points');
        $this->get('/admin/penalties')->assertOk();
    }
}
