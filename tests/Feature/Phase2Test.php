<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Employee;
use App\Models\ParentGuardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected User $parentUser;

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
    }

    private function studentPayload(array $overrides = []): array
    {
        $class = SchoolClass::where('name', 'Class 1')->firstOrFail();

        return array_merge([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'gender' => 'male',
            'date_of_birth' => '2019-01-15',
            'class_id' => $class->id,
            'admission_date' => now()->toDateString(),
            'emergency_contact_phone' => '9998887771',
        ], $overrides);
    }

    public function test_forgot_password_sends_reset_link_via_log_mailer(): void
    {
        $response = $this->post('/forgot-password', ['email' => 'admin@schoolos.local']);
        $response->assertRedirect();
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'admin@schoolos.local']);
    }

    public function test_password_reset_flow_works_with_broker_token(): void
    {
        $token = Password::createToken($this->admin);
        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'admin@schoolos.local',
            'password' => 'NewPass@123',
            'password_confirmation' => 'NewPass@123',
        ]);
        $response->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'NewPass@123'])
            ->assertRedirect('/dashboard');
    }

    public function test_failed_logins_lock_out_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'wrong']);
        }
        $response = $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'wrong']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', (string) session('errors')->get('email')[0]);
        $this->assertDatabaseCount('login_histories', 6);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->admin->update(['status' => 'inactive']);
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_mfa_setup_and_challenge_flow(): void
    {
        // Enable MFA for the admin.
        $this->actingAs($this->admin)->post('/security/mfa/setup')->assertOk();
        $secret = session('mfa_setup_secret');
        $this->assertNotEmpty($secret);
        $code = TotpService::currentCode($secret);
        $this->actingAs($this->admin)->post('/security/mfa/confirm', ['code' => $code])
            ->assertRedirect(route('security.mfa.recovery-codes')); // Phase 7: confirm shows the one-time recovery codes
        $this->assertTrue($this->admin->fresh()->two_factor_enabled);

        // Login now challenges for MFA.
        $this->post('/logout');
        $this->post('/login', ['email' => 'admin@schoolos.local', 'password' => 'TestAdmin@123'])
            ->assertRedirect(route('mfa.challenge'));
        $this->assertGuest();
        $this->post('/mfa/challenge', ['code' => TotpService::currentCode($secret)])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_mfa_confirm_rejects_wrong_code(): void
    {
        $this->actingAs($this->admin)->post('/security/mfa/setup')->assertOk();
        $this->actingAs($this->admin)->post('/security/mfa/confirm', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertFalse($this->admin->fresh()->two_factor_enabled);
    }

    public function test_change_password_and_sessions_and_history_pages(): void
    {
        $this->actingAs($this->admin)->get('/security/password')->assertOk();
        $this->actingAs($this->admin)->put('/security/password', [
            'current_password' => 'TestAdmin@123',
            'password' => 'Changed@123',
            'password_confirmation' => 'Changed@123',
        ])->assertRedirect(route('security.password'));
        $this->assertTrue(Hash::check('Changed@123', $this->admin->fresh()->password));

        $this->actingAs($this->admin)->get('/security/sessions')->assertOk();
        $this->actingAs($this->admin)->get('/security/login-history')->assertOk();
        $this->actingAs($this->admin)->get('/security/mfa')->assertOk();
    }

    public function test_rbac_teacher_gets_403_on_users_but_200_on_students(): void
    {
        $this->actingAs($this->teacherUser)->get('/users')->assertForbidden();
        $this->actingAs($this->teacherUser)->get('/students')->assertOk();
        $this->actingAs($this->teacherUser)->get('/roles')->assertForbidden();
        $this->actingAs($this->teacherUser)->get('/dashboard')->assertOk();
    }

    public function test_rbac_guest_and_unauthorised_role_cannot_create_student(): void
    {
        $this->get('/students/create')->assertRedirect('/login');
        $this->actingAs($this->parentUser)->get('/students/create')->assertForbidden();
        $this->actingAs($this->parentUser)->post('/students', $this->studentPayload())->assertForbidden();
    }

    public function test_parent_sees_only_linked_children(): void
    {
        $response = $this->actingAs($this->parentUser)->get('/students');
        $response->assertOk();
        $students = $response->viewData('students');
        $this->assertSame(1, $students->total());
        $this->assertSame('Aarav', $students->first()->first_name);

        $other = Student::where('first_name', 'Diya')->firstOrFail();
        $this->actingAs($this->parentUser)->get(route('students.show', $other))->assertForbidden();
        $aarav = Student::where('first_name', 'Aarav')->firstOrFail();
        $this->actingAs($this->parentUser)->get(route('students.show', $aarav))->assertOk();
    }

    public function test_student_crud_and_duplicate_detection(): void
    {
        $response = $this->actingAs($this->admin)->post('/students', $this->studentPayload());
        $response->assertRedirect();
        $student = Student::where('first_name', 'Test')->firstOrFail();
        $this->assertNotEmpty($student->admission_no);
        $this->assertNotEmpty($student->student_id);
        $this->assertStringStartsWith('ADM-', $student->admission_no);

        // Same name + DOB + parent phone => duplicate flagged.
        $dup = $this->actingAs($this->admin)->post('/students', $this->studentPayload());
        $dup->assertSessionHasErrors('duplicate');
        $this->assertSame(1, Student::where('first_name', 'Test')->count());

        // With explicit confirmation it proceeds.
        $this->actingAs($this->admin)->post('/students', array_merge($this->studentPayload(), ['confirm_duplicate' => '1']))
            ->assertRedirect();
        $this->assertSame(2, Student::where('first_name', 'Test')->count());

        // Update + show + ID card.
        $this->actingAs($this->admin)->put(route('students.update', $student), $this->studentPayload(['house' => 'Red']))
            ->assertRedirect(route('students.show', $student));
        $this->assertSame('Red', $student->fresh()->house);
        $this->actingAs($this->admin)->get(route('students.show', $student))->assertOk();
        $this->actingAs($this->admin)->get(route('students.id-card', $student))->assertOk();
    }

    public function test_student_medical_info_hidden_from_parent(): void
    {
        $aarav = Student::where('first_name', 'Aarav')->firstOrFail();
        $aarav->update(['medical_info' => 'Peanut allergy — EpiPen']);
        $response = $this->actingAs($this->parentUser)->get(route('students.show', $aarav).'?tab=personal');
        $response->assertOk();
        $response->assertDontSee('Peanut allergy');
        $adminResponse = $this->actingAs($this->admin)->get(route('students.show', $aarav).'?tab=personal');
        $adminResponse->assertSee('Peanut allergy');
    }

    public function test_admission_approve_then_enrol_creates_student(): void
    {
        $class = SchoolClass::where('name', 'Class 1')->firstOrFail();
        $response = $this->actingAs($this->admin)->post('/admissions', [
            'first_name' => 'Naina',
            'last_name' => 'Kaur',
            'gender' => 'female',
            'date_of_birth' => '2019-03-03',
            'class_id' => $class->id,
            'father_name' => 'Gurpreet Kaur',
            'father_phone' => '9811100001',
            'mother_name' => 'Simran Kaur',
            'mother_phone' => '9811100002',
            'status' => 'applied',
        ]);
        $admission = Admission::where('first_name', 'Naina')->firstOrFail();
        $response->assertRedirect(route('admissions.show', $admission));

        // Cannot enrol before approval.
        $this->actingAs($this->admin)->post(route('admissions.enrol', $admission))->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->post(route('admissions.approve', $admission))->assertRedirect();
        $this->assertSame('approved', $admission->fresh()->status);
        $this->actingAs($this->admin)->post(route('admissions.enrol', $admission))->assertRedirect();
        $admission->refresh();
        $this->assertSame('enrolled', $admission->status);
        $student = Student::findOrFail($admission->enrolled_student_id);
        $this->assertSame('Naina', $student->first_name);
        $this->assertSame($class->id, $student->class_id);
        $this->assertSame(2, $student->parents()->count());
        $this->actingAs($this->admin)->get('/admissions')->assertOk()->assertSee('Naina');
    }

    public function test_bulk_import_happy_path_and_bad_file_rejection(): void
    {
        Storage::fake('public');
        $csv = "first_name,last_name,gender,date_of_birth,class_name,section_name,phone,email,admission_date\nImported,One,male,2019-06-01,Class 1,A,9811100011,imported@example.com,2026-04-01\nBad,Row,male,not-a-date,Class 1,,9811100012,,2026-04-01\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $csv);
        $response = $this->actingAs($this->admin)->post('/students/import', ['file' => $file]);
        $response->assertRedirect(route('students.index'));
        $this->assertDatabaseHas('students', ['first_name' => 'Imported', 'last_name' => 'One']);
        $this->assertDatabaseMissing('students', ['first_name' => 'Bad']);
        $this->assertNotEmpty(session('import_failures'));

        $bad = UploadedFile::fake()->create('notes.txt', 100, 'text/plain');
        $this->actingAs($this->admin)->post('/students/import', ['file' => $bad])
            ->assertSessionHasErrors('file');
    }

    public function test_student_export_returns_spreadsheet(): void
    {
        $response = $this->actingAs($this->admin)->get('/students/export?format=xlsx');
        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->actingAs($this->admin)->get('/students/import-template')->assertOk();
    }

    public function test_teacher_registration_and_class_assignment(): void
    {
        $dept = \App\Models\Department::firstOrFail();
        $response = $this->actingAs($this->admin)->post('/teachers', [
            'first_name' => 'Vikramjeet',
            'last_name' => 'Rao',
            'designation' => 'Mathematics Teacher',
            'department_id' => $dept->id,
            'employment_type' => 'teaching',
            'qualifications' => 'B.Sc. Mathematics, B.Ed.',
            'experience_years' => 6,
            'joining_date' => '2026-04-01',
            'status' => 'active',
        ]);
        $employee = Employee::where('first_name', 'Vikramjeet')->firstOrFail();
        $response->assertRedirect(route('teachers.show', $employee));
        $this->assertSame('teaching', $employee->employment_type);

        $class = SchoolClass::where('name', 'Class 2')->firstOrFail();
        $subject = Subject::where('code', 'MAT')->firstOrFail();
        $this->actingAs($this->admin)->post(route('teachers.assign.store', $employee), [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'assignment_type' => 'subject',
        ])->assertRedirect(route('teachers.show', $employee));
        $this->assertDatabaseHas('teacher_assignments', [
            'employee_id' => $employee->id, 'class_id' => $class->id, 'subject_id' => $subject->id,
        ]);
    }

    public function test_class_section_and_subject_allocation(): void
    {
        $session = \App\Models\AcademicSession::where('is_current', true)->firstOrFail();
        $response = $this->actingAs($this->admin)->post('/classes', [
            'name' => 'Class 11',
            'numeric_level' => 11,
            'academic_session_id' => $session->id,
            'capacity' => 40,
            'status' => 'active',
        ]);
        // Class 11 already exists in demo seed, so a duplicate name must fail validation.
        $response->assertSessionHasErrors('name');

        $class = SchoolClass::where('name', 'Class 6')->firstOrFail();
        $this->actingAs($this->admin)->post(route('sections.store', $class), [
            'name' => 'C', 'capacity' => 35, 'status' => 'active',
        ])->assertRedirect(route('classes.show', $class));
        $this->assertDatabaseHas('sections', ['class_id' => $class->id, 'name' => 'C']);

        $subject = Subject::where('code', 'HIN')->firstOrFail();
        $this->actingAs($this->admin)->post(route('classes.subjects.store', $class), [
            'subject_id' => $subject->id,
        ])->assertRedirect();
        $this->assertTrue($class->fresh()->subjects->contains($subject->id));
    }

    public function test_session_activation_and_parent_linking(): void
    {
        $this->actingAs($this->admin)->post('/sessions', [
            'name' => '2027-2028', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31', 'status' => 'active',
        ])->assertRedirect(route('sessions.index'));
        $session = \App\Models\AcademicSession::where('name', '2027-2028')->firstOrFail();
        $this->actingAs($this->admin)->post(route('sessions.activate', $session))->assertRedirect();
        $this->assertTrue($session->fresh()->is_current);
        $this->assertSame(1, \App\Models\AcademicSession::where('is_current', true)->count());

        $guardian = ParentGuardian::firstOrFail();
        $diya = Student::where('first_name', 'Diya')->firstOrFail();
        $this->actingAs($this->admin)->post(route('parents.link-child', $guardian), [
            'student_id' => $diya->id, 'relationship' => 'guardian',
        ])->assertRedirect();
        $this->assertTrue($guardian->fresh()->students->contains($diya->id));
    }

    public function test_student_transfer_promote_withdraw(): void
    {
        $student = Student::where('first_name', 'Aarav')->firstOrFail();
        $class2 = SchoolClass::where('name', 'Class 2')->firstOrFail();
        $this->actingAs($this->admin)->post(route('students.transfer', $student), ['class_id' => $class2->id])
            ->assertRedirect();
        $this->assertSame($class2->id, $student->fresh()->class_id);
        $this->actingAs($this->admin)->post(route('students.withdraw', $student))->assertRedirect();
        $this->assertSame('withdrawn', $student->fresh()->status);
        $this->actingAs($this->admin)->post(route('students.promote', $student), ['class_id' => $class2->id])
            ->assertRedirect();
        $this->assertSame('active', $student->fresh()->status);
    }

    public function test_all_new_index_pages_load_for_admin(): void
    {
        $urls = ['/students', '/admissions', '/parents', '/teachers', '/employees', '/classes', '/subjects', '/sessions', '/users', '/roles'];
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk($url);
        }
    }

    public function test_user_activation_toggle_and_role_creation(): void
    {
        $this->actingAs($this->admin)->post(route('users.toggle-status', $this->teacherUser))->assertRedirect();
        $this->assertSame('inactive', $this->teacherUser->fresh()->status);
        $this->actingAs($this->admin)->post(route('users.toggle-status', $this->teacherUser))->assertRedirect();
        $this->assertSame('active', $this->teacherUser->fresh()->status);

        $perm = \App\Models\Permission::where('slug', 'students.view')->firstOrFail();
        $this->actingAs($this->admin)->post('/roles', [
            'name' => 'Test Coordinator', 'level' => 55, 'permissions' => [$perm->id],
        ])->assertRedirect(route('roles.index'));
        $this->assertDatabaseHas('roles', ['name' => 'Test Coordinator']);
    }
}
