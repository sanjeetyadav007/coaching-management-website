<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adopt Spatie Laravel Permission on the existing Phase 1 tables.
     * roles/permissions keep their UUID ids and extra columns (slug, level,
     * module, action). role_permission becomes Spatie's role_has_permissions;
     * user_role rows are copied into Spatie's model_has_roles, then user_role
     * is dropped (school/campus scope lives on users.school_id/campus_id).
     */
    public function up(): void
    {
        if (Schema::hasTable('role_permission') && ! Schema::hasTable('role_has_permissions')) {
            Schema::rename('role_permission', 'role_has_permissions');
        }

        if (! Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->uuid('role_id');
                $table->string('model_type');
                $table->uuid('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
                $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
                $table->primary(['role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
            });
        }

        if (! Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table) {
                $table->uuid('permission_id');
                $table->string('model_type');
                $table->uuid('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
                $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
                $table->primary(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
            });
        }

        // Spatie looks roles/permissions up by (name, guard_name).
        Schema::table('roles', function (Blueprint $table) {
            $table->unique(['name', 'guard_name'], 'roles_name_guard_name_unique');
        });
        Schema::table('permissions', function (Blueprint $table) {
            $table->unique(['name', 'guard_name'], 'permissions_name_guard_name_unique');
        });

        if (Schema::hasTable('user_role')) {
            $rows = DB::table('user_role')->get();
            foreach ($rows as $row) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $row->role_id,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $row->user_id,
                ]);
            }
            Schema::dropIfExists('user_role');
        }

        app('cache')->store(config('permission.cache.store') !== 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('model_has_roles');
        if (Schema::hasTable('role_has_permissions') && ! Schema::hasTable('role_permission')) {
            Schema::rename('role_has_permissions', 'role_permission');
        }
    }
};
