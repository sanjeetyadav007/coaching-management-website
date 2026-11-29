<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('slug', 'demo-public-school')->first();
        $role = Role::where('slug', 'super-admin')->firstOrFail();

        // SECURITY: no hardcoded fallback, no generated-and-printed password.
        // SEED_ADMIN_PASSWORD is REQUIRED outside the testing environment.
        // In tests the password is a per-run random value that is never printed.
        $password = env('SEED_ADMIN_PASSWORD');
        if (empty($password)) {
            if (app()->environment('testing')) {
                $password = Str::random(16);
            } else {
                throw new \RuntimeException(
                    'SEED_ADMIN_PASSWORD is not set. Refusing to seed an admin account with a default or printed password. '.
                    'Set SEED_ADMIN_PASSWORD in the environment (Render dashboard for production) and re-run the seeder.'
                );
            }
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@schoolos.local'],
            [
                'name' => 'School Admin',
                'password' => $password,
                'organization_id' => $school?->organization_id,
                'school_id' => $school?->id,
                'campus_id' => $school?->campuses()->where('is_main', true)->first()?->id,
                'status' => 'active',
                'email_verified_at' => now(),
                'must_change_password' => true,
            ]
        );

        // Spatie assignment (model_has_roles); school/campus scope lives on users.school_id.
        $admin->assignRole($role);
    }
}
