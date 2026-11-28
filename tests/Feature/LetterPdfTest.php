<?php

namespace Tests\Feature;

use App\Enums\CorrespondenceType;
use App\Models\User;
use App\Services\CorrespondenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class LetterPdfTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    public function test_dompdf_may_only_read_files_from_its_own_asset_folder(): void
    {
        $chroot = realpath((string) config('dompdf.options.chroot')) ?: (string) config('dompdf.options.chroot');

        $this->assertSame(storage_path('app/pdf-assets'), $chroot);
        $this->assertStringStartsNotWith(base_path('.env'), $chroot);
        $this->assertNotSame(realpath(base_path()), realpath($chroot));
        $this->assertSame(storage_path('app/pdf-assets'), app('dompdf.options')['chroot']);
    }

    public function test_a_letter_pdf_can_still_be_created(): void
    {
        Storage::fake('local');
        $member = $this->member(null, ['first_name' => 'Erika', 'last_name' => 'Müller & Söhne']);
        $service = app(CorrespondenceService::class);
        $log = $service->createCorrespondence(CorrespondenceType::Letter, null, 'Betreff', '<p>Hallo {{mitglied.vorname}} <b>fett</b></p>', [$member->id], User::factory()->create()->id);

        $results = $service->generateLetterPdf($log);

        $this->assertSame(1, $results['sent']);
        Storage::disk('local')->assertExists($results['path']);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($results['path']));
    }

    public function test_a_letter_with_a_local_file_reference_still_renders(): void
    {
        Storage::fake('local');
        // The sanitizer already removes such images; this only checks that dompdf (restricted to its asset folder) does not fail on it
        $member = $this->member();
        $service = app(CorrespondenceService::class);
        $log = $service->createCorrespondence(CorrespondenceType::Letter, null, 'Betreff', '<p>Text</p>', [$member->id], User::factory()->create()->id);
        $log->update(['body_snapshot' => '<p>Text</p><img src="file://'.base_path('public/favicon.ico').'">']);

        $results = $service->generateLetterPdf($log->fresh());

        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($results['path']));
    }
}
