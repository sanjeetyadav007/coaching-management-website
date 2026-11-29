<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AttendanceRecord;
use App\Models\BehaviourRecord;
use App\Models\Employee;
use App\Models\Homework;
use App\Models\Period;
use App\Models\Classroom;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\QrService;
use App\Services\TimetableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase3Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $teacherUser;

    protected User $parentUser;

    protected User $studentUser;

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
    }

    private function sectionA(): Section
    {
        $class = SchoolClass::where('name', 'Class 1')->firstOrFail();
        return Section::where('class_id', $class->id)->where('name', 'A')->firstOrFail();
    }

    private function aarav(): Student
    {
        return Student::where('first_name', 'Aarav')->firstOrFail();
    }

    private function diya(): Student
    {
        return Student::where('first_name', 'Diya')->firstOrFail();
    }

    private function period(string $name = 'Period 1'): Period
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        return Period::firstOrCreate(
            ['school_id' => $this->admin->school_id, 'academic_session_id' => $session->id, 'name' => $name],
            ['start_time' => '08:00', 'end_time' => '08:45', 'type' => 'lecture', 'sort_order' => 1]
        );
    }

    private function room(): Classroom
    {
        return Classroom::firstOrCreate(['school_id' => $this->admin->school_id, 'name' => 'Room A-101'],
            ['room_no' => 'A-101', 'capacity' => 40, 'status' => 'active']);
    }

    private function priya(): Employee
    {
        return Employee::where('first_name', 'Priya')->firstOrFail();
    }

    private function english(): Subject
    {
        return Subject::where('code', 'ENG')->firstOrFail();
    }

    public function test_timetable_conflict_blocks_double_booked_teacher_and_room(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $section = $this->sectionA();
        $other = Section::where('class_id', SchoolClass::where('name', 'Class 1')->first()->id)->where('name', 'B')->firstOrFail();
        $base = ['school_id' => $this->admin->school_id, 'academic_session_id' => $session->id,
            'section_id' => $section->id, 'class_id' => $section->class_id, 'day_of_week' => 2,
            'period_id' => $this->period()->id, 'subject_id' => $this->english()->id,
            'teacher_id' => $this->priya()->id, 'classroom_id' => $this->room()->id, 'status' => 'published'];
        TimetableEntry::create($base);

        // Same teacher, different section/room -> conflict.
        $conflicts = TimetableService::conflicts(array_merge($base, ['section_id' => $other->id, 'classroom_id' => null]));
        $this->assertNotEmpty($conflicts);
        $this->assertStringContainsString('Teacher', implode(' ', $conflicts));

        // Same room, different teacher -> conflict.
        $otherTeacher = Employee::where('employment_type', 'teaching')->where('id', '!=', $this->priya()->id)->first();
        $this->assertNotNull($otherTeacher);
        $conflicts = TimetableService::conflicts(array_merge($base, ['section_id' => $other->id, 'teacher_id' => $otherTeacher->id]));
        $this->assertNotEmpty($conflicts);
        $this->assertStringContainsString('Classroom', implode(' ', $conflicts));

        // HTTP: creating the double-booked entry is rejected.
        $response = $this->actingAs($this->admin)->post('/timetable/entries', [
            'section_id' => $other->id, 'day_of_week' => 2, 'period_id' => $this->period()->id,
            'subject_id' => $this->english()->id, 'teacher_id' => $this->priya()->id, 'status' => 'draft',
        ]);
        $response->assertSessionHasErrors('conflict');
        $this->assertEquals(1, TimetableEntry::where('teacher_id', $this->priya()->id)->where('day_of_week', 2)->count());
    }

    public function test_attendance_marking_and_percentage_maths(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $section = $this->sectionA();
        $aarav = $this->aarav();
        AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $aarav->id)->delete();
        $response = $this->actingAs($this->teacherUser)->post('/attendance', [
            'section_id' => $section->id, 'date' => now()->toDateString(),
            'attendance' => [$aarav->id => ['status' => 'present', 'arrival_time' => '08:05']],
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('attendance_records', [
            'attendable_id' => $aarav->id, 'status' => 'present', 'method' => 'manual',
        ]);

        // 4 present + 1 half-day + 1 absent = 4.5 / 6 = 75%.
        $dates = [now()->subDays(5), now()->subDays(4), now()->subDays(3), now()->subDays(2), now()->subDays(1)];
        $statuses = ['present', 'present', 'present', 'half_day', 'absent'];
        foreach ($dates as $i => $d) {
            AttendanceRecord::create(['school_id' => $aarav->school_id, 'academic_session_id' => $session->id,
                'attendable_type' => Student::class, 'attendable_id' => $aarav->id, 'date' => $d->toDateString(),
                'status' => $statuses[$i], 'method' => 'manual']);
        }
        $stats = AttendanceService::percentage($aarav, $session->id);
        $this->assertEquals(6, $stats['total']);
        $this->assertEquals(75.0, $stats['percentage']);
    }

    public function test_qr_checkin_resolves_student_from_id_card_payload(): void
    {
        $aarav = $this->aarav();
        $payload = QrService::studentPayload($aarav);
        $response = $this->actingAs($this->teacherUser)->post('/attendance/qr', ['qr_payload' => $payload]);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('attendance_records', [
            'attendable_id' => $aarav->id, 'status' => 'present', 'method' => 'qr',
        ]);

        $bad = $this->actingAs($this->teacherUser)->post('/attendance/qr', ['qr_payload' => 'SCHOOLOS:STUDENT:STU-9999-9999|X|Nobody']);
        $bad->assertSessionHasErrors('qr_payload');
    }

    public function test_attendance_correction_approval_flow(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $aarav = $this->aarav();
        $record = AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $aarav->id)
            ->whereDate('date', now()->subDay()->toDateString())->firstOrFail();
        $record->update(['status' => 'absent']);

        $this->actingAs($this->teacherUser)->post('/attendance/corrections', [
            'attendance_record_id' => $record->id, 'requested_status' => 'present', 'reason' => 'Marked wrong by mistake.',
        ])->assertRedirect();
        $correction = \App\Models\AttendanceCorrection::where('attendance_record_id', $record->id)->firstOrFail();
        $this->assertEquals('pending', $correction->status);
        $this->assertEquals('absent', $record->fresh()->status);

        $this->actingAs($this->admin)->post("/attendance/corrections/{$correction->id}/review", ['status' => 'approved'])
            ->assertRedirect();
        $this->assertEquals('approved', $correction->fresh()->status);
        $this->assertEquals('present', $record->fresh()->status);
    }

    public function test_attendance_lock_blocks_marking(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $section = $this->sectionA();
        $aarav = $this->aarav();
        AttendanceRecord::where('attendable_type', Student::class)->where('attendable_id', $aarav->id)
            ->whereDate('date', now()->toDateString())->delete();
        \App\Models\AttendanceLock::create(['school_id' => $aarav->school_id, 'academic_session_id' => $session->id,
            'section_id' => $section->id, 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString(),
            'locked_by' => $this->admin->id]);
        $response = $this->actingAs($this->teacherUser)->post('/attendance', [
            'section_id' => $section->id, 'date' => now()->toDateString(),
            'attendance' => [$aarav->id => ['status' => 'present']],
        ]);
        $response->assertSessionHasErrors('attendance');
        $this->assertDatabaseMissing('attendance_records', ['attendable_id' => $aarav->id, 'date' => now()->toDateString()]);
    }

    public function test_homework_submit_grade_and_parent_visibility(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $section = $this->sectionA();
        $homework = Homework::create(['school_id' => $this->admin->school_id, 'academic_session_id' => $session->id,
            'subject_id' => $this->english()->id, 'class_id' => $section->class_id, 'section_id' => $section->id,
            'teacher_id' => $this->priya()->id, 'title' => 'Test homework', 'assigned_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(), 'max_marks' => 10, 'status' => 'active']);

        // Student submits.
        $this->actingAs($this->studentUser)->post("/homework/{$homework->id}/submit", ['answer_text' => 'A B C D'])
            ->assertRedirect();
        $submission = \App\Models\HomeworkSubmission::where('homework_id', $homework->id)
            ->where('student_id', $this->aarav()->id)->firstOrFail();
        $this->assertEquals('submitted', $submission->status);

        // Teacher grades.
        $this->actingAs($this->teacherUser)->post("/homework/submissions/{$submission->id}/grade", ['marks' => 9, 'feedback' => 'Good work.'])
            ->assertRedirect();
        $this->assertEquals('graded', $submission->fresh()->status);
        $this->assertEquals(9, $submission->fresh()->marks);

        // Parent sees the linked child's homework, not other classes' homework.
        $other = Homework::create(['school_id' => $this->admin->school_id, 'academic_session_id' => $session->id,
            'subject_id' => $this->english()->id, 'class_id' => SchoolClass::where('name', 'Class 12')->first()->id,
            'title' => 'Class 12 homework', 'assigned_date' => now()->toDateString(),
            'due_date' => now()->addWeek()->toDateString(), 'status' => 'active']);
        $list = $this->actingAs($this->parentUser)->get('/homework');
        $list->assertOk()->assertSee('Test homework')->assertDontSee('Class 12 homework');
        $this->actingAs($this->parentUser)->get("/homework/{$other->id}")->assertForbidden();
    }

    public function test_discipline_restricted_note_visibility(): void
    {
        $session = AcademicSession::where('is_current', true)->firstOrFail();
        $aarav = $this->aarav();
        $record = BehaviourRecord::create(['school_id' => $aarav->school_id, 'academic_session_id' => $session->id,
            'student_id' => $aarav->id, 'reported_by' => $this->admin->id, 'type' => 'incident', 'category' => 'Test',
            'incident_date' => now()->toDateString(), 'description' => 'Test incident', 'severity' => 'low', 'status' => 'open',
            'is_restricted' => true, 'restricted_note' => 'SECRET-NOTE-123']);

        // Teacher (not senior staff) sees the record but not the note content.
        $this->actingAs($this->teacherUser)->get("/discipline/{$record->id}")->assertOk()->assertDontSee('SECRET-NOTE-123');
        // Admin (discipline.manage) sees it.
        $this->actingAs($this->admin)->get("/discipline/{$record->id}")->assertOk()->assertSee('SECRET-NOTE-123');
    }

    public function test_session_rollover_preserves_history(): void
    {
        $from = AcademicSession::where('is_current', true)->firstOrFail();
        $to = AcademicSession::create(['school_id' => $from->school_id, 'name' => '2027-2028',
            'start_date' => '2027-04-01', 'end_date' => '2028-03-31', 'status' => 'active']);
        $class1 = SchoolClass::where('name', 'Class 1')->firstOrFail();
        $class2 = SchoolClass::where('name', 'Class 2')->firstOrFail();
        $aarav = $this->aarav();
        $oldClass = $aarav->class_id;
        $oldSession = $aarav->academic_session_id;

        $response = $this->actingAs($this->admin)->post('/rollover', [
            'from_session_id' => $from->id, 'to_session_id' => $to->id,
            'mapping' => [$class1->id => $class2->id],
        ]);
        $response->assertRedirect();

        // History row preserves the old class/session.
        $history = \App\Models\StudentAcademicHistory::where('student_id', $aarav->id)
            ->where('academic_session_id', $oldSession)->firstOrFail();
        $this->assertEquals($oldClass, $history->class_id);
        $this->assertEquals('promoted', $history->result);
        // Student moved on.
        $this->assertEquals($class2->id, $aarav->fresh()->class_id);
        $this->assertEquals($to->id, $aarav->fresh()->academic_session_id);
        // Second run for the same pair is refused.
        $this->actingAs($this->admin)->post('/rollover', [
            'from_session_id' => $from->id, 'to_session_id' => $to->id,
            'mapping' => [$class1->id => $class2->id],
        ])->assertSessionHasErrors('rollover');
    }

    public function test_student_self_view_via_user_link(): void
    {
        // Linked student sees only their own record.
        $list = $this->actingAs($this->studentUser)->get('/students');
        $list->assertOk()->assertSee('Aarav')->assertDontSee('Diya');
        $this->actingAs($this->studentUser)->get('/students/'.$this->aarav()->id)->assertOk();
        $this->actingAs($this->studentUser)->get('/students/'.$this->diya()->id)->assertForbidden();
    }

    public function test_phase3_pages_load_for_admin(): void
    {
        foreach (['/academics', '/academics/groups', '/academics/syllabus', '/academics/lesson-plans',
            '/academics/diaries', '/academics/calendar', '/academics/progress', '/timetable',
            '/timetable/periods', '/timetable/classrooms', '/timetable/substitutes', '/timetable/my',
            '/attendance', '/attendance/analytics', '/attendance/qr', '/attendance/corrections',
            '/attendance/locks', '/attendance/biometric', '/homework', '/discipline', '/rollover'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk($url);
        }
    }

    public function test_parent_cannot_mark_attendance_for_unassigned_section(): void
    {
        $this->actingAs($this->parentUser)->post('/attendance', [
            'section_id' => $this->sectionA()->id, 'date' => now()->toDateString(),
            'attendance' => [$this->aarav()->id => ['status' => 'present']],
        ])->assertForbidden();
    }
}
