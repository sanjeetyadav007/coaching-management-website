<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Console\Command;

/**
 * Generate the role × permission matrix from the LIVE Spatie data
 * (docs/ROLE_PERMISSION_MATRIX.md). Never hand-type the matrix: the
 * seeder is the source of truth, and this command re-reads it.
 *
 * Run after any RolePermissionSeeder change:
 *   php artisan schoolos:permission-matrix
 */
class GeneratePermissionMatrix extends Command
{
    protected $signature = 'schoolos:permission-matrix
        {--output=docs/ROLE_PERMISSION_MATRIX.md : Output path, relative to the project root}';

    protected $description = 'Generate the role × permission matrix from live Spatie data';

    public function handle(): int
    {
        $roles = Role::orderByDesc('level')->orderBy('name')->get();
        $permissions = Permission::orderBy('module')->orderBy('action')->orderBy('name')->get();
        $modules = $permissions->groupBy('module');

        $lines = [];
        $lines[] = '# SCHOOL OS — Role & Permission Matrix';
        $lines[] = '';
        $lines[] = '> Generated from the live Spatie data by `php artisan schoolos:permission-matrix`.';
        $lines[] = '> Do not hand-edit this file — re-run the command after any RolePermissionSeeder change.';
        $lines[] = '';
        $lines[] = 'Generated: '.now()->toDateTimeString().' — Roles: '.$roles->count().', Permissions: '.$permissions->count().'.';
        $lines[] = '';
        $lines[] = '## Summary (permissions per role)';
        $lines[] = '';
        $lines[] = '| Role | Level | Permissions |';
        $lines[] = '|---|---|---|';
        foreach ($roles as $role) {
            $lines[] = '| '.$role->name.' | '.$role->level.' | '.$role->permissions()->count().' |';
        }
        $lines[] = '';

        foreach ($modules as $module => $perms) {
            $lines[] = '## Module: '.$module.' ('.$perms->count().' permissions)';
            $lines[] = '';
            $header = '| Permission |'.implode('', $roles->map(fn ($r) => ' '.$r->name.' |')->all());
            $lines[] = $header;
            $lines[] = '|---|'.str_repeat('---|', $roles->count());
            foreach ($perms as $perm) {
                $row = '| '.$perm->name.' |';
                foreach ($roles as $role) {
                    $row .= $role->permissions->contains('id', $perm->id) ? ' ✓ |' : ' — |';
                }
                $lines[] = $row;
            }
            $lines[] = '';
        }

        $path = base_path($this->option('output'));
        file_put_contents($path, implode("\n", $lines));
        $this->info("Matrix written: {$path} ({$roles->count()} roles × {$permissions->count()} permissions).");

        return self::SUCCESS;
    }
}
