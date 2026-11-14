<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Member;
use App\Models\PaymentDetail;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\TestCase;

class MemberExportTest extends TestCase
{
    use RefreshDatabase;

    private const IBAN = 'DE89370400440532013000';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function member(string $number, string $first, string $last, string $status = 'active', array $extra = []): Member
    {
        return Member::forceCreate(array_merge([
            'member_number' => $number,
            'first_name' => $first,
            'last_name' => $last,
            'entry_date' => '2020-05-17',
            'status' => $status,
        ], $extra));
    }

    /**
     * @return array<int, array<int, string>> CSV rows without BOM
     */
    private function csvRows(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        return array_map(fn ($line) => str_getcsv($line, ';'), array_values(array_filter(explode("\n", trim($content)))));
    }

    public function test_user_without_export_permission_is_forbidden(): void
    {
        $this->actingAs($this->user('department_head'))
            ->get(route('members.export'))
            ->assertForbidden();
    }

    public function test_csv_export_contains_members_and_no_bank_details(): void
    {
        $dept = Department::forceCreate(['name' => 'Fußball']);
        $erika = $this->member('M-00001', 'Erika', 'Muster', 'active', ['date_of_birth' => '1980-02-03', 'billing_cycle' => 'quarterly']);
        $fee = FeeStructure::forceCreate(['department_id' => $dept->id, 'name' => 'Erwachsene', 'valid_from' => '2020-01-01']);
        $erika->departments()->attach($dept->id, ['fee_structure_id' => $fee->id, 'joined_at' => '2020-05-17']);
        PaymentDetail::forceCreate([
            'member_id' => $erika->id,
            'payment_method' => 'sepa_debit',
            'iban' => self::IBAN,
            'is_active' => true,
        ]);
        $this->member('M-00002', 'Max', 'Alpha');

        $response = $this->actingAs($this->user('board'))->get(route('members.export', ['format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.csv', $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $this->assertStringNotContainsString(self::IBAN, $content);
        $this->assertStringNotContainsString('DE89', $content);

        $rows = $this->csvRows($content);
        $this->assertSame('Mitgliedsnummer', $rows[0][0]);
        $this->assertCount(3, $rows);
        // Ordered by last name
        $this->assertSame('M-00002', $rows[1][0]);

        $erikaRow = array_combine($rows[0], $rows[2]);
        $this->assertSame('Erika', $erikaRow['Vorname']);
        $this->assertSame('03.02.1980', $erikaRow['Geburtsdatum']);
        $this->assertSame('17.05.2020', $erikaRow['Eintrittsdatum']);
        $this->assertSame('Aktiv', $erikaRow['Status']);
        $this->assertSame('Quartalsweise', $erikaRow['Abrechnungszyklus']);
        $this->assertSame('SEPA-Lastschrift', $erikaRow['Zahlungsart']);
        $this->assertSame('Fußball', $erikaRow['Abteilungen']);
    }

    public function test_xlsx_export_is_a_readable_workbook(): void
    {
        $this->member('M-00001', 'Erika', 'Muster');

        $response = $this->actingAs($this->user('board'))->get(route('members.export'));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));

        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        $reader = new XlsxReader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        $this->assertCount(2, $rows);
        $this->assertSame('Mitgliedsnummer', $rows[0][0]);
        $this->assertSame('M-00001', $rows[1][0]);
        $this->assertSame('Erika', $rows[1][3]);
    }

    public function test_export_respects_the_member_list_filters(): void
    {
        $this->member('M-00001', 'Erika', 'Muster', 'active');
        $this->member('M-00002', 'Hans', 'Gone', 'exited');

        $response = $this->actingAs($this->user('board'))
            ->get(route('members.export', ['format' => 'csv', 'status' => 'exited']));

        $rows = $this->csvRows($response->streamedContent());

        $this->assertCount(2, $rows);
        $this->assertSame('M-00002', $rows[1][0]);
    }

    public function test_formula_injection_is_neutralized(): void
    {
        $this->member('M-00001', '=HYPERLINK("http://evil.example")', '+cmd', 'active', ['email' => '@sum']);

        $content = $this->actingAs($this->user('board'))
            ->get(route('members.export', ['format' => 'csv']))
            ->streamedContent();

        $row = $this->csvRows($content)[1];

        $this->assertSame('\'=HYPERLINK("http://evil.example")', $row[3]);
        $this->assertSame("'+cmd", $row[4]);
        $this->assertSame("'@sum", $row[13]);
    }

    public function test_export_is_written_to_the_audit_log(): void
    {
        $this->member('M-00001', 'Erika', 'Muster', 'active');
        $this->member('M-00002', 'Hans', 'Gone', 'exited');
        $user = $this->user('board');
        AuditLog::query()->delete();

        $this->actingAs($user)
            ->get(route('members.export', ['format' => 'csv', 'status' => 'active']))
            ->streamedContent();

        $log = AuditLog::where('action', 'exported')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(Member::class, $log->auditable_type);
        $this->assertNull($log->auditable_id);
        $this->assertSame('csv', $log->new_values['format']);
        $this->assertSame(1, $log->new_values['rows']);
        $this->assertSame(['status' => 'active'], $log->new_values['filters']);
    }

    public function test_invalid_format_is_rejected(): void
    {
        $this->actingAs($this->user('board'))
            ->get(route('members.export', ['format' => 'pdf']))
            ->assertSessionHasErrors('format');
    }

    public function test_export_buttons_depend_on_the_export_permission(): void
    {
        $this->actingAs($this->user('board'))
            ->get(route('members.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Excel-Export')
            ->assertSee('CSV-Export')
            ->assertSee('status=active', false);

        $this->actingAs($this->user('department_head'))
            ->get(route('members.index'))
            ->assertOk()
            ->assertDontSee('Excel-Export');
    }

    public function test_audit_log_page_shows_export_details(): void
    {
        $admin = $this->user('admin');
        AuditLog::recordExport(Member::class, ['format' => 'xlsx', 'rows' => 42, 'filters' => ['status' => 'active']]);

        $this->actingAs($admin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Zeilen:')
            ->assertSee('42')
            ->assertSee('Filter:')
            ->assertSee('status: active');
    }
}
