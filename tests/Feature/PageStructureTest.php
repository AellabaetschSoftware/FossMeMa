<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class PageStructureTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    public function test_the_tab_title_is_the_page_heading_plus_the_app_name(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->get(route('members.index'))
            ->assertOk()
            ->assertSee('<title>Mitglieder – FossMeMa</title>', false);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('<title>Übersicht – FossMeMa</title>', false);

        $this->actingAs($admin)->get(route('audit-logs.index'))
            ->assertSee('<title>Protokoll (Audit-Log) – FossMeMa</title>', false);
    }

    public function test_every_page_has_exactly_one_main_heading(): void
    {
        $admin = $this->userWithRole('admin');
        $this->completeClub();

        foreach (['dashboard', 'members.index', 'members.create', 'billing-runs.index', 'settings.edit', 'users.index', 'profile.edit', 'audit-logs.index'] as $route) {
            $html = $this->actingAs($admin)->get(route($route))->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, '<h1'), "$route should have one h1");
        }
    }

    public function test_the_app_does_not_load_anything_from_third_party_servers(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['dashboard', 'members.index'] as $route) {
            $html = $this->actingAs($admin)->get(route($route))->assertOk()->getContent();

            preg_match_all('/(?:src|href)="(https?:\/\/[^"]+)"/', $html, $matches);
            $external = array_filter($matches[1], fn ($url) => ! str_starts_with($url, config('app.url')) && ! str_contains($url, '127.0.0.1') && ! str_contains($url, 'localhost'));

            $this->assertSame([], array_values($external), "$route loads external resources");
        }
    }

    public function test_table_headers_declare_their_scope(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file->isFile() && preg_match('/<th (?![^>]*scope=)/', file_get_contents($file->getPathname()))) {
                $offenders[] = str_replace(resource_path('views').'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Add scope="col" to table headers');
    }
}
