<?php

use App\Http\Controllers\AdmissionController;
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

    Route::get('/placeholder/{module}', [PlaceholderController::class, 'show'])->name('placeholder.show');
});
