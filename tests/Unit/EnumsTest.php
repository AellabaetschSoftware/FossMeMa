<?php

namespace Tests\Unit;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    /** Colors the x-badge component knows (see resources/views/components/badge.blade.php). */
    private const BADGE_COLORS = ['gray', 'green', 'red', 'yellow', 'blue', 'brand', 'orange', 'purple'];

    public function test_the_values_are_the_ones_stored_in_the_database(): void
    {
        $this->assertSame(['active', 'passive', 'exited', 'deceased'], array_column(MemberStatus::cases(), 'value'));
        $this->assertSame(['monthly', 'quarterly', 'halfyearly', 'yearly'], array_column(BillingCycle::cases(), 'value'));
        $this->assertSame(['sepa_debit', 'bank_transfer', 'cash'], array_column(PaymentMethod::cases(), 'value'));
    }

    public function test_every_case_has_a_german_label_and_the_options_follow_the_cases(): void
    {
        foreach ([MemberStatus::class, BillingCycle::class, PaymentMethod::class] as $enum) {
            $options = $enum::options();

            $this->assertCount(count($enum::cases()), $options);

            foreach ($enum::cases() as $case) {
                $this->assertNotSame('', $case->label());
                $this->assertSame($case->label(), $options[$case->value]);
            }
        }

        $this->assertSame('Halbjährlich', BillingCycle::Halfyearly->label());
        $this->assertSame('SEPA-Lastschrift', PaymentMethod::SepaDebit->label());
        $this->assertSame('Ausgetreten', MemberStatus::Exited->label());
    }

    public function test_status_badges_use_colors_of_the_badge_component(): void
    {
        foreach (MemberStatus::cases() as $status) {
            $this->assertContains($status->badgeColor(), self::BADGE_COLORS, $status->name);
        }
    }

    public function test_unknown_values_are_not_accepted_silently(): void
    {
        $this->assertNull(MemberStatus::tryFrom('inactive'));
        $this->assertNull(PaymentMethod::tryFrom('paypal'));
        $this->expectException(\ValueError::class);
        BillingCycle::from('weekly');
    }
}
