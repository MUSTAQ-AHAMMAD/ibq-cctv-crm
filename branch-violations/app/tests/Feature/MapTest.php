<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapTest extends TestCase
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

    public function test_map_and_timeline_render_for_every_role_in_both_languages(): void
    {
        $b = Branch::first();
        foreach (['monitor', 'reviewer', 'supervisor', 'manager', 'admin'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->as($role, $lang);
                foreach ([7, 30, 90, 5] as $days) {
                    $this->get("/map?days=$days")->assertOk();
                }
                $this->get('/map')->assertOk()->assertSee('leaflet');
                $id = $role === 'supervisor' ? User::where('email', 'supervisor@example.test')->value('branch_id') : $b->id;
                $this->get('/branches/'.$id)->assertOk();
            }
        }
    }

    public function test_scope_hides_other_branches_and_detections_are_role_gated(): void
    {
        $sup = User::where('email', 'supervisor@example.test')->firstOrFail();
        $other = Branch::where('id', '!=', $sup->branch_id)->firstOrFail();
        $this->as('supervisor')->get('/branches/'.$other->id)->assertNotFound();
        $this->get('/branches/'.$sup->branch_id)->assertOk()->assertDontSee('CCTV');
        $this->as('admin')->get('/branches/'.Branch::first()->id)->assertOk();
    }

    public function test_admin_saves_coordinates_and_rejects_bad_ones(): void
    {
        $b = Branch::first();
        $base = $b->only(['company_id', 'region_id', 'code', 'city_ar', 'city_en', 'name_ar', 'name_en', 'timezone']);
        $this->as('admin')->put('/admin/org/branches/'.$b->id, $base + ['lat' => '24.5', 'lng' => '46.5'])->assertSessionHasNoErrors();
        $this->assertEquals(24.5, $b->fresh()->lat);
        $this->put('/admin/org/branches/'.$b->id, $base + ['lat' => '91', 'lng' => '46'])->assertSessionHasErrors('lat');
    }
}
