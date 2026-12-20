<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Detection;
use App\Models\IntakeKey;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Support\Workflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TriageTest extends TestCase
{
    use RefreshDatabase;

    private string $token;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Workflow::flush();
        Storage::fake('local');
        Detection::withoutGlobalScopes()->delete();
        [, $this->token] = IntakeKey::issue('Test system', null);
        $this->branch = Branch::orderBy('id')->first(); // Ibraq
    }

    private function png(string $name = 'f.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    private function payload(array $over = []): array
    {
        return $over + ['external_id' => 'E-1', 'branch_code' => $this->branch->code, 'type' => '1', 'title' => 'After-hours intrusion',
            'camera' => 'Camera 9', 'detected_at' => now()->subHour()->toIso8601String(), 'files' => [$this->png()]];
    }

    private function send(array $p, ?string $token = null)
    {
        return $this->withHeader('Authorization', 'Bearer '.($token ?? $this->token))->post('/api/intake/detections', $p, ['Accept' => 'application/json']);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function detection(array $over = []): Detection
    {
        $this->send($this->payload($over))->assertSuccessful();

        return Detection::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    public function test_intake_requires_a_valid_active_key(): void
    {
        $this->post('/api/intake/detections', $this->payload(), ['Accept' => 'application/json'])->assertStatus(401);
        $this->send($this->payload(), 'cctv_wrong')->assertStatus(401);
        IntakeKey::query()->update(['active' => false]);
        $this->send($this->payload())->assertStatus(401);
        $this->assertSame(0, Detection::withoutGlobalScopes()->count());
    }

    public function test_intake_stores_detection_with_media_and_is_idempotent(): void
    {
        $r = $this->send($this->payload())->assertCreated()->assertJson(['duplicate' => false, 'status' => 'triage']);
        $d = Detection::withoutGlobalScopes()->findOrFail($r->json('id'));
        $this->assertSame($this->branch->company_id, $d->company_id);
        $this->assertCount(1, $d->media);
        Storage::disk('local')->assertExists($d->media[0]->path);

        $this->send($this->payload())->assertOk()->assertJson(['duplicate' => true, 'id' => $d->id]);
        $this->assertSame(1, Detection::withoutGlobalScopes()->count());
        $this->assertNotNull(IntakeKey::first()->last_used_at);
    }

    public function test_intake_validation_type_by_name_and_company_restriction(): void
    {
        $this->send($this->payload(['branch_code' => 'NOPE']))->assertStatus(422);
        $this->send($this->payload(['type' => 'No such type', 'external_id' => 'E-2']))->assertStatus(422)->assertJson(['error' => 'unknown_type']);
        $this->send($this->payload(['files' => [UploadedFile::fake()->create('x.exe', 10)], 'external_id' => 'E-3']))->assertStatus(422);
        $this->send($this->payload(['detected_at' => now()->addDays(5)->toIso8601String(), 'external_id' => 'E-4']))->assertStatus(422);

        $name = ViolationType::find(2)->name_en;
        $this->send($this->payload(['type' => $name, 'external_id' => 'E-5']))->assertCreated();
        $this->assertSame(2, Detection::withoutGlobalScopes()->where('external_id', 'E-5')->value('violation_type_id'));

        $other = \App\Models\Company::where('id', '!=', $this->branch->company_id)->first();
        [, $restricted] = IntakeKey::issue('Limited', $other->id);
        $this->send($this->payload(['external_id' => 'E-6']), $restricted)->assertStatus(403);
    }

    public function test_escalate_creates_a_violation_with_evidence_and_sla_once(): void
    {
        $d = $this->detection();
        $this->actingAs($this->user('reviewer@example.test'))->post("/triage/detections/{$d->id}/escalate", ['note' => 'confirmed on camera'])->assertRedirect();

        $d->refresh();
        $this->assertSame('escalated', $d->status);
        $v = Violation::withoutGlobalScopes()->findOrFail($d->violation_id);
        $this->assertSame(Workflow::initial(), $v->status);
        $this->assertNotNull($v->sla_due_at);
        $this->assertSame($d->detected_at->getTimestamp(), $v->observed_at->getTimestamp());
        $this->assertStringContainsString('confirmed on camera', $v->description);
        $this->assertSame(1, $v->evidence()->count());
        $this->assertSame('observe', $v->logs()->first()->action);

        $this->post("/triage/detections/{$d->id}/escalate")->assertStatus(409); // no double escalate
        $this->post("/triage/detections/{$d->id}/dismiss", ['reason' => 'x'])->assertStatus(409);
        $this->assertSame(1, Violation::withoutGlobalScopes()->where('description', 'like', 'After-hours%')->count());
    }

    public function test_dismiss_needs_a_reason_and_blocks_escalation(): void
    {
        $d = $this->detection();
        $this->actingAs($this->user('monitor@example.test'));
        $this->post("/triage/detections/{$d->id}/dismiss", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/triage/detections/{$d->id}/dismiss", ['reason' => 'Staff after hours, authorised'])->assertRedirect();
        $this->assertSame('dismissed', $d->fresh()->status);
        $this->post("/triage/detections/{$d->id}/escalate")->assertStatus(409);
        $this->assertSame(0, Violation::withoutGlobalScopes()->where('description', 'like', 'After-hours%')->count());
    }

    public function test_access_and_scope(): void
    {
        $d = $this->detection();
        $other = Branch::where('company_id', '!=', $this->branch->company_id)->first();
        $foreign = $this->detection(['external_id' => 'E-F', 'branch_code' => $other->code]);

        $this->actingAs($this->user('supervisor@example.test'))->get('/triage')->assertForbidden();
        $this->post("/triage/detections/{$d->id}/dismiss", ['reason' => 'x'])->assertForbidden();

        $this->actingAs($this->user('reviewer@example.test')); // Ibraq only
        $this->get("/triage/detections/{$d->id}")->assertOk();
        $this->get("/triage/detections/{$foreign->id}")->assertNotFound();
        $this->get('/triage/media/'.$foreign->media[0]->id)->assertNotFound();
        $this->get('/triage/media/'.$d->media[0]->id)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post("/triage/detections/{$foreign->id}/escalate")->assertNotFound();
        $this->assertSame('triage', $foreign->fresh()->status);
    }

    public function test_media_carries_camera_angles_into_the_viewer(): void
    {
        $this->send($this->payload(['external_id' => 'E-A', 'files' => [$this->png('a.png'), $this->png('b.png'), $this->png('c.png')], 'cameras' => ['Entrance', 'Cash desk']]))->assertCreated();
        $d = Detection::withoutGlobalScopes()->where('external_id', 'E-A')->firstOrFail();
        $this->assertSame(['Entrance', 'Cash desk', 'Camera 9'], $d->media->pluck('camera')->all()); // missing entry falls back to the detection camera
        $this->actingAs($this->user('reviewer@example.test'))->withSession(['lang' => 'en']);
        $this->get("/triage/detections/{$d->id}")->assertOk()->assertSee('data-cam="Entrance"', false)->assertSee('data-cam="Cash desk"', false);
        $this->send($this->payload(['external_id' => 'E-B', 'cameras' => [str_repeat('x', 101)]]))->assertStatus(422);
    }

    public function test_pages_render_in_both_languages(): void
    {
        $d = $this->detection();
        $this->send($this->payload(['external_id' => 'E-9', 'files' => []]))->assertCreated();
        foreach (['monitor', 'reviewer', 'manager', 'admin'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->actingAs($this->user("$role@example.test"))->withSession(['lang' => $lang]);
                $this->get('/triage')->assertOk();
                $this->get('/triage?by=branch&sort=open&days=7&q=a')->assertOk();
                $this->get("/triage/board/type/{$d->violation_type_id}")->assertOk()->assertSee('After-hours intrusion');
                $this->get("/triage/board/branch/{$d->branch_id}?q=E-9")->assertOk();
                $this->get("/triage/detections/{$d->id}?by=branch")->assertOk();
            }
        }
        $this->get('/triage/board/bogus/1')->assertNotFound();
    }

    public function test_admin_issues_keys_shown_once_and_non_admins_are_blocked(): void
    {
        $this->actingAs($this->user('manager@example.test'))->get('/admin/intake')->assertForbidden();
        $this->actingAs($this->user('admin@example.test'));
        $r = $this->post('/admin/intake', ['name' => 'Hik gateway', 'company_id' => ''])->assertRedirect();
        $token = session('token');
        $this->assertStringStartsWith('cctv_', $token);
        $key = IntakeKey::where('name', 'Hik gateway')->firstOrFail();
        $this->assertNotSame($token, $key->token_hash);                 // only the hash is stored
        $this->send($this->payload(['external_id' => 'E-K']), $token)->assertCreated();

        $this->get('/admin/intake')->assertOk()->assertSee($token); // flashed once, on the page the admin lands on
        $this->get('/admin/intake')->assertOk()->assertDontSee($token); // never again
        $this->post("/admin/intake/{$key->id}/toggle");
        $this->send($this->payload(['external_id' => 'E-K2']), $token)->assertStatus(401);
        $this->post('/admin/intake', ['name' => ''])->assertSessionHasErrors('name');
    }
}
