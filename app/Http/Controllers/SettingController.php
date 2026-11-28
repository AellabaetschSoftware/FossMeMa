<?php

namespace App\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\SepaSequenceType;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Setting groups in display order with their UI titles.
     */
    private const GROUPS = [
        'app' => 'Anwendung',
        'member' => 'Mitglieder',
        'billing' => 'Abrechnung',
        'sepa' => 'SEPA',
        'mail' => 'E-Mail (SMTP)',
        'template' => 'Briefvorlagen (PDF)',
    ];

    /**
     * Select options for settings that only allow fixed values.
     *
     * @return array<string, array<string, string>>
     */
    private function options(): array
    {
        return [
            'language' => ['de' => 'Deutsch', 'en' => 'English'],
            'default_billing_cycle' => BillingCycle::options(),
            'sequence_type_default' => array_column(SepaSequenceType::cases(), 'value', 'value'),
            'smtp_encryption' => ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL'],
            'letter_paper_format' => ['A4' => 'A4', 'A5' => 'A5', 'letter' => 'Letter'],
        ];
    }

    public function edit(): View
    {
        $settings = Setting::orderBy('id')->get()->groupBy('setting_group');

        return view('settings.edit', [
            'groups' => self::GROUPS,
            'settings' => $settings,
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $existing = Setting::all()->keyBy(fn (Setting $setting) => $setting->setting_group.'.'.$setting->key);

        $rules = [];
        foreach ($existing as $path => $setting) {
            $rules['settings.'.$path] = $this->rulesFor($setting);
        }

        // Error messages should name the field the way it is labelled on the page
        $attributes = [];
        foreach ($existing as $path => $setting) {
            $attributes['settings.'.$path] = $setting->description ?? $setting->key;
        }

        $validated = $request->validate($rules, [], $attributes);
        $submitted = $validated['settings'] ?? [];

        foreach ($submitted as $group => $values) {
            foreach ($values as $key => $value) {
                $setting = $existing->get($group.'.'.$key);
                if (! $setting) {
                    continue;
                }

                // A blank password field keeps the stored password
                if ($setting->type === 'encrypted' && blank($value)) {
                    continue;
                }

                Setting::set($group, $key, $value ?? '', $setting->type);
            }
        }

        return redirect()->route('settings.edit')
            ->with('success', 'Einstellungen wurden gespeichert.');
    }

    /**
     * @return array<int, mixed>
     */
    private function rulesFor(Setting $setting): array
    {
        $key = $setting->key;

        $options = $this->options();

        if (isset($options[$key])) {
            return ['required', Rule::in(array_keys($options[$key]))];
        }

        return match ($key) {
            'app_name' => ['required', 'string', 'max:255'],
            'app_url' => ['nullable', 'url', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'string', 'max:20'],
            'currency' => ['required', 'string', 'size:3'],
            'member_number_prefix' => ['nullable', 'string', 'max:20'],
            'member_number_digits' => ['required', 'integer', 'between:1,10'],
            'member_number_next', 'invoice_number_next' => ['required', 'integer', 'min:1'],
            'default_due_days' => ['required', 'integer', 'between:0,365'],
            'invoice_number_format' => ['required', 'string', 'max:100', 'regex:/\{NUM\}/'],
            'batch_booking' => ['required', 'boolean'],
            'pre_notification_days' => ['required', 'integer', 'between:0,30'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_username', 'mail_from_name' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'letter_margin_top', 'letter_margin_bottom', 'letter_margin_left', 'letter_margin_right' => ['required', 'integer', 'between:0,100'],
            'letter_font_size' => ['required', 'integer', 'between:6,20'],
            default => ['nullable', 'string', 'max:500'],
        };
    }
}
