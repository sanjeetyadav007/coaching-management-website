<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected User $parentUser;

    protected User $studentUser;

    protected School $schoolB;

    protected Student $studentB;

    protected Employee $employeeB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        $this->admin = User::where('email', 'admin@schoolos.local')->firstOrFail();
        $this->admin->forceFill(['password' => Hash::make('TestAdmin@123')])->save();
        $this->teacherUser = User::where('email', 'teacher@schoolos.local')->firstOrFail();
        $this->teacherUser->forceFill(['password' => Hash::make('TestTeacher@123')])->save();
        $this->parentUser = User::where('email', 'parent@schoolos.local')->firstOrFail();
        $this->parentUser->forceFill(['password' => Hash::make('TestParent@123')])->save();
        $this->studentUser = User::where('email', 'student@schoolos.local')->firstOrFail();
        $this->studentUser->forceFill(['password' => Hash::make('TestStudent@123')])->save();

        // Second school (cross-tenant fixtures).
        $org = Organization::firstOrFail();
        $this->schoolB = School::create(['organization_id' => $org->id, 'name' => 'Other School', 'slug' => 'other-school', 'code' => 'OTH', 'status' => 'active']);
        $sessionB = AcademicSession::create(['school_id' => $this->schoolB->id, 'name' => '2026-2027', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true]);
        $classB = SchoolClass::create(['school_id' => $this->schoolB->id, 'academic_session_id' => $sessionB->id, 'name' => 'Class 1', 'numeric_level' => 1, 'capacity' => 30]);
        $this->studentB = Student::create(['school_id' => $this->schoolB->id, 'academic_session_id' => $sessionB->id,
            'admission_no' => 'B-001', 'student_id' => 'STU-B-001', 'first_name' => 'Other', 'last_name' => 'Student',
            'gender' => 'male', 'class_id' => $classB->id, 'status' => 'active', 'admission_date' => now()->toDateString()]);
        $this->employeeB = Employee::create(['school_id' => $this->schoolB->id, 'employee_id' => 'EMP-B-001',
            'first_name' => 'Other', 'last_name' => 'Teacher', 'employment_type' => 'teaching', 'status' => 'active']);
    }

    public function test_unauthenticated_access_redirects_to_login(): void
    {
        foreach (['/dashboard', '/students', '/attendance', '/homework', '/timetable', '/discipline',
            '/academics', '/rollover', '/users', '/settings', '/notifications', '/profile'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_teacher_cannot_access_admin_and_role_routes(): void
    {
        $this->actingAs($this->teacherUser)->get('/users')->assertForbidden();
        $this->actingAs($this->teacherUser)->get('/roles')->assertForbidden();
        $this->actingAs($this->teacherUser)->post('/roles', ['name' => 'Hacker'])->assertForbidden();
        $this->actingAs($this->teacherUser)->get('/settings')->assertForbidden();
    }

    public function test_non_admin_cannot_escalate_via_role_assignment(): void
    {
        // A School Admin user (level 90) tries to grant themselves Super Admin.
        $schoolAdmin = User::create(['name' => 'School Admin Two', 'email' => 'schooladmin@schoolos.local',
            'password' => Hash::make('TestSchool@123'), 'organization_id' => $this->admin->organization_id,
            'school_id' => $this->admin->school_id, 'status' => 'active', 'email_verified_at' => now()]);
        $schoolAdmin->assignRole(Role::where('slug', 'school-admin')->firstOrFail());
        $superAdmin = Role::where('slug', 'super-admin')->firstOrFail();

        $this->actingAs($schoolAdmin)->put("/users/{$this->admin->id}", [
            'name' => 'School Admin Two', 'email' => 'schooladmin@schoolos.local', 'status' => 'active',
            'roles' => [$superAdmin->id],
        ])->assertForbidden(); // cannot manage a higher-level user at all
        $this->assertFalse($schoolAdmin->fresh()->hasRole('Super Admin'));

        // A junior admin who holds users.manage (but NOT settings.manage) tries
        // to mint a role carrying a permission they do not have.
        $junior = User::create(['name' => 'Junior Admin', 'email' => 'junior@schoolos.local',
            'password' => Hash::make('TestJunior@123'), 'organization_id' => $this->admin->organization_id,
            'school_id' => $this->admin->school_id, 'status' => 'active', 'email_verified_at' => now()]);
        $juniorRole = Role::create(['name' => 'Junior Admin', 'slug' => 'junior-admin', 'guard_name' => 'web', 'level' => 50]);
        $juniorRole->syncPermissions([\App\Models\Permission::where('slug', 'users.manage')->first()]);
        $junior->assignRole($juniorRole);
        $this->actingAs($junior)->post('/roles', [
            'name' => 'Sneaky Role', 'level' => 10,
            'permissions' => [
                \App\Models\Permission::where('slug', 'users.manage')->first()->id,
                \App\Models\Permission::where('slug', 'settings.manage')->first()->id,
            ],
        ])->assertRedirect();
        $role = Role::where('slug', 'sneaky-role')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('users.manage')); // held by the actor: allowed
        $this->assertFalse($role->hasPermissionTo('settings.manage')); // NOT held: stripped
    }

    public function test_cross_school_idor_is_blocked(): void
    {
        $this->actingAs($this->admin)->get('/students/'.$this->studentB->id)->assertForbidden();
        $this->actingAs($this->admin)->get('/employees/'.$this->employeeB->id)->assertForbidden();
        $classB = SchoolClass::where('school_id', $this->schoolB->id)->firstOrFail();
        $this->actingAs($this->admin)->get('/classes/'.$classB->id)->assertForbidden();
        $this->actingAs($this->admin)->get('/employees/'.$this->employeeB->id.'/edit')->assertForbidden();
    }

    public function test_cross_parent_idor_is_blocked(): void
    {
        $diya = Student::where('first_name', 'Diya')->firstOrFail();
        $this->actingAs($this->parentUser)->get('/students/'.$diya->id)->assertForbidden();
        $other = \App\Models\Homework::create(['school_id' => $this->admin->school_id,
            'academic_session_id' => AcademicSession::where('is_current', true)->first()->id,
            'subject_id' => Subject::where('code', 'ENG')->first()->id,
            'class_id' => SchoolClass::where('name', 'Class 12')->first()->id,
            'title' => 'Class 12 only', 'assigned_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(), 'status' => 'active']);
        $this->actingAs($this->parentUser)->get("/homework/{$other->id}")->assertForbidden();
    }

    public function test_login_lockout_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'WrongPass@123']);
        }
        $response = $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'WrongPass@123']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many failed login attempts', $response->getSession()->get('errors')->first('email'));
    }

    public function test_disallowed_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $homework = \App\Models\Homework::create(['school_id' => $this->admin->school_id,
            'academic_session_id' => AcademicSession::where('is_current', true)->first()->id,
            'subject_id' => Subject::where('code', 'ENG')->first()->id,
            'class_id' => SchoolClass::where('name', 'Class 1')->first()->id,
            'title' => 'Upload test', 'assigned_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(), 'status' => 'active']);
        $this->actingAs($this->admin)->post('/homework', [
            'subject_id' => Subject::where('code', 'ENG')->first()->id,
            'class_id' => SchoolClass::where('name', 'Class 1')->first()->id,
            'title' => 'Bad file', 'assigned_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(), 'status' => 'active',
            'attachment' => UploadedFile::fake()->create('evil.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('attachment');

        $aarav = Student::where('first_name', 'Aarav')->firstOrFail();
        $this->actingAs($this->admin)->post("/students/{$aarav->id}/documents", [
            'type' => 'other', 'title' => 'Bad doc',
            'file' => UploadedFile::fake()->create('evil.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('file');
    }

    public function test_private_document_download_requires_auth_and_scope(): void
    {
        Storage::fake('local');
        $aarav = Student::where('first_name', 'Aarav')->firstOrFail();
        Storage::disk('local')->put('students/documents/secret.pdf', 'fake-pdf');
        $doc = Document::create(['documentable_type' => Student::class, 'documentable_id' => $aarav->id,
            'type' => 'certificate', 'title' => 'Birth Certificate', 'file_path' => 'students/documents/secret.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 8, 'uploaded_by_id' => $this->admin->id]);

        // Guest is redirected to login.
        $this->get("/students/{$aarav->id}/documents/{$doc->id}/download")->assertRedirect('/login');
        // Parent linked to Aarav may download; parent of nobody else may not.
        $this->actingAs($this->parentUser)->get("/students/{$aarav->id}/documents/{$doc->id}/download")->assertOk();
        $diya = Student::where('first_name', 'Diya')->firstOrFail();
        $doc2 = Document::create(['documentable_type' => Student::class, 'documentable_id' => $diya->id,
            'type' => 'certificate', 'title' => 'Diya Doc', 'file_path' => 'students/documents/secret.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 8, 'uploaded_by_id' => $this->admin->id]);
        $this->actingAs($this->parentUser)->get("/students/{$diya->id}/documents/{$doc2->id}/download")->assertForbidden();
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));
        // Plain HTTP in testing: no HSTS (only sent when secure / production).
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_error_page_with_debug_off_leaks_nothing(): void
    {
        config(['app.debug' => false]);
        $response = $this->get('/this-route-does-not-exist');
        $response->assertNotFound();
        $response->assertDontSee('APP_KEY');
        $response->assertDontSee('SEED_ADMIN_PASSWORD');
        $response->assertDontSee('Stack trace');
    }

    public function test_seeder_throws_without_seed_admin_password_outside_testing(): void
    {
        $originalEnv = app()->environment();
        putenv('SEED_ADMIN_PASSWORD');
        unset($_ENV['SEED_ADMIN_PASSWORD'], $_SERVER['SEED_ADMIN_PASSWORD']);
        $thrown = null;
        try {
            app()->detectEnvironment(fn () => 'production');
            (new AdminUserSeeder)->run();
        } catch (\RuntimeException $e) {
            $thrown = $e;
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }
        $this->assertNotNull($thrown, 'AdminUserSeeder must throw without SEED_ADMIN_PASSWORD outside testing.');
        $this->assertStringContainsString('SEED_ADMIN_PASSWORD', $thrown->getMessage());
    }

    public function test_must_change_password_is_enforced_and_cleared(): void
    {
        $user = User::create(['name' => 'Forced Change', 'email' => 'forced@schoolos.local',
            'password' => Hash::make('TestForced@123'), 'organization_id' => $this->admin->organization_id,
            'school_id' => $this->admin->school_id, 'status' => 'active', 'email_verified_at' => now(),
            'must_change_password' => true]);
        $user->assignRole(Role::where('slug', 'teacher')->firstOrFail());

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/security/password');
        $this->actingAs($user)->get('/students')->assertRedirect('/security/password');
        // The change-password page itself is reachable, and changing clears the flag.
        $this->actingAs($user)->get('/security/password')->assertOk();
        $this->actingAs($user)->put('/security/password', [
            'current_password' => 'TestForced@123',
            'password' => 'NewStrong@456', 'password_confirmation' => 'NewStrong@456',
        ])->assertRedirect('/security/password');
        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_medical_info_hidden_from_parent_but_visible_to_admin(): void
    {
        $aarav = Student::where('first_name', 'Aarav')->firstOrFail();
        $aarav->update(['medical_info' => 'SECRET-MEDICAL-XYZ']);
        $this->actingAs($this->parentUser)->get('/students/'.$aarav->id.'?tab=personal')->assertOk()->assertDontSee('SECRET-MEDICAL-XYZ');
        $this->actingAs($this->admin)->get('/students/'.$aarav->id.'?tab=personal')->assertOk()->assertSee('SECRET-MEDICAL-XYZ');
    }

    public function test_audit_logs_have_no_update_or_delete_routes(): void
    {
        $bad = collect(Route::getRoutes()->getRoutes())->filter(function ($route) {
            $uri = $route->uri();
            return str_contains($uri, 'audit') && array_intersect(['PUT', 'PATCH', 'DELETE'], $route->methods());
        });
        $this->assertTrue($bad->isEmpty(), 'Audit logs must not be editable via the app.');
        $this->post('/audit-logs')->assertNotFound();
    }

    public function test_session_cookie_flags_are_secure_defaults(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertSame(120, (int) config('session.lifetime'));
        $render = file_get_contents(base_path('render.yaml'));
        $this->assertStringContainsString('SESSION_SECURE_COOKIE', $render);
        $this->assertStringContainsString('"true"', $render);
        $sessionConfig = file_get_contents(config_path('session.php'));
        $this->assertStringContainsString("env('APP_ENV') === 'production'", $sessionConfig);
    }

    public function test_password_reset_token_expires(): void
    {
        $this->assertSame(60, (int) config('auth.passwords.users.expire'));
        $this->assertSame(60, (int) config('auth.passwords.users.throttle'));
    }
}
