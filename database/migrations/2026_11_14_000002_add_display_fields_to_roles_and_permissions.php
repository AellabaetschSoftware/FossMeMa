<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add UI label columns to roles and permissions and backfill existing rows.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('name');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('name');
            $table->string('group_name', 50)->nullable()->after('display_name');
        });

        foreach (RolesAndPermissionsSeeder::ROLE_DISPLAY_NAMES as $name => $displayName) {
            DB::table('roles')->where('name', $name)->update(['display_name' => $displayName]);
        }

        foreach (RolesAndPermissionsSeeder::permissionDefinitions() as $definition) {
            DB::table('permissions')->where('name', $definition['name'])->update([
                'display_name' => $definition['display_name'],
                'group_name' => $definition['group_name'],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['display_name', 'group_name']);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('display_name');
        });
    }
};
