<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rename the legacy German role names to their English equivalents.
     */
    public function up(): void
    {
        DB::table('roles')->where('name', 'vorstand')->update(['name' => 'board']);
        DB::table('roles')->where('name', 'abteilungsleiter')->update(['name' => 'department_head']);
    }

    /**
     * Restore the legacy German role names.
     */
    public function down(): void
    {
        DB::table('roles')->where('name', 'board')->update(['name' => 'vorstand']);
        DB::table('roles')->where('name', 'department_head')->update(['name' => 'abteilungsleiter']);
    }
};
