<?php

namespace Tests\Feature;

use App\Enums\CorrespondenceStatus;
use App\Enums\CorrespondenceType;
use App\Enums\RecipientStatus;
use App\Enums\TemplateCategory;
use App\Enums\TemplateType;
use App\Models\CorrespondenceLog;
use App\Models\Member;
use App\Models\Template;
use App\Models\User;
use App\Services\CorrespondenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Type, status and category of correspondence and templates are enums. A view that still compared them with
 * strings would show nothing instead of failing, so these tests look at what the pages show and do.
 */
class CorrespondenceViewsTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seedBaseData();
        $this->completeClub();
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    /** @param  array<int, Member>  $members */
    private function log(CorrespondenceType $type, array $members, string $status = 'draft'): CorrespondenceLog
    {
        $log = app(CorrespondenceService::class)->createCorrespondence($type, null, 'Betreff', '<p>Hallo {{mitglied.nachname}}</p>', array_map(fn ($m) => $m->id, $members), $this->admin()->id);
        $log->update(['status' => $status]);

        return $log->fresh();
    }

    private function template(array $overrides = []): Template
    {
        return Template::forceCreate(array_merge([
            'name' => 'Vorlage', 'type' => 'email', 'category' => 'welcome', 'subject' => 'Hallo',
            'body' => '<p>Hi</p>', 'is_default' => false, 'is_active' => true,
        ], $overrides));
    }

    // ---- correspondence list and detail -------------------------------------------------------------

    public function test_the_list_shows_type_status_badge_and_keeps_the_filters(): void
    {
        $member = $this->member(null, ['email' => 'a@example.org']);
        $this->log(CorrespondenceType::Email, [$member], 'sent');
        $this->log(CorrespondenceType::Letter, [$member], 'failed');

        $html = $this->actingAs($this->admin())->get(route('correspondence.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Versendet', $html);
        $this->assertStringContainsString('Fehlgeschlagen', $html);
        $this->assertStringContainsString('E-Mail', $html);
        $this->assertStringContainsString('Brief', $html);
        $this->assertStringContainsString('bg-green-100', $html, 'a sent entry has a green badge');
        $this->assertStringContainsString('bg-red-100', $html, 'a failed entry has a red badge');

        $filtered = $this->actingAs($this->admin())->get(route('correspondence.index', ['type' => 'letter', 'status' => 'failed']))->getContent();
        $this->assertMatchesRegularExpression('/<option value="letter"\s+selected/', $filtered);
        $this->assertMatchesRegularExpression('/<option value="failed"\s+selected/', $filtered);
        foreach (CorrespondenceStatus::cases() as $status) {
            $this->assertStringContainsString('value="'.$status->value.'"', $filtered);
        }
    }

    public function test_the_detail_page_offers_sending_only_for_drafts_and_shows_recipient_status(): void
    {
        $member = $this->member(null, ['email' => 'a@example.org', 'last_name' => 'Empfaenger']);
        $draft = $this->log(CorrespondenceType::Email, [$member]);

        $response = $this->actingAs($this->admin())->get(route('correspondence.show', $draft))->assertOk();
        $response->assertSee(route('correspondence.send', $draft), false)
            ->assertSee('E-Mails versenden')
            ->assertSee('Entwurf')
            ->assertSee('Ausstehend');

        $letter = $this->log(CorrespondenceType::Letter, [$member]);
        $this->actingAs($this->admin())->get(route('correspondence.show', $letter))->assertSee('PDF erstellen');

        $draft->recipients()->update(['status' => 'bounced']);
        $draft->update(['status' => 'sent']);
        $response = $this->actingAs($this->admin())->get(route('correspondence.show', $draft))->assertOk();
        $response->assertDontSee(route('correspondence.send', $draft), false)
            ->assertSee('Versendet')
            ->assertSee('Zurückgewiesen');
        $this->assertStringContainsString('bg-orange-100', $response->getContent(), 'a bounced recipient has an orange badge');
    }

    // ---- sending ----------------------------------------------------------------------------------

    public function test_sending_mails_sets_the_status_from_the_results(): void
    {
        Mail::fake();
        $withMail = $this->member(null, ['email' => 'a@example.org']);
        $withoutMail = $this->member(null, ['email' => null]);

        $all = $this->log(CorrespondenceType::Email, [$withMail]);
        $this->actingAs($this->admin())->post(route('correspondence.send', $all))->assertRedirect();
        $this->assertSame(CorrespondenceStatus::Sent, $all->fresh()->status);
        $this->assertSame(RecipientStatus::Sent, $all->recipients()->first()->status);

        $some = $this->log(CorrespondenceType::Email, [$withMail, $withoutMail]);
        $this->actingAs($this->admin())->post(route('correspondence.send', $some))->assertRedirect();
        $this->assertSame(CorrespondenceStatus::PartiallySent, $some->fresh()->status);

        $none = $this->log(CorrespondenceType::Email, [$withoutMail]);
        $this->actingAs($this->admin())->post(route('correspondence.send', $none))->assertRedirect();
        $this->assertSame(CorrespondenceStatus::Failed, $none->fresh()->status);

        // A processed entry cannot be sent again
        $this->actingAs($this->admin())->post(route('correspondence.send', $all))->assertSessionHas('error');
    }

    public function test_a_letter_is_created_as_pdf_and_marked_as_sent(): void
    {
        $member = $this->member(null, ['last_name' => 'Briefempfaenger']);
        $letter = $this->log(CorrespondenceType::Letter, [$member]);

        $this->actingAs($this->admin())->post(route('correspondence.send', $letter))->assertRedirect();

        $letter->refresh();
        $this->assertSame(CorrespondenceStatus::Sent, $letter->status);
        $this->assertNotNull($letter->pdf_file_path);
        Storage::disk('local')->assertExists($letter->pdf_file_path);
        $this->actingAs($this->admin())->get(route('correspondence.show', $letter))->assertSee(route('correspondence.download-pdf', $letter), false);
    }

    public function test_the_status_after_a_run_follows_the_counts(): void
    {
        $this->assertSame(CorrespondenceStatus::Sent, CorrespondenceStatus::forResults(3, 0));
        $this->assertSame(CorrespondenceStatus::Failed, CorrespondenceStatus::forResults(0, 2));
        $this->assertSame(CorrespondenceStatus::PartiallySent, CorrespondenceStatus::forResults(2, 1));
    }

    // ---- creating a correspondence ------------------------------------------------------------------

    public function test_the_new_correspondence_form_offers_both_types_and_the_template_types(): void
    {
        $template = $this->template(['type' => 'letter']);

        $html = $this->actingAs($this->admin())->get(route('correspondence.create'))->assertOk()->getContent();

        $this->assertStringContainsString('value="email"', $html);
        $this->assertStringContainsString('value="letter"', $html);
        $this->assertStringContainsString('value="'.$template->uuid.'" data-type="letter"', $html);

        $this->actingAs($this->admin())->get(route('correspondence.load-template', $template))
            ->assertOk()->assertJson(['type' => 'letter', 'subject' => 'Hallo']);
    }

    public function test_a_correspondence_needs_a_known_type(): void
    {
        $member = $this->member(null, ['email' => 'a@example.org']);

        $this->actingAs($this->admin())->post(route('correspondence.store'), [
            'type' => 'fax', 'subject' => 'S', 'body' => '<p>x</p>', 'member_ids' => [$member->id],
        ])->assertSessionHasErrors('type');

        $this->actingAs($this->admin())->post(route('correspondence.store'), [
            'type' => 'email', 'subject' => 'S', 'body' => '<p>x</p>', 'member_ids' => [$member->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame(CorrespondenceType::Email, CorrespondenceLog::latest('id')->first()->type);
    }

    // ---- templates ---------------------------------------------------------------------------------

    public function test_the_template_list_shows_type_and_category_and_keeps_the_filters(): void
    {
        $this->template(['name' => 'Mandat', 'type' => 'sepa_mandate', 'category' => 'billing']);
        $this->template(['name' => 'Gruss', 'type' => 'email', 'category' => 'welcome']);

        $all = $this->actingAs($this->admin())->get(route('templates.index'))->assertOk()->getContent();
        $this->assertStringContainsString('SEPA-Mandat', $all);
        $this->assertStringContainsString('Abrechnung', $all);
        $this->assertStringContainsString('Willkommen', $all);

        $html = $this->actingAs($this->admin())->get(route('templates.index', ['type' => 'sepa_mandate', 'category' => 'billing']))->getContent();
        $this->assertMatchesRegularExpression('/<option value="sepa_mandate"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="billing"\s+selected/', $html);
        $this->assertStringContainsString('Mandat', $html);
        $this->assertStringNotContainsString('Gruss', $html);
    }

    public function test_the_template_forms_offer_all_choices_and_preselect_the_saved_values(): void
    {
        $create = $this->actingAs($this->admin())->get(route('templates.create'))->assertOk()->getContent();
        foreach (TemplateType::cases() as $type) {
            $this->assertStringContainsString($type->label(), $create);
        }
        foreach (TemplateCategory::cases() as $category) {
            $this->assertStringContainsString($category->label(), $create);
        }

        $template = $this->template(['type' => 'sepa_mandate', 'category' => 'reminder']);
        $edit = $this->actingAs($this->admin())->get(route('templates.edit', $template))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="sepa_mandate"\s+selected/', $edit);
        $this->assertMatchesRegularExpression('/<option value="reminder"\s+selected/', $edit);

        $noCategory = $this->template(['name' => 'Ohne', 'category' => null]);
        $edit = $this->actingAs($this->admin())->get(route('templates.edit', $noCategory))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/<option value="(welcome|exit|reminder|billing|general)"\s+selected/', $edit);
        $this->actingAs($this->admin())->get(route('templates.show', $noCategory))->assertOk()->assertSee('E-Mail');
    }

    public function test_templates_only_accept_known_types_and_categories(): void
    {
        $payload = ['name' => 'Neu', 'type' => 'email', 'category' => 'general', 'subject' => 'S', 'body' => '<p>x</p>'];

        $this->actingAs($this->admin())->post(route('templates.store'), array_merge($payload, ['type' => 'sms']))->assertSessionHasErrors('type');
        $this->actingAs($this->admin())->post(route('templates.store'), array_merge($payload, ['category' => 'erfunden']))->assertSessionHasErrors('category');
        $this->actingAs($this->admin())->post(route('templates.store'), array_merge($payload, ['category' => '']))->assertSessionHasNoErrors();

        $template = Template::where('name', 'Neu')->firstOrFail();
        $this->assertSame(TemplateType::Email, $template->type);
        $this->assertNull($template->category);
    }

    public function test_the_shared_template_form_works_for_creating_and_editing(): void
    {
        $create = $this->actingAs($this->admin())->get(route('templates.create'))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('templates.store').'"', $create);
        $this->assertStringNotContainsString('name="_method"', $create);
        $this->assertStringContainsString('-- Bitte wählen --', $create);
        $this->assertMatchesRegularExpression('/name="is_active"[^>]*checked/', $create, 'new templates are active by default');

        $template = $this->template(['name' => 'Vorhanden', 'subject' => 'Mein Betreff', 'is_active' => false, 'is_default' => true]);
        $edit = $this->actingAs($this->admin())->get(route('templates.edit', $template))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('templates.update', $template).'"', $edit);
        $this->assertStringContainsString('name="_method" value="PUT"', $edit);
        $this->assertStringContainsString('value="Vorhanden"', $edit);
        $this->assertStringContainsString('value="Mein Betreff"', $edit);
        $this->assertStringNotContainsString('-- Bitte wählen --', $edit);
        $this->assertDoesNotMatchRegularExpression('/name="is_active"[^>]*checked/', $edit);
        $this->assertMatchesRegularExpression('/name="is_default"[^>]*checked/', $edit);

        // Rejected input comes back into the form
        $this->actingAs($this->admin())->from(route('templates.create'))
            ->post(route('templates.store'), ['name' => 'Behalten', 'type' => 'sms'])->assertSessionHasErrors('type');
        $this->actingAs($this->admin())->get(route('templates.create'))->assertSee('value="Behalten"', false);
    }
}
