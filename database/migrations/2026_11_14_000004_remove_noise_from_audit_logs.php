<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fields that are no longer audited because they only record preferences or session bookkeeping.
     */
    private const NOISE_FIELDS = ['dark_mode', 'last_login_at', 'last_login_ip'];

    /**
     * Delete user updates that changed nothing but the noise fields (e.g. dark mode toggles).
     * Entries that also touched other fields are kept.
     */
    public function up(): void
    {
        DB::table('audit_logs')
            ->where('auditable_type', User::class)
            ->where('action', 'updated')
            ->orderBy('id')
            ->each(function ($log) {
                $new = json_decode($log->new_values ?? '[]', true) ?: [];

                if ($new !== [] && array_diff(array_keys($new), self::NOISE_FIELDS) === []) {
                    DB::table('audit_logs')->where('id', $log->id)->delete();
                }
            });
    }

    public function down(): void
    {
        // Deleted audit noise cannot be restored.
    }
};
