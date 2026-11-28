<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Main navigation: groups of links, filtered by the permissions of the user.
 *
 * A group with a single visible link is shown as a plain link instead of a dropdown;
 * a group without any visible link is left out.
 */
class Navigation
{
    /**
     * Group label => links. A link needs `can` (permission) unless it is open to every user.
     *
     * @return array<int, array{label: string, items: array<int, array{label: string, route: string, active: string, can: ?string}>}>
     */
    private static function definition(): array
    {
        return [
            ['label' => 'Übersicht', 'items' => [
                ['label' => 'Übersicht', 'route' => 'dashboard', 'active' => 'dashboard', 'can' => null],
            ]],
            ['label' => 'Mitglieder', 'items' => [
                ['label' => 'Mitglieder', 'route' => 'members.index', 'active' => 'members.*', 'can' => 'members.view'],
                ['label' => 'Abteilungen', 'route' => 'departments.index', 'active' => 'departments.*', 'can' => 'departments.view'],
                ['label' => 'Einmalige Gebühren', 'route' => 'one-time-fees.index', 'active' => 'one-time-fees.*', 'can' => 'one_time_fees.view'],
            ]],
            ['label' => 'Abrechnung', 'items' => [
                ['label' => 'Abrechnungsläufe', 'route' => 'billing-runs.index', 'active' => 'billing-runs.*', 'can' => 'billing.view'],
                ['label' => 'SEPA-Exporte', 'route' => 'sepa-exports.index', 'active' => 'sepa-exports.*', 'can' => 'billing.view'],
            ]],
            ['label' => 'Kommunikation', 'items' => [
                ['label' => 'Korrespondenz', 'route' => 'correspondence.index', 'active' => 'correspondence.*', 'can' => 'correspondence.view'],
                ['label' => 'Vorlagen', 'route' => 'templates.index', 'active' => 'templates.*', 'can' => 'templates.view'],
            ]],
            ['label' => 'Verwaltung', 'items' => [
                ['label' => 'Vereinsdaten', 'route' => 'club.edit', 'active' => 'club.*', 'can' => 'club.edit'],
                ['label' => 'Einstellungen', 'route' => 'settings.edit', 'active' => 'settings.*', 'can' => 'settings.view'],
                ['label' => 'Benutzer', 'route' => 'users.index', 'active' => 'users.*', 'can' => 'users.view'],
                ['label' => 'Rollen', 'route' => 'roles.index', 'active' => 'roles.*', 'can' => 'users.view'],
                ['label' => 'Protokoll', 'route' => 'audit-logs.index', 'active' => 'audit-logs.*', 'can' => 'audit.view'],
                ['label' => 'System-Update', 'route' => 'system-update.index', 'active' => 'system-update.*', 'can' => 'system.update'],
            ]],
        ];
    }

    /**
     * @return array<int, array{label: string, active: bool, href: ?string, items: array<int, array{label: string, href: string, active: bool}>}>
     */
    public static function for(User $user, ?string $currentRoute = null): array
    {
        $currentRoute ??= (string) request()->route()?->getName();

        $groups = [];

        foreach (self::definition() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if ($item['can'] !== null && ! $user->can($item['can'])) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'href' => route($item['route']),
                    'active' => Str::is($item['active'], $currentRoute),
                ];
            }

            if ($items === []) {
                continue;
            }

            $groups[] = [
                // A single link takes over its own label, e.g. "Übersicht"
                'label' => count($items) === 1 ? $items[0]['label'] : $group['label'],
                'active' => in_array(true, array_column($items, 'active'), true),
                'href' => count($items) === 1 ? $items[0]['href'] : null,
                'items' => $items,
            ];
        }

        return $groups;
    }
}
