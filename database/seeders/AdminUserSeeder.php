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

        // Password comes from the environment (coordinator sets SEED_ADMIN_PASSWORD).
        // If unset, generate a random one and print it so the coordinator can record it.
        // Never hardcode a password literal here.
        $password = env('SEED_ADMIN_PASSWORD');
        if (empty($password)) {
            $password = Str::random(12);
            $this->command->info("SEED_ADMIN_PASSWORD was not set — generated admin password: {$password}");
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
            ]
        );

        $admin->roles()->syncWithoutDetaching([
            $role->id => ['school_id' => $school?->id, 'campus_id' => $admin->campus_id],
        ]);
    }
}
