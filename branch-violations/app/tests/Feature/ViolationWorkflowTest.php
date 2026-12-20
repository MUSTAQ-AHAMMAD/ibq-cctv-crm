<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\StatusLog;
use App\Models\User;
use App\Models\Violation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class ViolationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /** A fresh observation on the first branch (supervisor@ owns it, supervisor2@ owns the next). */
    private function observation(string $status = 'obs'): Violation
    {
        $b = Branch::orderBy('id')->first();
        $v = Violation::withoutGlobalScopes()->create([
            'branch_id' => $b->id, 'company_id' => $b->company_id, 'region_id' => $b->region_id, 'violation_type_id' => 1,
            'observed_at' => now(), 'status' => $status, 'created_by' => $this->user('monitor@example.test')->id,
        ]);
        $v->update(['ref' => 'T-'.$v->id]);

        return $v;
    }

    /** 1x1 PNG (no GD needed); the controller sniffs the real mime from content. */
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/violations')->assertRedirect('/login');
    }

    public function test_login_with_bad_password_fails(): void
    {
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_monitor_submits_observation_with_evidence(): void
    {
        $branch = Branch::first();
        $this->actingAs($this->user('monitor@example.test'))->post('/violations', [
            'branch_id' => $branch->id,
            'observed_at' => '2026-12-18T22:10',
            'items' => [
                ['violation_type_id' => 1, 'description' => 'closed early', 'files' => [$this->png('a.png')]],
                ['violation_type_id' => 2],
            ],
        ])->assertRedirect();

        $v = Violation::withoutGlobalScopes()->where('description', 'closed early')->firstOrFail();
        $this->assertSame('obs', $v->status);
        $this->assertSame('2026-12-18 19:10:00', $v->observed_at->utc()->format('Y-m-d H:i:s')); // Riyadh +3 -> UTC
        $this->assertCount(1, $v->evidence);
        $this->assertSame(64, strlen($v->evidence[0]->sha256));
        Storage::disk('local')->assertExists($v->evidence[0]->path);
        $this->assertSame(2, Violation::withoutGlobalScopes()->where('created_by', $v->created_by)->where('observed_at', $v->observed_at)->count());
        $this->assertDatabaseHas('status_log', ['violation_id' => $v->id, 'action' => 'observe']);
    }

    public function test_only_monitor_or_admin_can_submit(): void
    {
        $this->actingAs($this->user('reviewer@example.test'))->get('/violations/create')->assertForbidden();
        $this->actingAs($this->user('supervisor@example.test'))->post('/violations', [])->assertForbidden();
    }

    public function test_cannot_log_against_a_branch_outside_scope(): void
    {
        $other = Branch::where('company_id', '!=', $this->user('reviewer@example.test')->company_id)->first();
        $monitor = $this->user('monitor@example.test');
        $monitor->update(['company_id' => $this->user('reviewer@example.test')->company_id]);

        $this->actingAs($monitor)->post('/violations', ['branch_id' => $other->id, 'observed_at' => '2026-12-18T10:00', 'items' => [['violation_type_id' => 1]]])
            ->assertSessionHasErrors('branch_id');
    }

    public function test_full_lifecycle_to_closure(): void
    {
        $v = $this->observation();

        $this->actingAs($this->user('reviewer@example.test'))->post("/violations/{$v->id}/issue")->assertRedirect();
        $v->refresh();
        $this->assertSame('wait', $v->status);
        $this->assertSame('response', $v->sla_stage);
        $this->assertNotNull($v->sla_due_at);

        $this->actingAs($this->user('supervisor@example.test'))->post("/violations/{$v->id}/respond", [
            'note' => 'Counselled employee', 'files' => [$this->png('proof.png')],
        ])->assertRedirect();
        $this->assertSame('resp', $v->fresh()->status);
        $this->assertDatabaseHas('evidence', ['violation_id' => $v->id, 'kind' => 'proof']);

        $this->actingAs($this->user('manager@example.test'))->post("/violations/{$v->id}/approve")->assertRedirect();
        $v->refresh();
        $this->assertSame('closed', $v->status);
        $this->assertNotNull($v->closed_at);
        $this->assertSame(3, StatusLog::where('violation_id', $v->id)->where('action', '!=', 'observe')->count());
    }

    public function test_send_back_returns_to_branch_and_reject_needs_a_reason(): void
    {
        $v = $this->observation('resp');
        $this->actingAs($this->user('manager@example.test'))->post("/violations/{$v->id}/send_back", [])->assertSessionHasErrors('note');
        $this->post("/violations/{$v->id}/send_back", ['note' => 'Need photo'])->assertRedirect();
        $this->assertSame('wait', $v->fresh()->status);

        $o = $this->observation();
        $this->actingAs($this->user('reviewer@example.test'))->post("/violations/{$o->id}/reject", [])->assertSessionHasErrors('note');
        $this->assertSame('obs', $o->fresh()->status);
    }

    public function test_roles_cannot_perform_other_roles_actions(): void
    {
        $v = $this->observation();
        $this->actingAs($this->user('monitor@example.test'))->post("/violations/{$v->id}/issue")->assertForbidden();
        $this->actingAs($this->user('supervisor@example.test'))->post("/violations/{$v->id}/issue")->assertForbidden();

        // wrong state: cannot approve something not yet responded to
        $this->actingAs($this->user('manager@example.test'))->post("/violations/{$v->id}/approve")->assertForbidden();
        $this->assertSame('obs', $v->fresh()->status);
    }

    public function test_org_scope_hides_other_branches_everywhere(): void
    {
        $v = $this->observation('wait');
        $ev = $v->evidence()->create(['kind' => 'observation', 'path' => 'evidence/x.jpg', 'original_name' => 'x.jpg', 'mime' => 'image/jpeg', 'size' => 1, 'sha256' => str_repeat('a', 64), 'uploaded_by' => $v->created_by]);

        $outsider = $this->user('supervisor2@example.test'); // different branch
        $this->actingAs($outsider)->get("/violations/{$v->id}")->assertNotFound();
        $this->get("/evidence/{$ev->id}")->assertNotFound();
        $this->post("/violations/{$v->id}/respond", ['note' => 'x'])->assertNotFound();
        $this->assertFalse(Violation::pluck('id')->contains($v->id));

        $this->actingAs($this->user('supervisor@example.test'))->get("/violations/{$v->id}")->assertOk();
    }

    public function test_status_log_is_append_only(): void
    {
        $log = StatusLog::first();
        $this->expectException(LogicException::class);
        $log->update(['note' => 'tamper']);
    }

    public function test_every_role_can_load_core_pages_in_both_languages(): void
    {
        $v = $this->observation();
        foreach (['admin', 'monitor', 'reviewer', 'supervisor', 'manager'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->actingAs($this->user("$role@example.test"))->withSession(['lang' => $lang]);
                $this->get('/dashboard')->assertOk();
                $this->get('/violations')->assertOk();
                $this->get('/violations?queue=review&q=Riyadh')->assertOk();
            }
        }
        $this->actingAs($this->user('admin@example.test'))->get("/violations/{$v->id}")->assertOk()->assertSee($v->ref);
    }
}
