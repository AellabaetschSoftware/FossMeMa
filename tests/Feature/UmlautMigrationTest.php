<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Template;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UmlautMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        (require database_path('migrations/2026_11_14_000006_fix_umlauts_in_seeded_text.php'))->up();
    }

    public function test_seeded_labels_and_descriptions_get_umlauts(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SettingsSeeder::class);
        Permission::where('name', 'one_time_fees.delete')->update(['display_name' => 'Einmalige Gebuehren loeschen', 'group_name' => 'Gebuehren']);
        Setting::where('key', 'smtp_encryption')->update(['description' => 'Verschluesselung']);

        $this->runMigration();

        $permission = Permission::findByName('one_time_fees.delete');
        $this->assertSame('Einmalige Gebühren löschen', $permission->display_name);
        $this->assertSame('Gebühren', $permission->group_name);
        $this->assertSame('Verschlüsselung', Setting::where('key', 'smtp_encryption')->value('description'));
    }

    public function test_seeded_templates_are_fixed_but_placeholders_and_custom_templates_are_not(): void
    {
        $seeded = Template::forceCreate([
            'name' => 'Austrittsbestaetigung',
            'type' => 'email',
            'subject' => 'Ihre Kuendigung',
            'body' => '<p>Wir wuenschen Ihnen alles Gute.</p><p>Mit freundlichen Grueszen<br>{{verein.kassenwart}} {{verein.strasse}}</p>',
        ]);
        $custom = Template::forceCreate([
            'name' => 'Eigene Vorlage',
            'type' => 'email',
            'body' => '<p>Rechnung fuer Sie</p>',
        ]);

        $this->runMigration();

        $seeded->refresh();
        $this->assertSame('Austrittsbestätigung', $seeded->name);
        $this->assertStringContainsString('wünschen', $seeded->body);
        $this->assertStringContainsString('Grüßen', $seeded->body);
        // Words that are not in the list stay as they are; placeholders are never touched
        $this->assertStringContainsString('{{verein.kassenwart}} {{verein.strasse}}', $seeded->body);
        $this->assertSame('Ihre Kuendigung', $seeded->subject);

        $this->assertSame('<p>Rechnung fuer Sie</p>', $custom->fresh()->body);
    }

    public function test_the_migration_can_run_twice(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->runMigration();
        $this->runMigration();

        $this->assertSame('Mitglieder ansehen', Permission::findByName('members.view')->display_name);
        $this->assertSame(0, DB::table('permissions')->whereNull('display_name')->count());
    }
}
