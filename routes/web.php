<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\AcademicsController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DisciplineController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\RolloverController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PlaceholderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Razorpay webhook: public, signature-verified inside the controller.
// CSRF does not apply (Razorpay cannot send a CSRF token).
Route::post('/razorpay/webhook', [RazorpayController::class, 'webhook'])
    ->name('razorpay.webhook')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\EnsurePasswordChanged::class,
    ]);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1');
    Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [AuthController::class, 'verifyMfaChallenge'])->name('mfa.challenge.verify')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');
    Route::get('/api/v1/dashboard', [DashboardController::class, 'api'])->name('api.dashboard')->middleware('permission:dashboard.view');

    // --- Account security (every signed-in user) ---
    Route::get('/security/sessions', [AuthController::class, 'sessions'])->name('security.sessions');
    Route::delete('/security/sessions/{id}', [AuthController::class, 'revokeSession'])->name('security.sessions.revoke');
    Route::post('/security/sessions/revoke-others', [AuthController::class, 'revokeOtherSessions'])->name('security.sessions.revoke-others');
    Route::get('/security/login-history', [AuthController::class, 'loginHistory'])->name('security.login-history');
    Route::get('/security/mfa', [AuthController::class, 'showMfa'])->name('security.mfa');
    Route::post('/security/mfa/setup', [AuthController::class, 'setupMfa'])->name('security.mfa.setup');
    Route::post('/security/mfa/confirm', [AuthController::class, 'confirmMfa'])->name('security.mfa.confirm');
    Route::post('/security/mfa/disable', [AuthController::class, 'disableMfa'])->name('security.mfa.disable');
    Route::get('/security/password', [AuthController::class, 'showChangePassword'])->name('security.password');
    Route::put('/security/password', [AuthController::class, 'changePassword'])->name('security.password.update');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');

    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/design-system', function () {
        return view('design-system.index');
    })->name('design-system');

    // --- Users & roles ---
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users.edit')->group(function () {
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // --- Students ---
    Route::get('/students/import', [StudentController::class, 'showImport'])->name('students.import')->middleware('permission:students.create');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import.store')->middleware('permission:students.create');
    Route::get('/students/import-template', [StudentController::class, 'template'])->name('students.template')->middleware('permission:students.create');
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export')->middleware('permission:students.export');
    Route::middleware('permission:students.create')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    });
Route::middleware('permission:students.view')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.id-card');
        Route::get('/students/{student}/documents/{document}/download', [StudentController::class, 'downloadDocument'])->name('students.documents.download');
    });
    Route::middleware('permission:students.edit')->group(function () {
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->name('students.withdraw');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::post('/students/{student}/alumni', [StudentController::class, 'makeAlumni'])->name('students.alumni');
        Route::post('/students/{student}/documents', [StudentController::class, 'storeDocument'])->name('students.documents.store');
        Route::delete('/students/{student}/documents/{document}', [StudentController::class, 'destroyDocument'])->name('students.documents.destroy');
    });
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy')->middleware('permission:students.delete');

    // --- Admissions ---
    Route::middleware('permission:admissions.create')->group(function () {
        Route::get('/admissions/create', [AdmissionController::class, 'create'])->name('admissions.create');
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
    });
Route::middleware('permission:admissions.view')->group(function () {
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
        Route::get('/admissions/{admission}', [AdmissionController::class, 'show'])->name('admissions.show');
    });
    Route::middleware('permission:admissions.edit')->group(function () {
        Route::get('/admissions/{admission}/edit', [AdmissionController::class, 'edit'])->name('admissions.edit');
        Route::put('/admissions/{admission}', [AdmissionController::class, 'update'])->name('admissions.update');
        Route::post('/admissions/{admission}/follow-ups', [AdmissionController::class, 'storeFollowUp'])->name('admissions.follow-ups.store');
        Route::post('/admissions/{admission}/status', [AdmissionController::class, 'setStatus'])->name('admissions.status');
        Route::post('/admissions/{admission}/assess', [AdmissionController::class, 'assess'])->name('admissions.assess');
        Route::delete('/admissions/{admission}', [AdmissionController::class, 'destroy'])->name('admissions.destroy');
    });
    Route::middleware('permission:admissions.approve')->group(function () {
        Route::post('/admissions/{admission}/approve', [AdmissionController::class, 'approve'])->name('admissions.approve');
        Route::post('/admissions/{admission}/enrol', [AdmissionController::class, 'enrol'])->name('admissions.enrol');
    });

    // --- Parents ---
    Route::middleware('permission:parents.create')->group(function () {
        Route::get('/parents/create', [ParentController::class, 'create'])->name('parents.create');
        Route::post('/parents', [ParentController::class, 'store'])->name('parents.store');
    });
Route::middleware('permission:parents.view')->group(function () {
        Route::get('/parents', [ParentController::class, 'index'])->name('parents.index');
        Route::get('/parents/{parent}', [ParentController::class, 'show'])->name('parents.show');
    });
    Route::middleware('permission:parents.edit')->group(function () {
        Route::get('/parents/{parent}/edit', [ParentController::class, 'edit'])->name('parents.edit');
        Route::put('/parents/{parent}', [ParentController::class, 'update'])->name('parents.update');
        Route::post('/parents/{parent}/link-child', [ParentController::class, 'linkChild'])->name('parents.link-child');
        Route::delete('/parents/{parent}/children/{student}', [ParentController::class, 'unlinkChild'])->name('parents.unlink-child');
    });
    Route::delete('/parents/{parent}', [ParentController::class, 'destroy'])->name('parents.destroy')->middleware('permission:parents.delete');

    // --- Teachers ---
    Route::middleware('permission:teachers.create')->group(function () {
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
    });
Route::middleware('permission:teachers.view')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{employee}', [TeacherController::class, 'show'])->name('teachers.show');
    });
    Route::middleware('permission:teachers.edit')->group(function () {
        Route::get('/teachers/{employee}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{employee}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::get('/teachers/{employee}/assign', [TeacherController::class, 'assignForm'])->name('teachers.assign');
        Route::post('/teachers/{employee}/assign', [TeacherController::class, 'assign'])->name('teachers.assign.store');
        Route::delete('/teachers/{employee}/assignments/{assignment}', [TeacherController::class, 'unassign'])->name('teachers.unassign');
    });
    Route::delete('/teachers/{employee}', [TeacherController::class, 'destroy'])->name('teachers.destroy')->middleware('permission:teachers.delete');

    // --- Employees ---
    Route::middleware('permission:employees.create')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    });
Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    });
    Route::middleware('permission:employees.edit')->group(function () {
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    });
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy')->middleware('permission:employees.delete');

    // --- Classes, sections, subjects, sessions ---
    Route::middleware('permission:classes.create')->group(function () {
        Route::get('/classes/create', [ClassController::class, 'create'])->name('classes.create');
        Route::post('/classes', [ClassController::class, 'store'])->name('classes.store');
    });
Route::middleware('permission:classes.view')->group(function () {
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/{class}', [ClassController::class, 'show'])->name('classes.show');
    });
    Route::middleware('permission:classes.edit')->group(function () {
        Route::get('/classes/{class}/edit', [ClassController::class, 'edit'])->name('classes.edit');
        Route::put('/classes/{class}', [ClassController::class, 'update'])->name('classes.update');
        Route::post('/classes/{class}/subjects', [ClassController::class, 'allocateSubject'])->name('classes.subjects.store');
        Route::delete('/classes/{class}/subjects/{subject}', [ClassController::class, 'removeSubject'])->name('classes.subjects.destroy');
        Route::get('/classes/{class}/sections/create', [SectionController::class, 'create'])->name('sections.create');
        Route::post('/classes/{class}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::get('/classes/{class}/sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
        Route::put('/classes/{class}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/classes/{class}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    });
    Route::delete('/classes/{class}', [ClassController::class, 'destroy'])->name('classes.destroy')->middleware('permission:classes.delete');

    Route::middleware('permission:subjects.create')->group(function () {
        Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    });
Route::middleware('permission:subjects.view')->group(function () {
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    });
    Route::middleware('permission:subjects.edit')->group(function () {
        Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    });
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy')->middleware('permission:subjects.delete');

    Route::middleware('permission:sessions.create')->group(function () {
        Route::get('/sessions/create', [SessionController::class, 'create'])->name('sessions.create');
        Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
    });
Route::middleware('permission:sessions.view')->group(function () {
        Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
    });
    Route::middleware('permission:sessions.edit')->group(function () {
        Route::get('/sessions/{session}/edit', [SessionController::class, 'edit'])->name('sessions.edit');
        Route::put('/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update');
    });
    Route::middleware('permission:sessions.manage')->group(function () {
        Route::post('/sessions/{session}/activate', [SessionController::class, 'activate'])->name('sessions.activate');
        Route::post('/sessions/{session}/close', [SessionController::class, 'close'])->name('sessions.close');
    });
    Route::delete('/sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy')->middleware('permission:sessions.delete');


    // --- Phase 3: Academics ---
    Route::middleware('permission:academics.view')->group(function () {
        Route::get('/academics', [AcademicsController::class, 'index'])->name('academics.index');
        Route::get('/academics/groups', [AcademicsController::class, 'groups'])->name('academics.groups');
        Route::get('/academics/syllabus', [AcademicsController::class, 'syllabus'])->name('academics.syllabus');
        Route::get('/academics/objectives', [AcademicsController::class, 'objectives'])->name('academics.objectives');
        Route::get('/academics/lesson-plans', [AcademicsController::class, 'lessonPlans'])->name('academics.lesson-plans');
        Route::get('/academics/diaries', [AcademicsController::class, 'diaries'])->name('academics.diaries');
        Route::get('/academics/calendar', [AcademicsController::class, 'calendar'])->name('academics.calendar');
        Route::get('/academics/progress', [AcademicsController::class, 'progress'])->name('academics.progress');
    });
    Route::middleware('permission:academics.create')->group(function () {
        Route::get('/academics/groups/create', [AcademicsController::class, 'groupForm'])->name('academics.groups.create');
        Route::post('/academics/groups', [AcademicsController::class, 'groupStore'])->name('academics.groups.store');
        Route::get('/academics/chapters/create', [AcademicsController::class, 'chapterForm'])->name('academics.chapters.create');
        Route::post('/academics/chapters', [AcademicsController::class, 'chapterStore'])->name('academics.chapters.store');
        Route::post('/academics/objectives', [AcademicsController::class, 'objectiveStore'])->name('academics.objectives.store');
        Route::get('/academics/lesson-plans/create', [AcademicsController::class, 'lessonPlanForm'])->name('academics.lesson-plans.create');
        Route::post('/academics/lesson-plans', [AcademicsController::class, 'lessonPlanStore'])->name('academics.lesson-plans.store');
        Route::get('/academics/diaries/create', [AcademicsController::class, 'diaryForm'])->name('academics.diaries.create');
        Route::post('/academics/diaries', [AcademicsController::class, 'diaryStore'])->name('academics.diaries.store');
        Route::post('/academics/holidays', [AcademicsController::class, 'holidayStore'])->name('academics.holidays.store');
        Route::post('/academics/progress', [AcademicsController::class, 'progressStore'])->name('academics.progress.store');
    });
    Route::middleware('permission:academics.edit')->group(function () {
        Route::get('/academics/groups/{group}/edit', [AcademicsController::class, 'groupForm'])->name('academics.groups.edit');
        Route::put('/academics/groups/{group}', [AcademicsController::class, 'groupUpdate'])->name('academics.groups.update');
        Route::get('/academics/chapters/{chapter}/edit', [AcademicsController::class, 'chapterForm'])->name('academics.chapters.edit');
        Route::put('/academics/chapters/{chapter}', [AcademicsController::class, 'chapterUpdate'])->name('academics.chapters.update');
        Route::get('/academics/lesson-plans/{plan}/edit', [AcademicsController::class, 'lessonPlanForm'])->name('academics.lesson-plans.edit');
        Route::put('/academics/lesson-plans/{plan}', [AcademicsController::class, 'lessonPlanUpdate'])->name('academics.lesson-plans.update');
        Route::get('/academics/diaries/{diary}/edit', [AcademicsController::class, 'diaryForm'])->name('academics.diaries.edit');
        Route::put('/academics/diaries/{diary}', [AcademicsController::class, 'diaryUpdate'])->name('academics.diaries.update');
    });
    Route::middleware('permission:academics.approve')->group(function () {
        Route::post('/academics/lesson-plans/{plan}/status', [AcademicsController::class, 'lessonPlanStatus'])->name('academics.lesson-plans.status');
    });
    Route::middleware('permission:academics.delete')->group(function () {
        Route::delete('/academics/groups/{group}', [AcademicsController::class, 'groupDestroy'])->name('academics.groups.destroy');
        Route::delete('/academics/chapters/{chapter}', [AcademicsController::class, 'chapterDestroy'])->name('academics.chapters.destroy');
        Route::delete('/academics/objectives/{objective}', [AcademicsController::class, 'objectiveDestroy'])->name('academics.objectives.destroy');
        Route::delete('/academics/lesson-plans/{plan}', [AcademicsController::class, 'lessonPlanDestroy'])->name('academics.lesson-plans.destroy');
        Route::delete('/academics/diaries/{diary}', [AcademicsController::class, 'diaryDestroy'])->name('academics.diaries.destroy');
        Route::delete('/academics/holidays/{holiday}', [AcademicsController::class, 'holidayDestroy'])->name('academics.holidays.destroy');
    });

    // --- Phase 3: Timetable ---
    Route::middleware('permission:timetable.view')->group(function () {
        Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('/timetable/my', [TimetableController::class, 'myTimetable'])->name('timetable.my');
        Route::get('/timetable/printable', [TimetableController::class, 'printable'])->name('timetable.printable');
        Route::get('/timetable/periods', [TimetableController::class, 'periods'])->name('timetable.periods');
        Route::get('/timetable/classrooms', [TimetableController::class, 'classrooms'])->name('timetable.classrooms');
        Route::get('/timetable/substitutes', [TimetableController::class, 'substitutes'])->name('timetable.substitutes');
    });
    Route::middleware('permission:timetable.create')->group(function () {
        Route::get('/timetable/entries/create', [TimetableController::class, 'entryForm'])->name('timetable.entries.create');
        Route::post('/timetable/entries', [TimetableController::class, 'entryStore'])->name('timetable.entries.store');
        Route::post('/timetable/periods', [TimetableController::class, 'periodStore'])->name('timetable.periods.store');
        Route::post('/timetable/classrooms', [TimetableController::class, 'classroomStore'])->name('timetable.classrooms.store');
        Route::post('/timetable/substitutes', [TimetableController::class, 'substituteStore'])->name('timetable.substitutes.store');
    });
    Route::middleware('permission:timetable.edit')->group(function () {
        Route::get('/timetable/entries/{entry}/edit', [TimetableController::class, 'entryForm'])->name('timetable.entries.edit');
        Route::put('/timetable/entries/{entry}', [TimetableController::class, 'entryUpdate'])->name('timetable.entries.update');
        Route::post('/timetable/substitutes/{substitute}/status', [TimetableController::class, 'substituteStatus'])->name('timetable.substitutes.status');
    });
    Route::middleware('permission:timetable.manage')->group(function () {
        Route::post('/timetable/publish', [TimetableController::class, 'publish'])->name('timetable.publish');
    });
    Route::middleware('permission:timetable.delete')->group(function () {
        Route::delete('/timetable/entries/{entry}', [TimetableController::class, 'entryDestroy'])->name('timetable.entries.destroy');
        Route::delete('/timetable/periods/{period}', [TimetableController::class, 'periodDestroy'])->name('timetable.periods.destroy');
        Route::delete('/timetable/classrooms/{room}', [TimetableController::class, 'classroomDestroy'])->name('timetable.classrooms.destroy');
    });

    // --- Phase 3: Attendance ---
    Route::middleware('permission:attendance.view')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/analytics', [AttendanceController::class, 'analytics'])->name('attendance.analytics');
        Route::get('/attendance/student/{student}', [AttendanceController::class, 'student'])->name('attendance.student');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::get('/attendance/qr', [AttendanceController::class, 'qrForm'])->name('attendance.qr');
        Route::get('/attendance/corrections', [AttendanceController::class, 'corrections'])->name('attendance.corrections');
        Route::get('/attendance/locks', [AttendanceController::class, 'locks'])->name('attendance.locks');
        Route::get('/attendance/biometric', [AttendanceController::class, 'biometric'])->name('attendance.biometric');
    });
    Route::middleware('permission:attendance.create')->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/qr', [AttendanceController::class, 'qrStore'])->name('attendance.qr.store');
        Route::post('/attendance/corrections', [AttendanceController::class, 'correctionStore'])->name('attendance.corrections.store');
        Route::post('/attendance/biometric/consents', [AttendanceController::class, 'consentStore'])->name('attendance.biometric.consents.store');
    });
    Route::middleware('permission:attendance.approve')->group(function () {
        Route::post('/attendance/corrections/{correction}/review', [AttendanceController::class, 'correctionReview'])->name('attendance.corrections.review');
    });
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::post('/attendance/locks', [AttendanceController::class, 'lockStore'])->name('attendance.locks.store');
        Route::delete('/attendance/locks/{lock}', [AttendanceController::class, 'lockDestroy'])->name('attendance.locks.destroy');
        Route::post('/attendance/biometric/settings', [AttendanceController::class, 'biometricSettings'])->name('attendance.biometric.settings');
    });

    // --- Phase 3: Homework ---
    Route::middleware('permission:homework.view')->group(function () {
        Route::get('/homework', [HomeworkController::class, 'index'])->name('homework.index');
        Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->name('homework.show');
        Route::get('/homework/{homework}/attachment', [HomeworkController::class, 'downloadAttachment'])->name('homework.attachment.download');
        Route::get('/homework/submissions/{submission}/attachment', [HomeworkController::class, 'downloadSubmission'])->name('homework.submission.download');
    });
    Route::middleware('permission:homework.create')->group(function () {
        Route::get('/homework-create', [HomeworkController::class, 'create'])->name('homework.create');
        Route::post('/homework', [HomeworkController::class, 'store'])->name('homework.store');
    });
    Route::middleware('permission:homework.edit')->group(function () {
        Route::get('/homework/{homework}/edit', [HomeworkController::class, 'edit'])->name('homework.edit');
        Route::put('/homework/{homework}', [HomeworkController::class, 'update'])->name('homework.update');
        Route::post('/homework/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->name('homework.grade');
    });
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->name('homework.destroy')->middleware('permission:homework.delete');
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->name('homework.submit')->middleware('permission:homework.create');

    // --- Phase 3: Discipline ---
    Route::middleware('permission:discipline.view')->group(function () {
        Route::get('/discipline', [DisciplineController::class, 'index'])->name('discipline.index');
        Route::get('/discipline/{record}', [DisciplineController::class, 'show'])->name('discipline.show');
    });
    Route::middleware('permission:discipline.create')->group(function () {
        Route::get('/discipline-create', [DisciplineController::class, 'create'])->name('discipline.create');
        Route::post('/discipline', [DisciplineController::class, 'store'])->name('discipline.store');
    });
    Route::middleware('permission:discipline.edit')->group(function () {
        Route::put('/discipline/{record}', [DisciplineController::class, 'update'])->name('discipline.update');
        Route::post('/discipline/{record}/status', [DisciplineController::class, 'setStatus'])->name('discipline.status');
        Route::post('/discipline/{record}/notify-parent', [DisciplineController::class, 'notifyParent'])->name('discipline.notify');
        Route::post('/discipline/{record}/follow-ups', [DisciplineController::class, 'followUpStore'])->name('discipline.follow-ups.store');
        Route::post('/discipline/follow-ups/{followUp}/done', [DisciplineController::class, 'followUpDone'])->name('discipline.follow-ups.done');
        Route::post('/discipline/{record}/counselling', [DisciplineController::class, 'counsellingStore'])->name('discipline.counselling.store');
    });

    // --- Phase 3: Session rollover ---
    Route::middleware('permission:sessions.manage')->group(function () {
        Route::get('/rollover', [RolloverController::class, 'index'])->name('rollover.index');
        Route::get('/rollover/create', [RolloverController::class, 'create'])->name('rollover.create');
        Route::post('/rollover', [RolloverController::class, 'store'])->name('rollover.store');
        Route::get('/rollover/{run}', [RolloverController::class, 'show'])->name('rollover.show');
    });

    // --- Phase 4: Fees & Finance ---
    // Literal /create routes register BEFORE /{id} show routes (route order matters).
    Route::middleware('permission:fees.create')->group(function () {
        Route::get('/fees/structures/create', [FeeController::class, 'structureForm'])->name('fees.structures.create');
        Route::get('/fees/payments/create', [FeeController::class, 'paymentForm'])->name('fees.payments.create');
        Route::get('/fees/generate', [FeeController::class, 'generateForm'])->name('fees.generate.form');
    });
    Route::middleware('permission:fees.view')->group(function () {
        Route::get('/fees', [FeeController::class, 'dashboard'])->name('fees.dashboard');
        Route::get('/fees/heads', [FeeController::class, 'heads'])->name('fees.heads.index');
        Route::get('/fees/structures', [FeeController::class, 'structures'])->name('fees.structures.index');
        Route::get('/fees/demands', [FeeController::class, 'demands'])->name('fees.demands.index');
        Route::get('/fees/demands/{demand}', [FeeController::class, 'demandShow'])->name('fees.demands.show');
        Route::get('/fees/payments', [FeeController::class, 'payments'])->name('fees.payments.index');
        Route::get('/fees/payments/{payment}', [FeeController::class, 'paymentShow'])->name('fees.payments.show');
        Route::get('/fees/payments/{payment}/receipt.pdf', [FeeController::class, 'receiptPdf'])->name('fees.payments.receipt-pdf');
        Route::get('/fees/payments/{payment}/receipt', [FeeController::class, 'receiptPrint'])->name('fees.payments.receipt-print');
        Route::get('/fees/ledger/{student}', [FeeController::class, 'ledger'])->name('fees.ledger');
        Route::get('/fees/concessions', [FeeController::class, 'concessions'])->name('fees.concessions.index');
        Route::get('/fees/refunds', [FeeController::class, 'refunds'])->name('fees.refunds.index');
        Route::get('/fees/reports', [FeeController::class, 'reports'])->name('fees.reports.index');
        Route::get('/fees/parent-portal', [FeeController::class, 'parentPortal'])->name('fees.parent-portal');
        Route::get('/fees/razorpay/reconciliation', [RazorpayController::class, 'reconciliation'])->name('razorpay.reconciliation');
    });
    Route::middleware('permission:fees.create')->group(function () {
        Route::post('/fees/structures', [FeeController::class, 'structureStore'])->name('fees.structures.store');
        Route::post('/fees/payments', [FeeController::class, 'paymentStore'])->name('fees.payments.store');
        Route::post('/fees/concessions', [FeeController::class, 'concessionStore'])->name('fees.concessions.store');
        Route::post('/fees/generate', [FeeController::class, 'generate'])->name('fees.generate');
    });
    Route::middleware('permission:fees.edit')->group(function () {
        Route::post('/fees/heads', [FeeController::class, 'headStore'])->name('fees.heads.store');
        Route::put('/fees/heads/{head}', [FeeController::class, 'headUpdate'])->name('fees.heads.update');
        Route::get('/fees/structures/{structure}/edit', [FeeController::class, 'structureForm'])->name('fees.structures.edit');
        Route::put('/fees/structures/{structure}', [FeeController::class, 'structureUpdate'])->name('fees.structures.update');
        Route::post('/fees/demands/{demand}/waive', [FeeController::class, 'demandWaive'])->name('fees.demands.waive');
        Route::post('/fees/demands/{demand}/cancel', [FeeController::class, 'demandCancel'])->name('fees.demands.cancel');
        Route::post('/fees/payments/{payment}/verify', [FeeController::class, 'paymentVerify'])->name('fees.payments.verify');
        Route::post('/fees/payments/{payment}/cancel', [FeeController::class, 'paymentCancel'])->name('fees.payments.cancel');
        Route::post('/fees/payments/{payment}/refunds', [FeeController::class, 'refundStore'])->name('fees.refunds.store');
        Route::post('/fees/late-fees/apply', [FeeController::class, 'applyLateFees'])->name('fees.late-fees.apply');
        Route::post('/fees/reminders', [FeeController::class, 'sendReminders'])->name('fees.reminders');
    });
    Route::middleware('permission:fees.approve')->group(function () {
        Route::post('/fees/concessions/{concession}/approve', [FeeController::class, 'concessionApprove'])->name('fees.concessions.approve');
        Route::post('/fees/concessions/{concession}/reject', [FeeController::class, 'concessionReject'])->name('fees.concessions.reject');
        Route::post('/fees/refunds/{refund}/process', [FeeController::class, 'refundProcess'])->name('fees.refunds.process');
    });
    Route::middleware('permission:fees.delete')->group(function () {
        Route::delete('/fees/heads/{head}', [FeeController::class, 'headDestroy'])->name('fees.heads.destroy');
        Route::delete('/fees/structures/{structure}', [FeeController::class, 'structureDestroy'])->name('fees.structures.destroy');
    });
    Route::middleware('permission:fees.view')->group(function () {
        Route::post('/fees/razorpay/orders', [RazorpayController::class, 'createOrder'])->name('razorpay.orders.store');
        Route::post('/fees/razorpay/callback', [RazorpayController::class, 'callback'])->name('razorpay.callback');
    });
    Route::middleware('permission:fees.manage')->group(function () {
        Route::get('/fees/razorpay/settings', [RazorpayController::class, 'settings'])->name('razorpay.settings');
        Route::put('/fees/razorpay/settings', [RazorpayController::class, 'settingsUpdate'])->name('razorpay.settings.update');
    });

    // --- Phase 4: Accounting ---
    Route::middleware('permission:accounting.create')->group(function () {
        Route::get('/accounting/journals/create', [AccountingController::class, 'journalForm'])->name('accounting.journals.create');
    });
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('/accounting', [AccountingController::class, 'dashboard'])->name('accounting.dashboard');
        Route::get('/accounting/accounts', [AccountingController::class, 'accounts'])->name('accounting.accounts.index');
        Route::get('/accounting/journals', [AccountingController::class, 'journals'])->name('accounting.journals.index');
        Route::get('/accounting/journals/{entry}', [AccountingController::class, 'journalShow'])->name('accounting.journals.show');
        Route::get('/accounting/ledger', [AccountingController::class, 'generalLedger'])->name('accounting.ledger');
        Route::get('/accounting/ledger/{account}', [AccountingController::class, 'generalLedger'])->name('accounting.ledger.account');
        Route::get('/accounting/trial-balance', [AccountingController::class, 'trialBalance'])->name('accounting.trial-balance');
        Route::get('/accounting/profit-loss', [AccountingController::class, 'profitLoss'])->name('accounting.profit-loss');
        Route::get('/accounting/balance-sheet', [AccountingController::class, 'balanceSheet'])->name('accounting.balance-sheet');
        Route::get('/accounting/cash-flow', [AccountingController::class, 'cashFlow'])->name('accounting.cash-flow');
        Route::get('/accounting/reconciliations', [AccountingController::class, 'reconciliations'])->name('accounting.reconciliations.index');
    });
    Route::middleware('permission:accounting.create')->group(function () {
        Route::post('/accounting/accounts', [AccountingController::class, 'accountStore'])->name('accounting.accounts.store');
        Route::post('/accounting/journals', [AccountingController::class, 'journalStore'])->name('accounting.journals.store');
        Route::post('/accounting/reconciliations', [AccountingController::class, 'reconciliationStore'])->name('accounting.reconciliations.store');
    });
    Route::middleware('permission:accounting.edit')->group(function () {
        Route::put('/accounting/accounts/{account}', [AccountingController::class, 'accountUpdate'])->name('accounting.accounts.update');
    });

    // --- Phase 4: Expenses ---
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');
        Route::get('/expenses/{expense}/attachment', [ExpenseController::class, 'downloadAttachment'])->name('expenses.attachment.download');
    });
    Route::middleware('permission:accounting.create')->group(function () {
        Route::get('/expenses-create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    });
    Route::middleware('permission:accounting.approve')->group(function () {
        Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
        Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    });
    Route::middleware('permission:accounting.edit')->group(function () {
        Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('expenses.pay');
    });

    Route::get('/placeholder/{module}', [PlaceholderController::class, 'show'])->name('placeholder.show');
});
