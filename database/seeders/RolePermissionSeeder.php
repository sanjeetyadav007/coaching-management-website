<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /** The 18 roles from the brief (Phase 2.2). */
    public const ROLES = [
        ['name' => 'Super Admin', 'level' => 100, 'is_system' => true],
        ['name' => 'School Admin', 'level' => 90, 'is_system' => true],
        ['name' => 'Principal', 'level' => 80, 'is_system' => false],
        ['name' => 'Vice Principal', 'level' => 70, 'is_system' => false],
        ['name' => 'Accountant', 'level' => 50, 'is_system' => false],
        ['name' => 'Fees Manager', 'level' => 50, 'is_system' => false],
        ['name' => 'Admission Officer', 'level' => 50, 'is_system' => false],
        ['name' => 'Academic Coordinator', 'level' => 60, 'is_system' => false],
        ['name' => 'Teacher', 'level' => 40, 'is_system' => false],
        ['name' => 'Class Teacher', 'level' => 45, 'is_system' => false],
        ['name' => 'Receptionist', 'level' => 30, 'is_system' => false],
        ['name' => 'HR Manager', 'level' => 50, 'is_system' => false],
        ['name' => 'Librarian', 'level' => 30, 'is_system' => false],
        ['name' => 'Transport Manager', 'level' => 30, 'is_system' => false],
        ['name' => 'Hostel Warden', 'level' => 30, 'is_system' => false],
        ['name' => 'Student', 'level' => 10, 'is_system' => false],
        ['name' => 'Parent/Guardian', 'level' => 10, 'is_system' => false],
        ['name' => 'Auditor', 'level' => 20, 'is_system' => false],
    ];

    public const MODULES = ['students', 'attendance', 'fees', 'exams', 'settings', 'users', 'classes', 'subjects'];

    public const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve', 'reject', 'export', 'print', 'manage'];

    public function run(): void
    {
        $roles = [];
        foreach (self::ROLES as $role) {
            $roles[$role['name']] = Role::firstOrCreate(
                ['slug' => Str::slug($role['name'])],
                [
                    'name' => $role['name'],
                    'guard_name' => 'web',
                    'description' => $role['name'].' role (seeded in Phase 1).',
                    'is_system' => $role['is_system'],
                    'level' => $role['level'],
                ]
            );
        }

        $permissions = [];
        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $slug = "{$module}.{$action}";
                $permissions[$slug] = Permission::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => ucfirst($action).' '.ucfirst($module),
                        'guard_name' => 'web',
                        'module' => $module,
                        'action' => $action,
                        'description' => "Permission to {$action} {$module}.",
                    ]
                );
            }
        }

        $all = array_keys($permissions);
        $viewAll = array_filter($all, fn ($s) => str_ends_with($s, '.view'));
        $exportAll = array_filter($all, fn ($s) => str_ends_with($s, '.export'));

        $assign = function (string $roleName, array $slugs) use ($roles, $permissions) {
            $ids = collect($slugs)
                ->map(fn ($slug) => $permissions[$slug]->id ?? null)
                ->filter()
                ->all();
            $roles[$roleName]->permissions()->syncWithoutDetaching($ids);
        };

        // Super Admin: everything.
        $assign('Super Admin', $all);

        // School Admin: everything except the two most sensitive manage rights.
        $assign('School Admin', array_diff($all, ['users.manage', 'settings.manage']));

        // Principal: manage/view across academics, view fees and settings.
        $assign('Principal', array_merge(
            $this->slugsForModules(['students', 'attendance', 'classes', 'subjects', 'exams'], ['view', 'manage', 'approve', 'export', 'print']),
            ['fees.view', 'fees.export', 'settings.view', 'users.view']
        ));

        // Vice Principal: like Principal minus approve on exams.
        $assign('Vice Principal', array_merge(
            $this->slugsForModules(['students', 'attendance', 'classes', 'subjects', 'exams'], ['view', 'manage', 'export', 'print']),
            ['fees.view', 'settings.view', 'users.view']
        ));

        // Accountant / Fees Manager: full fees, read-only students.
        $assign('Accountant', array_merge(
            $this->slugsForModules(['fees'], self::ACTIONS),
            ['students.view', 'students.export']
        ));
        $assign('Fees Manager', array_merge(
            $this->slugsForModules(['fees'], self::ACTIONS),
            ['students.view', 'students.export', 'fees.manage']
        ));

        // Admission Officer: student intake.
        $assign('Admission Officer', ['students.view', 'students.create', 'students.edit', 'students.export', 'students.print']);

        // Academic Coordinator: academics setup.
        $assign('Academic Coordinator', array_merge(
            $this->slugsForModules(['classes', 'subjects', 'exams'], ['view', 'create', 'edit', 'manage', 'export', 'print']),
            ['students.view', 'attendance.view']
        ));

        // Teacher: classroom work.
        $assign('Teacher', ['students.view', 'attendance.view', 'attendance.create', 'attendance.edit', 'classes.view', 'subjects.view', 'exams.view']);

        // Class Teacher: teacher rights plus student edits and attendance approval.
        $assign('Class Teacher', ['students.view', 'students.edit', 'attendance.view', 'attendance.create', 'attendance.edit', 'attendance.approve', 'classes.view', 'subjects.view', 'exams.view']);

        $assign('Receptionist', ['students.view', 'students.create', 'attendance.view', 'fees.view']);
        $assign('HR Manager', ['users.view', 'users.create', 'users.edit', 'settings.view', 'students.view']);
        $assign('Librarian', ['students.view', 'classes.view']);
        $assign('Transport Manager', ['students.view', 'attendance.view']);
        $assign('Hostel Warden', ['students.view', 'attendance.view', 'attendance.create']);
        $assign('Student', ['students.view', 'attendance.view', 'fees.view', 'exams.view']);
        $assign('Parent/Guardian', ['students.view', 'attendance.view', 'fees.view', 'exams.view']);

        // Auditor: read-only everywhere plus exports.
        $assign('Auditor', array_merge(array_values($viewAll), array_values($exportAll)));
    }

    /** @return string[] */
    private function slugsForModules(array $modules, array $actions): array
    {
        $slugs = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $slugs[] = "{$module}.{$action}";
            }
        }

        return $slugs;
    }
}
