<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Human-readable role labels (UI text, German), keyed by role name.
     *
     * @var array<string, string>
     */
    public const ROLE_DISPLAY_NAMES = [
        'admin' => 'Administrator',
        'board' => 'Vorstand',
        'department_head' => 'Abteilungsleiter',
        'readonly' => 'Nur Lesen',
    ];

    /**
     * Permission definitions with UI labels and groups.
     *
     * @return array<int, array{name: string, display_name: string, group_name: string}>
     */
    public static function permissionDefinitions(): array
    {
        return [
            // Members
            ['name' => 'members.view', 'display_name' => 'Mitglieder ansehen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.create', 'display_name' => 'Mitglieder anlegen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.edit', 'display_name' => 'Mitglieder bearbeiten', 'group_name' => 'Mitglieder'],
            ['name' => 'members.delete', 'display_name' => 'Mitglieder löschen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.export', 'display_name' => 'Mitglieder exportieren', 'group_name' => 'Mitglieder'],

            // Departments
            ['name' => 'departments.view', 'display_name' => 'Abteilungen ansehen', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.create', 'display_name' => 'Abteilungen anlegen', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.edit', 'display_name' => 'Abteilungen bearbeiten', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.delete', 'display_name' => 'Abteilungen löschen', 'group_name' => 'Abteilungen'],

            // One-time fees
            ['name' => 'one_time_fees.view', 'display_name' => 'Einmalige Gebühren ansehen', 'group_name' => 'Gebühren'],
            ['name' => 'one_time_fees.create', 'display_name' => 'Einmalige Gebühren anlegen', 'group_name' => 'Gebühren'],
            ['name' => 'one_time_fees.edit', 'display_name' => 'Einmalige Gebühren bearbeiten', 'group_name' => 'Gebühren'],
            ['name' => 'one_time_fees.delete', 'display_name' => 'Einmalige Gebühren löschen', 'group_name' => 'Gebühren'],

            // Billing
            ['name' => 'billing.view', 'display_name' => 'Abrechnung ansehen', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.run', 'display_name' => 'Abrechnungslauf starten', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.confirm', 'display_name' => 'Abrechnungslauf bestätigen', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.export', 'display_name' => 'SEPA-Export erstellen', 'group_name' => 'Abrechnung'],

            // Correspondence
            ['name' => 'correspondence.view', 'display_name' => 'Korrespondenz ansehen', 'group_name' => 'Korrespondenz'],
            ['name' => 'correspondence.create', 'display_name' => 'Korrespondenz erstellen', 'group_name' => 'Korrespondenz'],
            ['name' => 'correspondence.send', 'display_name' => 'Korrespondenz versenden', 'group_name' => 'Korrespondenz'],

            // Templates
            ['name' => 'templates.view', 'display_name' => 'Vorlagen ansehen', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.create', 'display_name' => 'Vorlagen anlegen', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.edit', 'display_name' => 'Vorlagen bearbeiten', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.delete', 'display_name' => 'Vorlagen löschen', 'group_name' => 'Vorlagen'],

            // User management
            ['name' => 'users.view', 'display_name' => 'Benutzer ansehen', 'group_name' => 'Benutzer'],
            ['name' => 'users.create', 'display_name' => 'Benutzer anlegen', 'group_name' => 'Benutzer'],
            ['name' => 'users.edit', 'display_name' => 'Benutzer bearbeiten', 'group_name' => 'Benutzer'],
            ['name' => 'users.delete', 'display_name' => 'Benutzer löschen', 'group_name' => 'Benutzer'],

            // Settings
            ['name' => 'settings.view', 'display_name' => 'Einstellungen ansehen', 'group_name' => 'Einstellungen'],
            ['name' => 'settings.edit', 'display_name' => 'Einstellungen bearbeiten', 'group_name' => 'Einstellungen'],
            ['name' => 'club.edit', 'display_name' => 'Vereinsdaten bearbeiten', 'group_name' => 'Einstellungen'],

            // Audit
            ['name' => 'audit.view', 'display_name' => 'Audit-Log ansehen', 'group_name' => 'System'],
            ['name' => 'system.update', 'display_name' => 'Anwendung aktualisieren', 'group_name' => 'System'],
        ];
    }

    public function run(): void
    {
        // Reset cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        foreach (self::permissionDefinitions() as $permData) {
            Permission::create([
                'name' => $permData['name'],
                'display_name' => $permData['display_name'],
                'group_name' => $permData['group_name'],
                'guard_name' => 'web',
            ]);
        }

        // Create roles and assign permissions
        $admin = Role::create(['name' => 'admin', 'display_name' => self::ROLE_DISPLAY_NAMES['admin'], 'guard_name' => 'web']);
        $admin->givePermissionTo(Permission::all());

        $board = Role::create(['name' => 'board', 'display_name' => self::ROLE_DISPLAY_NAMES['board'], 'guard_name' => 'web']);
        $board->givePermissionTo([
            'members.view', 'members.create', 'members.edit', 'members.export',
            'departments.view',
            'one_time_fees.view', 'one_time_fees.create', 'one_time_fees.edit',
            'billing.view', 'billing.run', 'billing.confirm', 'billing.export',
            'correspondence.view', 'correspondence.create', 'correspondence.send',
            'templates.view',
            'club.edit',
            'audit.view',
        ]);

        $departmentHead = Role::create(['name' => 'department_head', 'display_name' => self::ROLE_DISPLAY_NAMES['department_head'], 'guard_name' => 'web']);
        $departmentHead->givePermissionTo([
            'members.view', 'members.create', 'members.edit',
            'departments.view',
            'correspondence.view', 'correspondence.create',
            'templates.view',
        ]);

        Role::create(['name' => 'readonly', 'display_name' => self::ROLE_DISPLAY_NAMES['readonly'], 'guard_name' => 'web']);
        // readonly has no permissions by default - members.view is only assigned individually if needed
    }
}
