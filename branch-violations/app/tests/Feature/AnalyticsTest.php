<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Models\Violation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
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

    public function test_pages_render_for_every_role_and_language(): void
    {
        foreach (['monitor', 'reviewer', 'supervisor', 'manager', 'admin'] as $role) {
            foreach (['ar', 'en'] as $lang) {
                $this->as($role, $lang);
                $this->get('/analytics')->assertOk();
                $this->get('/analytics?from=2020-01-01&to=2030-01-01')->assertOk(); // clamped to a year
                $this->get('/analytics?from=2026-12-10&to=2026-12-01')->assertOk(); // swapped
                $this->get('/releases')->assertOk();
            }
        }
        $this->as('admin')->get('/analytics?from=garbage')->assertSessionHasErrors('from');
    }

    public function test_compare_period_counts_and_scope(): void
    {
        $this->as('admin');
        $v = Violation::first();
        $day = $v->observed_at->format('Y-m-d');
        $n = Violation::whereBetween('observed_at', [$day.' 00:00:00', $day.' 23:59:59'])->count();
        $this->get("/analytics?from=$day&to=$day")->assertOk()->assertViewHas('cur', fn ($c) => $c['violations'] === $n)->assertViewHas('days', 1);
        $sup = User::where('email', 'supervisor@example.test')->firstOrFail();
        $mine = Violation::withoutGlobalScopes()->where('branch_id', $sup->branch_id)->count();
        $this->as('supervisor')->get('/analytics?from=2026-06-01&to=2027-01-01')->assertViewHas('cur', fn ($c) => $c['violations'] <= $mine);
    }

    public function test_csv_export_is_scoped_and_neutralises_formulas(): void
    {
        $v = Violation::first();
        $v->branch->update(['name_en' => '=cmd|calc']);
        $csv = $this->as('admin')->get('/analytics/export?from=2026-06-01&to=2027-01-01')->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString($v->ref, $csv);
        $this->assertStringContainsString("'=cmd|calc", $csv);
        $this->assertStringNotContainsString(',=cmd', $csv);
        $sup = User::where('email', 'supervisor@example.test')->firstOrFail();
        $other = Violation::withoutGlobalScopes()->where('branch_id', '!=', $sup->branch_id)->firstOrFail();
        $this->as('supervisor')->get('/analytics/export?from=2026-06-01&to=2027-01-01')->assertOk();
        $this->assertStringNotContainsString($other->ref, $this->get('/analytics/export?from=2026-06-01&to=2027-01-01')->streamedContent());
    }

    public function test_search_is_scoped_and_role_gated(): void
    {
        $this->as('admin')->getJson('/search?q=B2')->assertOk()->assertJsonFragment(['kind' => 'Branch']);
        $this->getJson('/search?q=a')->assertOk()->assertExactJson([]);
        $this->getJson('/search?q=%25%25')->assertOk();
        $v = Violation::first();
        $this->getJson('/search?q=%23'.$v->ref)->assertJsonFragment(['title' => $v->ref]);
        $sup = User::where('email', 'supervisor@example.test')->firstOrFail();
        $other = Branch::where('id', '!=', $sup->branch_id)->first();
        $this->as('supervisor')->getJson('/search?q='.$other->code)->assertExactJson([]);
        $this->getJson('/search?q=Camera')->assertOk()->assertDontSee('CCTV');
        $this->app['auth']->forgetGuards();
        $this->get('/search?q=zz')->assertRedirect('/login');
    }
}
