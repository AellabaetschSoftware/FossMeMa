<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Adds a public `uuid` to every model table, so URLs and logs no longer depend on
 * guessable sequential ids (the integer id stays the primary key). Existing rows get
 * a random UUID. The audit log also keeps the UUID of the object each entry is about.
 *
 * Dated right after the tables are created so that later migrations that go through the
 * models (seeders) find the column on fresh installs; existing installs run it as pending.
 * Safe to run again: tables that already have the column are skipped.
 */
return new class extends Migration
{
    private const TABLES = [
        'users',
        'roles',
        'permissions',
        'club',
        'settings',
        'payment_details',
        'invoice_items',
        'sepa_transactions',
        'correspondence_recipients',
        'departments',
        'fee_structures',
        'members',
        'billing_runs',
        'invoices',
        'sepa_exports',
        'one_time_fees',
        'templates',
        'correspondence_log',
        'documents',
        'audit_logs',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'uuid')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->uuid('uuid')->nullable()->after('id');
            });

            DB::table($table)->whereNull('uuid')->orderBy('id')->each(function ($row) use ($table) {
                DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
            });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->uuid('uuid')->nullable(false)->unique()->change();
            });
        }

        if (! Schema::hasColumn('audit_logs', 'auditable_uuid')) {
            Schema::table('audit_logs', function (Blueprint $blueprint) {
                $blueprint->uuid('auditable_uuid')->nullable()->after('auditable_id');
                $blueprint->index('auditable_uuid');
            });
        }

        $this->backfillAuditableUuids();
    }

    /**
     * Existing audit entries get the UUID of the object they refer to, as far as it still exists.
     */
    private function backfillAuditableUuids(): void
    {
        $types = DB::table('audit_logs')->whereNotNull('auditable_id')->distinct()->pluck('auditable_type');

        foreach ($types as $type) {
            if (! class_exists($type) || ! is_subclass_of($type, Model::class)) {
                continue;
            }

            $table = (new $type)->getTable();

            if (! in_array($table, self::TABLES, true)) {
                continue;
            }

            // A subquery from the query builder: it prefixes the table names itself (a table prefix may be configured)
            DB::table('audit_logs')
                ->where('auditable_type', $type)
                ->whereNull('auditable_uuid')
                ->update(['auditable_uuid' => DB::table($table)->select("{$table}.uuid")->whereColumn("{$table}.id", 'audit_logs.auditable_id')]);
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $blueprint) {
            $blueprint->dropIndex(['auditable_uuid']);
            $blueprint->dropColumn('auditable_uuid');
        });

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->dropUnique($table.'_uuid_unique');
                $blueprint->dropColumn('uuid');
            });
        }
    }
};
