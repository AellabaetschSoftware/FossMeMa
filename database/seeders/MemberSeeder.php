<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@fossmema.local')->first();
        $departments = Department::with('feeStructures')->get()->keyBy('short_name');

        /** @var array<int, array<string, mixed>> $members */
        $members = [
            [
                'salutation' => 'Herr',
                'first_name' => 'Max',
                'last_name' => 'Mustermann',
                'date_of_birth' => '1985-03-15',
                'gender' => 'm',
                'street' => 'Musterstraße',
                'house_number' => '1',
                'zip_code' => '12345',
                'city' => 'Musterstadt',
                'phone' => '030 12345678',
                'email' => 'max.mustermann@example.com',
                'entry_date' => '2020-01-01',
                'status' => 'active',
                'billing_cycle' => 'yearly',
                'payment_method' => 'sepa_debit',
                'iban' => 'DE89370400440532013000',
                'bic' => 'COBADEFFXXX',
                'bank_name' => 'Commerzbank',
                'departments' => ['FB' => 'Erwachsene', 'SW' => 'Erwachsene'],
            ],
            [
                'salutation' => 'Frau',
                'first_name' => 'Erika',
                'last_name' => 'Musterfrau',
                'date_of_birth' => '1990-07-22',
                'gender' => 'f',
                'street' => 'Beispielweg',
                'house_number' => '42',
                'zip_code' => '12345',
                'city' => 'Musterstadt',
                'mobile' => '0170 1234567',
                'email' => 'erika.musterfrau@example.com',
                'entry_date' => '2021-04-01',
                'status' => 'active',
                'billing_cycle' => 'quarterly',
                'payment_method' => 'sepa_debit',
                'iban' => 'DE27100777770209299700',
                'bic' => 'DEUTDEDBBER',
                'bank_name' => 'Deutsche Bank',
                'departments' => ['TE' => 'Erwachsene'],
            ],
            [
                'salutation' => 'Herr',
                'title' => 'Dr.',
                'first_name' => 'Thomas',
                'last_name' => 'Schmidt',
                'date_of_birth' => '1978-11-08',
                'gender' => 'm',
                'street' => 'Hauptstraße',
                'house_number' => '10a',
                'zip_code' => '54321',
                'city' => 'Beispielstadt',
                'phone' => '0221 9876543',
                'email' => 'thomas.schmidt@example.com',
                'entry_date' => '2019-06-15',
                'status' => 'active',
                'billing_cycle' => 'yearly',
                'payment_method' => 'bank_transfer',
                'departments' => ['FB' => 'Erwachsene', 'TU' => 'Erwachsene'],
            ],
            [
                'salutation' => 'Frau',
                'first_name' => 'Lisa',
                'last_name' => 'Müller',
                'date_of_birth' => '2008-05-12',
                'gender' => 'f',
                'street' => 'Jugendstraße',
                'house_number' => '5',
                'zip_code' => '12345',
                'city' => 'Musterstadt',
                'email' => 'lisa.mueller@example.com',
                'entry_date' => '2022-09-01',
                'status' => 'active',
                'billing_cycle' => 'yearly',
                'payment_method' => 'sepa_debit',
                'iban' => 'DE02100500000024290661',
                'bic' => 'BELADEBEXXX',
                'bank_name' => 'Berliner Sparkasse',
                'account_holder' => 'Klaus Müller',
                'departments' => ['TU' => 'Kinder', 'SW' => 'Jugend'],
            ],
            [
                'salutation' => 'Herr',
                'first_name' => 'Hans',
                'last_name' => 'Weber',
                'date_of_birth' => '1955-02-28',
                'gender' => 'm',
                'street' => 'Alte Gasse',
                'house_number' => '7',
                'zip_code' => '67890',
                'city' => 'Altstadt',
                'phone' => '0611 5554433',
                'entry_date' => '2015-01-01',
                'exit_date' => '2024-12-31',
                'exit_reason' => 'Umzug',
                'status' => 'exited',
                'billing_cycle' => 'yearly',
                'payment_method' => 'cash',
                'departments' => ['FB' => 'Erwachsene'],
            ],
        ];

        foreach ($members as $data) {
            $memberNumber = Member::generateMemberNumber();

            $member = Member::create([
                'member_number' => $memberNumber,
                'salutation' => $data['salutation'] ?? null,
                'title' => $data['title'] ?? null,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'street' => $data['street'] ?? null,
                'house_number' => $data['house_number'] ?? null,
                'zip_code' => $data['zip_code'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => 'DE',
                'phone' => $data['phone'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'email' => $data['email'] ?? null,
                'entry_date' => $data['entry_date'],
                'exit_date' => $data['exit_date'] ?? null,
                'exit_reason' => $data['exit_reason'] ?? null,
                'status' => $data['status'],
                'billing_cycle' => $data['billing_cycle'],
                'created_by' => $admin?->id,
                'updated_by' => $admin?->id,
            ]);

            // Payment details
            $paymentData = [
                'payment_method' => $data['payment_method'],
                'account_holder' => $data['account_holder'] ?? $data['first_name'].' '.$data['last_name'],
                'iban' => $data['iban'] ?? null,
                'bic' => $data['bic'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'is_active' => true,
            ];

            if ($data['payment_method'] === 'sepa_debit' && isset($data['iban'])) {
                $paymentData['mandate_reference'] = 'MANDATE-'.$memberNumber;
                $paymentData['mandate_date'] = $data['entry_date'];
                $paymentData['mandate_status'] = 'active';
            }

            $member->paymentDetails()->create($paymentData);

            // Assign departments
            if (! empty($data['departments'])) {
                foreach ($data['departments'] as $deptKey => $fsName) {
                    $dept = $departments[$deptKey] ?? null;
                    if (! $dept) {
                        continue;
                    }

                    $fs = $dept->feeStructures->where('name', $fsName)->first();
                    if (! $fs) {
                        continue;
                    }

                    $member->departments()->attach($dept->id, [
                        'fee_structure_id' => $fs->id,
                        'joined_at' => $data['entry_date'],
                    ]);
                }
            }
        }
    }
}
