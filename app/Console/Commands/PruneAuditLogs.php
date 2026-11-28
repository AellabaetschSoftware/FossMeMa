<?php

namespace App\Console\Commands;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--dry-run : Only report how many entries would be deleted}';

    protected $description = 'Delete audit log entries that are older than the configured retention period';

    private const BATCH_SIZE = 1000;

    public function handle(): int
    {
        $months = (int) config('audit.retention_months');

        // Never delete the whole log because of a wrong configuration value
        if ($months < 1) {
            $this->error('audit.retention_months must be at least 1.');

            return self::FAILURE;
        }

        $cutoff = now()->subMonths($months);
        $query = AuditLog::where('created_at', '<', $cutoff);

        if ($this->option('dry-run')) {
            $this->info($query->count()." audit log entries are older than {$cutoff->toDateString()} and would be deleted.");

            return self::SUCCESS;
        }

        $deleted = 0;
        while (($ids = (clone $query)->orderBy('id')->limit(self::BATCH_SIZE)->pluck('id'))->isNotEmpty()) {
            $deleted += AuditLog::whereIn('id', $ids)->delete();
        }

        if ($deleted > 0) {
            // Leave a trace of the cleanup itself; this entry is young and stays for the full period
            AuditLog::create([
                'action' => AuditAction::Pruned,
                'auditable_type' => AuditLog::class,
                'new_values' => ['deleted' => $deleted, 'older_than' => $cutoff->toDateString()],
            ]);
            Log::info("Audit log cleanup: deleted {$deleted} entries older than {$cutoff->toDateString()}.");
        }

        $this->info("Deleted {$deleted} audit log entries older than {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
