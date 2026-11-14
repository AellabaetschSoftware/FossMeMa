<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\FeeStructure;
use Illuminate\Database\Seeder;

class FeeStructureSeeder extends Seeder
{
    public function run(): void
    {
        $departments = Department::all()->keyBy('short_name');

        $structures = [
            // Football
            ['dept' => 'FB', 'name' => 'Erwachsene', 'description' => 'Ab 18 Jahre', 'monthly' => 15.00, 'quarterly' => 42.00, 'halfyearly' => 80.00, 'yearly' => 150.00],
            ['dept' => 'FB', 'name' => 'Jugend', 'description' => 'Bis 17 Jahre', 'monthly' => 8.00, 'quarterly' => 22.00, 'halfyearly' => 40.00, 'yearly' => 72.00],
            ['dept' => 'FB', 'name' => 'Familie', 'description' => 'Familientarif', 'monthly' => 25.00, 'quarterly' => 70.00, 'halfyearly' => 130.00, 'yearly' => 240.00],

            // Tennis
            ['dept' => 'TE', 'name' => 'Erwachsene', 'description' => 'Ab 18 Jahre', 'monthly' => 20.00, 'quarterly' => 55.00, 'halfyearly' => 105.00, 'yearly' => 200.00],
            ['dept' => 'TE', 'name' => 'Jugend', 'description' => 'Bis 17 Jahre', 'monthly' => 10.00, 'quarterly' => 28.00, 'halfyearly' => 52.00, 'yearly' => 96.00],

            // Swimming
            ['dept' => 'SW', 'name' => 'Erwachsene', 'description' => 'Ab 18 Jahre', 'monthly' => 12.00, 'quarterly' => 33.00, 'halfyearly' => 62.00, 'yearly' => 120.00],
            ['dept' => 'SW', 'name' => 'Jugend', 'description' => 'Bis 17 Jahre', 'monthly' => 6.00, 'quarterly' => 16.00, 'halfyearly' => 30.00, 'yearly' => 55.00],

            // Gymnastics
            ['dept' => 'TU', 'name' => 'Erwachsene', 'description' => 'Ab 18 Jahre', 'monthly' => 10.00, 'quarterly' => 27.00, 'halfyearly' => 50.00, 'yearly' => 96.00],
            ['dept' => 'TU', 'name' => 'Kinder', 'description' => 'Bis 14 Jahre', 'monthly' => 5.00, 'quarterly' => 13.00, 'halfyearly' => 24.00, 'yearly' => 45.00],
        ];

        foreach ($structures as $index => $s) {
            $dept = $departments[$s['dept']] ?? null;
            if (! $dept) {
                continue;
            }

            FeeStructure::create([
                'department_id' => $dept->id,
                'name' => $s['name'],
                'description' => $s['description'],
                'amount_monthly' => $s['monthly'],
                'amount_quarterly' => $s['quarterly'],
                'amount_halfyearly' => $s['halfyearly'],
                'amount_yearly' => $s['yearly'],
                'valid_from' => '2025-01-01',
                'valid_to' => null,
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }
}
