<?php

namespace Tests\Feature;

use App\Release\LicenseInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class LicensePageTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private string $generated;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generated = base_path(LicenseInventory::FILE);
        $this->assertFileDoesNotExist($this->generated, 'A generated license file would hide the development fallback.');
    }

    protected function tearDown(): void
    {
        @unlink($this->generated);

        parent::tearDown();
    }

    /**
     * @param  array<int, array<string, mixed>>  $components
     */
    private function generate(array $components): void
    {
        file_put_contents($this->generated, json_encode(['components' => $components]));
    }

    /**
     * @return array<string, mixed>
     */
    private function fakeComponent(string $name, string $license = 'MIT', string $text = 'License text'): array
    {
        return ['name' => $name, 'version' => '1.0.0', 'ecosystem' => 'composer', 'licenses' => [$license], 'homepage' => 'https://example.test', 'text' => $text];
    }

    public function test_the_page_is_public(): void
    {
        $this->get(route('licenses'))
            ->assertOk()
            ->assertSee('Lizenzen')
            ->assertSee('laravel/framework');
    }

    public function test_the_page_shows_the_development_notice_without_the_generated_file(): void
    {
        $this->get(route('licenses'))->assertSee('nur in Release-Paketen vollständig');
    }

    public function test_the_page_renders_a_generated_file(): void
    {
        $this->generate([$this->fakeComponent('acme/widget', 'BSD-3-Clause', 'Widget license text')]);

        $this->get(route('licenses'))
            ->assertOk()
            ->assertSee('acme/widget')
            ->assertSee('BSD-3-Clause')
            ->assertSee('Widget license text')
            ->assertDontSee('nur in Release-Paketen vollständig');
    }

    public function test_license_text_is_escaped(): void
    {
        $this->generate([$this->fakeComponent('acme/widget', 'MIT', '<script>alert(1)</script>')]);

        $this->get(route('licenses'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_a_corrupt_file_falls_back_instead_of_failing(): void
    {
        file_put_contents($this->generated, '{not json');

        $this->get(route('licenses'))->assertOk()->assertSee('nur in Release-Paketen vollständig');
    }

    public function test_the_lgpl_notice_names_the_lgpl_components(): void
    {
        $this->generate([$this->fakeComponent('acme/lgpl-lib', 'LGPL-3.0-only'), $this->fakeComponent('acme/mit-lib', 'MIT')]);

        $response = $this->get(route('licenses'))->assertSee('LGPL');

        $notice = (string) preg_match('/id="lgpl-notice".*?<\/div>/s', $response->getContent(), $match) ? $match[0] : '';
        $this->assertStringContainsString('acme/lgpl-lib', $notice);
        $this->assertStringNotContainsString('acme/mit-lib', $notice);
    }

    public function test_the_page_is_reachable_for_users_who_must_change_the_password(): void
    {
        $this->seedBaseData();
        $user = $this->userWithRole('readonly');
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get(route('licenses'))->assertOk();
    }

    public function test_the_links_are_shown(): void
    {
        $this->seedBaseData();
        $link = 'href="'.route('licenses').'"';

        $this->get(route('login'))->assertSee($link, false);
        $this->actingAs($this->userWithRole('admin'))->get(route('dashboard'))->assertSee($link, false);
    }

    public function test_the_page_structure(): void
    {
        $html = (string) $this->get(route('licenses'))->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('table-stack', $html);
        $this->assertStringContainsString('scope="col"', $html);
        $this->assertStringContainsString('dark:', $html);
        // Scripts and styles come from this host only (no third-party requests)
        preg_match_all('#<(?:script|link)[^>]*(?:src|href)="([^"]+)"#', $html, $assets);
        $this->assertNotEmpty($assets[1]);
        foreach ($assets[1] as $url) {
            $this->assertStringStartsWith(url('/'), $url);
        }
    }
}
