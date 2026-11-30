<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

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

    public const MODULES = [
        'dashboard', 'students', 'admissions', 'parents', 'teachers', 'employees',
        'classes', 'sections', 'subjects', 'sessions', 'attendance', 'fees', 'accounting', 'exams',
        'settings', 'users', 'roles', 'library', 'transport', 'hostel', 'inventory', 'reports',
        'academics', 'timetable', 'homework', 'discipline', 'hr', 'payroll', 'certificates',
        'communication', 'automation', 'analytics', 'calendar',
    ];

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
                    'description' => $role['name'].' role.',
                    'is_system' => $role['is_system'],
                    'level' => $role['level'],
                ]
            );
        }

        // Spatie permission name IS the slug (e.g. students.view) so that
        // Gate checks, middleware and MenuService all use one identifier.
        $permissions = [];
        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $slug = "{$module}.{$action}";
                $permissions[$slug] = Permission::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $slug,
                        'guard_name' => 'web',
                        'module' => $module,
                        'action' => $action,
                        'description' => "Permission to {$action} {$module}.",
                    ]
                );
            }
        }

        $all = array_keys($permissions);
        $viewAll = array_values(array_filter($all, fn ($s) => str_ends_with($s, '.view')));
        $exportAll = array_values(array_filter($all, fn ($s) => str_ends_with($s, '.export')));

        $assign = function (string $roleName, array $slugs) use ($roles) {
            $roles[$roleName]->syncPermissions($slugs);
        };

        $assign('Super Admin', $all);
        $assign('School Admin', array_values(array_diff($all, ['users.manage', 'settings.manage'])));
        $assign('Principal', array_merge(
            $this->slugsForModules(['students', 'admissions', 'parents', 'teachers', 'employees', 'classes', 'sections', 'subjects', 'sessions', 'attendance', 'exams', 'academics', 'timetable', 'homework', 'discipline', 'hr', 'payroll', 'certificates', 'communication', 'automation', 'analytics', 'calendar'], ['view', 'manage', 'approve', 'export', 'print']),
            ['dashboard.view', 'fees.view', 'fees.export', 'accounting.view', 'accounting.export', 'settings.view', 'users.view', 'reports.view', 'reports.export']
        ));
        $assign('Vice Principal', array_merge(
            $this->slugsForModules(['students', 'admissions', 'parents', 'teachers', 'employees', 'classes', 'sections', 'subjects', 'sessions', 'attendance', 'exams', 'academics', 'timetable', 'homework', 'discipline', 'hr', 'certificates', 'communication', 'automation', 'analytics', 'calendar'], ['view', 'manage', 'export', 'print']),
            ['dashboard.view', 'fees.view', 'payroll.view', 'settings.view', 'users.view', 'reports.view', 'reports.export']
        ));
        $assign('Accountant', array_merge(
            $this->slugsForModules(['fees'], self::ACTIONS),
            $this->slugsForModules(['accounting'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'students.export', 'parents.view', 'payroll.view', 'payroll.export', 'certificates.view', 'reports.view', 'reports.export', 'analytics.view', 'communication.view', 'calendar.view']
        ));
        $assign('Fees Manager', array_merge(
            $this->slugsForModules(['fees'], self::ACTIONS),
            $this->slugsForModules(['accounting'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'students.export', 'parents.view', 'reports.view', 'reports.export', 'communication.view', 'calendar.view']
        ));
        $assign('Admission Officer', array_merge(
            $this->slugsForModules(['admissions'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'students.create', 'students.edit', 'students.export', 'students.print', 'parents.view', 'parents.create', 'parents.edit']
        ));
        $assign('Academic Coordinator', array_merge(
            $this->slugsForModules(['classes', 'sections', 'subjects', 'sessions', 'exams', 'academics', 'timetable', 'homework', 'discipline'], ['view', 'create', 'edit', 'manage', 'export', 'print']),
            ['dashboard.view', 'students.view', 'attendance.view', 'attendance.approve', 'teachers.view', 'certificates.view', 'certificates.create', 'certificates.edit']
        ));
        $assign('Teacher', ['dashboard.view', 'students.view', 'attendance.view', 'attendance.create', 'attendance.edit', 'classes.view', 'subjects.view', 'exams.view', 'exams.create', 'exams.edit', 'parents.view', 'timetable.view', 'homework.view', 'homework.create', 'homework.edit', 'discipline.view', 'discipline.create', 'academics.view', 'certificates.view', 'communication.view', 'analytics.view', 'calendar.view', 'reports.view']);
        $assign('Class Teacher', ['dashboard.view', 'students.view', 'students.edit', 'attendance.view', 'attendance.create', 'attendance.edit', 'attendance.approve', 'classes.view', 'subjects.view', 'exams.view', 'exams.create', 'exams.edit', 'parents.view', 'timetable.view', 'homework.view', 'homework.create', 'homework.edit', 'discipline.view', 'discipline.create', 'discipline.edit', 'academics.view', 'certificates.view', 'communication.view', 'analytics.view', 'calendar.view', 'reports.view']);
        $assign('Receptionist', ['dashboard.view', 'students.view', 'students.create', 'admissions.view', 'admissions.create', 'attendance.view', 'fees.view', 'parents.view', 'communication.view', 'calendar.view']);
        $assign('HR Manager', array_merge(
            $this->slugsForModules(['hr', 'payroll'], self::ACTIONS),
            ['dashboard.view', 'users.view', 'users.create', 'users.edit', 'employees.view', 'employees.create', 'employees.edit', 'teachers.view', 'settings.view', 'students.view', 'analytics.view', 'reports.view', 'reports.export']
        ));
        $assign('Librarian', array_merge(
            $this->slugsForModules(['library'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'classes.view']
        ));
        $assign('Transport Manager', array_merge(
            $this->slugsForModules(['transport'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'attendance.view']
        ));
        $assign('Hostel Warden', array_merge(
            $this->slugsForModules(['hostel'], self::ACTIONS),
            ['dashboard.view', 'students.view', 'attendance.view', 'attendance.create']
        ));
        $assign('Student', ['dashboard.view', 'students.view', 'attendance.view', 'fees.view', 'exams.view', 'timetable.view', 'homework.view', 'homework.create', 'discipline.view', 'academics.view', 'certificates.view', 'library.view', 'transport.view', 'hostel.view', 'communication.view', 'calendar.view', 'reports.view', 'analytics.view']);
        $assign('Parent/Guardian', ['dashboard.view', 'students.view', 'attendance.view', 'fees.view', 'exams.view', 'parents.view', 'timetable.view', 'homework.view', 'discipline.view', 'certificates.view', 'library.view', 'transport.view', 'hostel.view', 'communication.view', 'calendar.view', 'reports.view', 'analytics.view']);
        $assign('Auditor', array_merge($viewAll, $exportAll));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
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
