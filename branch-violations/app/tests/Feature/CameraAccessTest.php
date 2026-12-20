<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Detection;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CameraAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_camera_allow_list_hides_other_cameras_everywhere(): void
    {
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $a = Detection::withoutGlobalScopes()->where('status', 'triage')->firstOrFail();
        $b = Detection::withoutGlobalScopes()->where('status', 'triage')->where('id', '!=', $a->id)->firstOrFail();
        $a->update(['camera' => 'Cam-A']);
        $b->update(['camera' => 'Cam-B']);

        $rev = User::where('email', 'reviewer@example.test')->firstOrFail();
        $rev->update(['cameras' => ' Cam-A , ']);
        $this->assertSame(['Cam-A'], $rev->cameraList());

        $this->actingAs($rev)->withSession(['lang' => 'en']);
        $this->get("/triage/detections/{$a->id}")->assertOk();
        $this->get("/triage/detections/{$b->id}")->assertNotFound();
        $this->post("/triage/detections/{$b->id}/dismiss", ['reason' => 'x'])->assertNotFound();
        $this->getJson('/search?q='.urlencode($b->title))->assertJsonMissing(['sub' => '#'.$b->external_id]);

        $rev->update(['cameras' => null]);
        $this->assertNull($rev->fresh()->cameraList());
        $this->get("/triage/detections/{$b->id}")->assertOk();

        $this->actingAs($admin);
        $user = User::where('email', 'monitor@example.test')->firstOrFail();
        $this->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'role' => 'monitor', 'active' => 1, 'cameras' => ' Door ,, Till '])->assertSessionHasNoErrors();
        $this->assertSame('Door,Till', $user->fresh()->cameras);
        $this->get('/admin/users')->assertOk()->assertSee('Door,Till');
    }

    public function test_theme_toggle_is_in_the_layout(): void
    {
        $this->actingAs(User::where('email', 'admin@example.test')->firstOrFail())->get('/dashboard')->assertOk()->assertSee('id="thm"', false)->assertSee("dataset.theme", false);
    }
}
