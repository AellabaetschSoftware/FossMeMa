<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Fussball',
                'short_name' => 'FB',
                'description' => 'Fussballabteilung mit Jugend- und Seniorenmannschaften',
                'contact_email' => 'fussball@verein.local',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Tennis',
                'short_name' => 'TE',
                'description' => 'Tennisabteilung',
                'contact_email' => 'tennis@verein.local',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Schwimmen',
                'short_name' => 'SW',
                'description' => 'Schwimmabteilung',
                'contact_email' => 'schwimmen@verein.local',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Turnen',
                'short_name' => 'TU',
                'description' => 'Turnabteilung mit Kinder- und Erwachsenengruppen',
                'contact_email' => 'turnen@verein.local',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Leichtathletik',
                'short_name' => 'LA',
                'description' => 'Leichtathletikabteilung (inaktiv)',
                'contact_email' => null,
                'is_active' => false,
                'sort_order' => 5,
            ],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }
    }
}
