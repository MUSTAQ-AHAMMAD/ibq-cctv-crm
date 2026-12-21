<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Camera;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role, string $lang = 'en'): static
    {
        return $this->actingAs(User::where('email', "$role@example.test")->firstOrFail())->withSession(['lang' => $lang]);
    }

    public function test_wall_renders_for_allowed_roles_only(): void
    {
        foreach (['monitor', 'reviewer', 'manager', 'admin'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->as($role, $lang)->get('/live')->assertOk()->assertSee('wall');
                $this->get('/live?branch=999')->assertOk();
            }
        }
        $this->as('supervisor')->get('/live')->assertForbidden();
        $this->as('manager')->get('/admin/cameras')->assertForbidden();
    }

    public function test_wall_respects_org_scope_and_camera_allow_list(): void
    {
        $mgr = User::where('email', 'manager@example.test')->firstOrFail();
        $mine = Camera::withoutGlobalScopes()->where('company_id', $mgr->company_id)->first();
        $other = Camera::withoutGlobalScopes()->where('company_id', '!=', $mgr->company_id)->firstOrFail();
        $mine?->update(['name' => 'Vault', 'stream_url' => 'https://cams.example.test/vault.m3u8']);
        $other->update(['stream_url' => 'https://cams.example.test/other.m3u8']);

        $r = $this->as('manager')->get('/live')->assertOk()->assertDontSee('other.m3u8', false);
        if ($mine) {
            $r->assertSee('vault.m3u8', false);
            $mgr->update(['cameras' => 'Nothing-Else']);
            $this->actingAs($mgr->fresh())->get('/live')->assertDontSee('vault.m3u8', false);
        }
    }

    public function test_admin_manages_cameras_and_url_scheme_is_validated(): void
    {
        $b = Branch::firstOrFail();
        $this->as('admin');
        $this->post('/admin/cameras', ['branch_id' => $b->id, 'name' => 'Back door', 'kind' => 'hls', 'stream_url' => 'https://x.example.test/a.m3u8', 'active' => 1])->assertSessionHasNoErrors();
        $c = Camera::where('name', 'Back door')->firstOrFail();
        $this->assertSame($b->company_id, $c->company_id);
        $this->post('/admin/cameras', ['branch_id' => $b->id, 'name' => 'Back door', 'kind' => 'hls'])->assertSessionHasErrors('name');
        $this->post('/admin/cameras', ['branch_id' => $b->id, 'name' => 'Bad', 'kind' => 'hls', 'stream_url' => 'javascript:alert(1)'])->assertSessionHasErrors('stream_url');
        $this->post('/admin/cameras', ['branch_id' => $b->id, 'name' => 'Bad2', 'kind' => 'rtsp'])->assertSessionHasErrors('kind');
        $this->put("/admin/cameras/{$c->id}", ['name' => 'Back door', 'kind' => 'image', 'stream_url' => '', 'active' => 0])->assertSessionHasNoErrors();
        $this->assertNull($c->fresh()->stream_url);
        $this->assertFalse($c->fresh()->active);
        $this->put("/admin/cameras/{$c->id}", ['branch_id' => 2, 'name' => 'x', 'kind' => 'hls'])->assertSessionHasErrors('branch_id');
        $this->get('/admin/cameras')->assertOk();
    }
}
