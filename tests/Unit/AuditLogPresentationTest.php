<?php

namespace Tests\Unit;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AuditLogPresentationTest extends TestCase
{
    private function log(string $action, array $attributes = []): AuditLog
    {
        return new AuditLog(array_merge([
            'action' => $action,
            'auditable_type' => Member::class,
            'auditable_id' => 8,
        ], $attributes));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function summaries(): array
    {
        return [
            'created' => ['created', [], 'hat Mitglied #8 erstellt'],
            'updated' => ['updated', [], 'hat Mitglied #8 bearbeitet'],
            'deleted' => ['deleted', [], 'hat Mitglied #8 gelöscht'],
            'login' => ['login', ['auditable_type' => User::class, 'auditable_id' => 1], 'hat sich angemeldet'],
            'logout' => ['logout', ['auditable_type' => User::class, 'auditable_id' => 1], 'hat sich abgemeldet'],
            'export without record' => ['exported', ['auditable_id' => null], 'hat Daten exportiert (Mitglied)'],
            'failed login with email' => ['login_failed', ['new_values' => ['email' => 'a@b.de']], 'Anmeldeversuch fehlgeschlagen (a@b.de)'],
            'failed login without email' => ['login_failed', [], 'Anmeldeversuch fehlgeschlagen'],
            'cleanup' => ['pruned', ['new_values' => ['deleted' => 12]], 'Protokoll bereinigt (12 Einträge)'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('summaries')]
    public function test_summary_reads_as_a_german_sentence(string $action, array $attributes, string $expected): void
    {
        $this->assertSame($expected, $this->log($action, $attributes)->present()->summary());
    }

    public function test_actor_is_system_when_nobody_is_logged_in(): void
    {
        // The relation is set by hand so that this unit test needs no database
        $this->assertSame('System', $this->log('pruned')->setRelation('user', null)->present()->actor());
        $this->assertSame('Nicht angemeldet', $this->log('login_failed')->setRelation('user', null)->present()->actor());
    }

    public function test_action_colors_are_badge_color_names(): void
    {
        $this->assertSame('green', $this->log('created')->action->badgeColor());
        $this->assertSame('orange', $this->log('login_failed')->action->badgeColor());
        $this->assertSame('gray', $this->log('login')->action->badgeColor());
        $this->assertSame('Anmeldung fehlgeschlagen', $this->log('login_failed')->action->label());
    }

    public function test_every_action_has_a_label_and_a_known_badge_color(): void
    {
        foreach (AuditAction::cases() as $action) {
            $this->assertNotSame('', $action->label());
            $this->assertContains($action->badgeColor(), ['green', 'blue', 'red', 'purple', 'orange', 'gray']);
        }
    }
}
