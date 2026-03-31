<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Cache zuruecksetzen
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Berechtigungen definieren
        $permissions = [
            // Mitglieder
            ['name' => 'members.view', 'display_name' => 'Mitglieder ansehen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.create', 'display_name' => 'Mitglieder anlegen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.edit', 'display_name' => 'Mitglieder bearbeiten', 'group_name' => 'Mitglieder'],
            ['name' => 'members.delete', 'display_name' => 'Mitglieder loeschen', 'group_name' => 'Mitglieder'],
            ['name' => 'members.export', 'display_name' => 'Mitglieder exportieren', 'group_name' => 'Mitglieder'],

            // Abteilungen
            ['name' => 'departments.view', 'display_name' => 'Abteilungen ansehen', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.create', 'display_name' => 'Abteilungen anlegen', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.edit', 'display_name' => 'Abteilungen bearbeiten', 'group_name' => 'Abteilungen'],
            ['name' => 'departments.delete', 'display_name' => 'Abteilungen loeschen', 'group_name' => 'Abteilungen'],

            // Einmalige Gebuehren
            ['name' => 'one_time_fees.view', 'display_name' => 'Einmalige Gebuehren ansehen', 'group_name' => 'Gebuehren'],
            ['name' => 'one_time_fees.create', 'display_name' => 'Einmalige Gebuehren anlegen', 'group_name' => 'Gebuehren'],
            ['name' => 'one_time_fees.edit', 'display_name' => 'Einmalige Gebuehren bearbeiten', 'group_name' => 'Gebuehren'],
            ['name' => 'one_time_fees.delete', 'display_name' => 'Einmalige Gebuehren loeschen', 'group_name' => 'Gebuehren'],

            // Abrechnung
            ['name' => 'billing.view', 'display_name' => 'Abrechnung ansehen', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.run', 'display_name' => 'Abrechnungslauf starten', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.confirm', 'display_name' => 'Abrechnungslauf bestaetigen', 'group_name' => 'Abrechnung'],
            ['name' => 'billing.export', 'display_name' => 'SEPA-Export erstellen', 'group_name' => 'Abrechnung'],

            // Korrespondenz
            ['name' => 'correspondence.view', 'display_name' => 'Korrespondenz ansehen', 'group_name' => 'Korrespondenz'],
            ['name' => 'correspondence.create', 'display_name' => 'Korrespondenz erstellen', 'group_name' => 'Korrespondenz'],
            ['name' => 'correspondence.send', 'display_name' => 'Korrespondenz versenden', 'group_name' => 'Korrespondenz'],

            // Vorlagen
            ['name' => 'templates.view', 'display_name' => 'Vorlagen ansehen', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.create', 'display_name' => 'Vorlagen anlegen', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.edit', 'display_name' => 'Vorlagen bearbeiten', 'group_name' => 'Vorlagen'],
            ['name' => 'templates.delete', 'display_name' => 'Vorlagen loeschen', 'group_name' => 'Vorlagen'],

            // Benutzerverwaltung
            ['name' => 'users.view', 'display_name' => 'Benutzer ansehen', 'group_name' => 'Benutzer'],
            ['name' => 'users.create', 'display_name' => 'Benutzer anlegen', 'group_name' => 'Benutzer'],
            ['name' => 'users.edit', 'display_name' => 'Benutzer bearbeiten', 'group_name' => 'Benutzer'],
            ['name' => 'users.delete', 'display_name' => 'Benutzer loeschen', 'group_name' => 'Benutzer'],

            // Einstellungen
            ['name' => 'settings.view', 'display_name' => 'Einstellungen ansehen', 'group_name' => 'Einstellungen'],
            ['name' => 'settings.edit', 'display_name' => 'Einstellungen bearbeiten', 'group_name' => 'Einstellungen'],
            ['name' => 'club.edit', 'display_name' => 'Vereinsdaten bearbeiten', 'group_name' => 'Einstellungen'],

            // Audit
            ['name' => 'audit.view', 'display_name' => 'Audit-Log ansehen', 'group_name' => 'System'],
        ];

        foreach ($permissions as $permData) {
            Permission::create([
                'name' => $permData['name'],
                'guard_name' => 'web',
            ]);
        }

        // Rollen erstellen und Berechtigungen zuweisen
        $admin = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(Permission::all());

        $vorstand = Role::create(['name' => 'vorstand', 'guard_name' => 'web']);
        $vorstand->givePermissionTo([
            'members.view', 'members.create', 'members.edit', 'members.export',
            'departments.view',
            'one_time_fees.view', 'one_time_fees.create', 'one_time_fees.edit',
            'billing.view', 'billing.run', 'billing.confirm', 'billing.export',
            'correspondence.view', 'correspondence.create', 'correspondence.send',
            'templates.view',
            'club.edit',
            'audit.view',
        ]);

        $abteilungsleiter = Role::create(['name' => 'abteilungsleiter', 'guard_name' => 'web']);
        $abteilungsleiter->givePermissionTo([
            'members.view', 'members.create', 'members.edit',
            'departments.view',
            'correspondence.view', 'correspondence.create',
            'templates.view',
        ]);

        Role::create(['name' => 'readonly', 'guard_name' => 'web']);
        // readonly hat standardmaessig keine Berechtigungen - nur members.view wird ggf. einzeln zugewiesen
    }
}
