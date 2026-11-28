<?php

namespace Tests\Feature;

use App\Installer\Requirements;
use Tests\Concerns\EnablesInstaller;
use Tests\TestCase;

class InstallerRequirementsTest extends TestCase
{
    use EnablesInstaller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableInstaller();
    }

    protected function tearDown(): void
    {
        $this->cleanUpInstaller();

        parent::tearDown();
    }

    private function passingRequirements(): void
    {
        $this->app->instance(Requirements::class, new class extends Requirements
        {
            public function check(): array
            {
                return [['label' => 'Alles da', 'ok' => true, 'hint' => '', 'blocking' => true]];
            }
        });
    }

    private function failingRequirements(): void
    {
        $this->app->instance(Requirements::class, new class extends Requirements
        {
            public function check(): array
            {
                return [['label' => 'Etwas fehlt', 'ok' => false, 'hint' => 'So beheben Sie es.', 'blocking' => true]];
            }
        });
    }

    public function test_the_wizard_starts_with_the_requirements(): void
    {
        $html = $this->get('/install')->assertOk()->assertSee('Prüfung')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('PHP-Erweiterung sodium', $html);
    }

    public function test_a_missing_blocking_requirement_stops_the_wizard(): void
    {
        $this->failingRequirements();

        $this->get('/install')->assertOk()->assertSee('Etwas fehlt')->assertSee('So beheben Sie es.')->assertDontSee('>Weiter<', false);
        $this->post('/install')->assertRedirect(route('install.index'));
    }

    public function test_passing_requirements_lead_to_the_database_step(): void
    {
        $this->passingRequirements();
        $this->post('/install')->assertRedirect(route('install.database'));
        $this->get('/install/database')->assertOk()->assertSee('Datenbank');
    }

    public function test_the_check_lists_every_required_extension(): void
    {
        $labels = collect((new Requirements)->check())->pluck('label')->implode('|');

        foreach (['pdo_mysql', 'sodium', 'zip', 'mbstring', 'openssl'] as $extension) {
            $this->assertStringContainsString($extension, $labels);
        }
    }

    public function test_only_blocking_checks_stop_the_wizard(): void
    {
        $this->app->instance(Requirements::class, new class extends Requirements
        {
            public function check(): array
            {
                return [['label' => 'Nur ein Hinweis', 'ok' => false, 'hint' => 'x', 'blocking' => false]];
            }
        });

        $this->assertTrue(app(Requirements::class)->passes());
        $this->post('/install')->assertRedirect(route('install.database'));
    }
}
