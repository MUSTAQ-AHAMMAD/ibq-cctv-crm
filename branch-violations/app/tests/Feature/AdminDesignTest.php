<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Region;
use App\Models\User;
use App\Models\Violation;
use App\Models\WorkflowRevision;
use App\Models\WorkflowStatus;
use App\Models\WorkflowTransition;
use App\Support\Workflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Workflow::flush();
    }

    protected function tearDown(): void
    {
        Workflow::flush();
        parent::tearDown();
    }

    /** A response-submitted violation inside the demo manager's company. */
    private function respViolation(): Violation
    {
        return Violation::withoutGlobalScopes()->where('status', 'resp')->where('company_id', User::where('email', 'manager@example.test')->value('company_id'))->firstOrFail();
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_admin_pages_are_admin_only_and_render_in_both_languages(): void
    {
        foreach (['/admin/workflow', '/admin/org', '/admin/users'] as $url) {
            $this->as('manager@example.test')->get($url)->assertForbidden();
            foreach (['ar', 'en'] as $lang) {
                $this->as('admin@example.test')->withSession(['lang' => $lang])->get($url)->assertOk();
            }
        }
    }

    public function test_new_action_and_status_drive_the_engine_and_stepper(): void
    {
        $this->as('admin@example.test');
        $this->post('/admin/workflow/statuses', ['key' => 'legal', 'label_ar' => 'قانوني', 'label_en' => 'Legal review', 'color' => '#123456', 'kind' => 'open'])->assertRedirect();
        $this->post('/admin/workflow/transitions', ['action' => 'escalate_legal', 'label_ar' => 'تحويل للقانونية', 'label_en' => 'Refer to legal', 'verb_ar' => 'حُوّلت', 'verb_en' => 'Referred to legal',
            'from_statuses' => ['resp'], 'to_status' => 'legal', 'roles' => ['manager'], 'requires_note' => 1])->assertRedirect();
        $this->assertSame(2, WorkflowRevision::count());

        $v = $this->respViolation();
        $this->as('manager@example.test')->get("/violations/{$v->id}")->assertOk()->assertSee('تحويل للقانونية');
        $this->post("/violations/{$v->id}/escalate_legal")->assertSessionHasErrors('note');
        $this->post("/violations/{$v->id}/escalate_legal", ['note' => 'contract breach'])->assertRedirect();
        $this->assertSame('legal', $v->fresh()->status);
        $this->assertNull($v->fresh()->sla_stage); // no SLA stage assigned to the new status
        $this->as('manager@example.test')->get("/violations/{$v->id}")->assertOk()->assertSee('قانوني');
        $this->as('reviewer@example.test')->post("/violations/{$v->id}/approve")->assertForbidden();
    }

    public function test_removing_a_role_from_an_action_takes_effect_immediately(): void
    {
        $x = WorkflowTransition::where('action', 'approve')->first();
        $v = $this->respViolation();
        $this->as('manager@example.test')->post("/violations/{$v->id}/approve")->assertRedirect();
        $this->assertSame('closed', $v->fresh()->status);

        $v2 = $this->respViolation();
        $this->as('admin@example.test')->put('/admin/workflow/transitions', ['transitions' => [$x->id => [
            'label_ar' => $x->label_ar, 'label_en' => $x->label_en, 'verb_ar' => $x->verb_ar, 'verb_en' => $x->verb_en,
            'from_statuses' => ['resp'], 'to_status' => 'closed', 'roles' => ['admin'], 'effect' => 'close']]])->assertRedirect();
        $this->as('manager@example.test')->post("/violations/{$v2->id}/approve")->assertForbidden();
        $this->as('admin@example.test')->post("/violations/{$v2->id}/approve")->assertRedirect();
        $this->assertNotNull($v2->fresh()->closed_at);
    }

    public function test_designer_validation_and_delete_guards(): void
    {
        $this->as('admin@example.test');
        $x = WorkflowTransition::first();
        $bad = fn (array $over) => ['transitions' => [$x->id => $over + ['label_ar' => 'a', 'label_en' => 'a', 'verb_ar' => 'a', 'verb_en' => 'a', 'from_statuses' => ['obs'], 'to_status' => 'wait', 'roles' => ['admin']]]];
        $this->put('/admin/workflow/transitions', $bad(['to_status' => 'nope']))->assertSessionHasErrors('transitions.'.$x->id.'.to_status');
        $this->put('/admin/workflow/transitions', $bad(['roles' => ['wizard']]))->assertSessionHasErrors();
        $this->put('/admin/workflow/transitions', $bad(['from_statuses' => []]))->assertSessionHasErrors();

        $this->post('/admin/workflow/statuses', ['key' => 'Bad Key', 'label_ar' => 'x', 'label_en' => 'x', 'color' => '#000000', 'kind' => 'open'])->assertSessionHasErrors('key');
        $this->post('/admin/workflow/statuses', ['key' => 'obs', 'label_ar' => 'x', 'label_en' => 'x', 'color' => '#000000', 'kind' => 'open'])->assertSessionHasErrors('key');

        $this->delete('/admin/workflow/statuses/'.WorkflowStatus::where('key', 'obs')->value('id'))->assertSessionHasErrors('statuses'); // initial + used
        $this->delete('/admin/workflow/statuses/'.WorkflowStatus::where('key', 'closed')->value('id'))->assertSessionHasErrors('statuses'); // used by action
        $this->assertSame(5, WorkflowStatus::count());

        // statuses form: final status cannot run an SLA clock; initial must be open
        $rows = WorkflowStatus::all()->mapWithKeys(fn ($s) => [$s->id => ['label_ar' => $s->label_ar, 'label_en' => $s->label_en, 'color' => $s->color, 'kind' => $s->kind, 'sla_stage' => $s->sla_stage, 'position' => $s->position]])->all();
        $closed = WorkflowStatus::where('key', 'closed')->value('id');
        $obs = WorkflowStatus::where('key', 'obs')->value('id');
        $rows[$closed]['sla_stage'] = 'review';
        $this->put('/admin/workflow/statuses', ['statuses' => $rows, 'initial' => $obs])->assertSessionHasErrors('statuses');
        $rows[$closed]['sla_stage'] = null;
        $this->put('/admin/workflow/statuses', ['statuses' => $rows, 'initial' => $closed])->assertSessionHasErrors('statuses');
        $this->put('/admin/workflow/statuses', ['statuses' => $rows, 'initial' => $obs])->assertRedirect();
    }

    public function test_org_crud_and_branch_move_guard(): void
    {
        $this->as('admin@example.test');
        $this->post('/admin/org/companies', ['code' => 'NEW', 'name_ar' => 'جديد', 'name_en' => 'New', 'color' => '#abcdef'])->assertRedirect();
        $this->post('/admin/org/companies', ['code' => 'NEW', 'name_ar' => 'x', 'name_en' => 'x', 'color' => '#abcdef'])->assertSessionHasErrors('code');
        $this->post('/admin/org/regions', ['country' => 'XX', 'name_ar' => 'x', 'name_en' => 'x'])->assertSessionHasErrors('country');
        $this->post('/admin/org/regions', ['country' => 'OM', 'name_ar' => 'مسقط', 'name_en' => 'Muscat'])->assertRedirect();

        $c = Company::where('code', 'NEW')->first();
        $r = Region::where('name_en', 'Muscat')->first();
        $this->post('/admin/org/branches', ['company_id' => $c->id, 'region_id' => $r->id, 'code' => 'NEW-1', 'city_ar' => 'مسقط', 'city_en' => 'Muscat', 'name_ar' => 'فرع', 'name_en' => 'Branch', 'timezone' => 'Nowhere/Land'])->assertSessionHasErrors('timezone');
        $this->post('/admin/org/branches', ['company_id' => $c->id, 'region_id' => $r->id, 'code' => 'NEW-1', 'city_ar' => 'مسقط', 'city_en' => 'Muscat', 'name_ar' => 'فرع', 'name_en' => 'Branch', 'timezone' => 'Asia/Muscat'])->assertRedirect();
        $fresh = Branch::where('code', 'NEW-1')->first();
        $this->assertSame('5,6', $fresh->weekend);

        // empty branch can move; one with violations cannot
        $this->put("/admin/org/branches/{$fresh->id}", ['company_id' => Company::first()->id, 'region_id' => $r->id, 'code' => 'NEW-1', 'city_ar' => 'م', 'city_en' => 'M', 'name_ar' => 'ف', 'name_en' => 'B', 'timezone' => 'Asia/Muscat', 'weekend' => '6,7'])->assertRedirect();
        $this->assertSame('6,7', $fresh->fresh()->weekend);
        $used = Branch::find(Violation::withoutGlobalScopes()->first()->branch_id);
        $other = Company::where('id', '!=', $used->company_id)->first();
        $this->put("/admin/org/branches/{$used->id}", ['company_id' => $other->id, 'region_id' => $used->region_id, 'code' => $used->code, 'city_ar' => 'م', 'city_en' => 'M', 'name_ar' => 'ف', 'name_en' => 'B', 'timezone' => $used->timezone])->assertSessionHasErrors('branch');
        $this->assertSame($used->company_id, $used->fresh()->company_id);
    }

    public function test_user_management_rules(): void
    {
        $admin = User::where('email', 'admin@example.test')->first();
        $branch = Branch::first();
        $this->as('admin@example.test');
        $new = ['name' => 'N', 'email' => 'n@example.test', 'role' => 'supervisor', 'password' => 'short', 'branch_id' => $branch->id, 'active' => 1];
        $this->post('/admin/users', $new)->assertSessionHasErrors('password');
        $this->post('/admin/users', ['password' => 'long-enough-pw', 'branch_id' => null] + $new)->assertStatus(422); // supervisor without branch
        $this->post('/admin/users', ['password' => 'long-enough-pw'] + $new)->assertRedirect();
        $this->post('/admin/users', ['password' => 'long-enough-pw'] + $new)->assertSessionHasErrors('email');

        $u = User::where('email', 'n@example.test')->first();
        $this->assertTrue(\Hash::check('long-enough-pw', $u->password));
        $this->put("/admin/users/{$u->id}", ['name' => 'N2', 'email' => 'n@example.test', 'role' => 'supervisor', 'branch_id' => $branch->id])->assertRedirect();
        $this->assertFalse($u->fresh()->active);                                 // unchecked box = deactivated
        $this->assertTrue(\Hash::check('long-enough-pw', $u->fresh()->password)); // blank password keeps old one

        $this->put("/admin/users/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'manager', 'active' => 1])->assertSessionHasErrors('user');
        $this->put("/admin/users/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'admin'])->assertSessionHasErrors('user');
        $this->assertSame('admin', $admin->fresh()->role);
    }
}
