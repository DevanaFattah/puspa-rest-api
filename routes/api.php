<?php

use App\Http\Controllers\Admin\ProfileController as AdminProfileManagement;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\RescheduleController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\ObservationController as AdminObservationManagement;
use App\Http\Controllers\Admin\UserController as AdminUserManagement;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentManagement;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\SchoolController as AdminSchoolManagement;
use App\Http\Controllers\School\SchoolPortalController;
use App\Http\Controllers\Admin_Assessor\AssessmentController as AdminAssessorAssessmentManagement;
use App\Http\Controllers\Admin_Assessor_Therapist\ObservationController as AdminAssessorTherapistObservationManagement;
use App\Http\Controllers\Assessor\AssessmentController as AssessorAssessmentManagement;
use App\Http\Controllers\Assessor_Therapist\ObservationController as AssessorTherapistObservationManagement;
use App\Http\Controllers\Assessor_Therapist\ProfileController as AssessorTherapistProfileManagement;
use App\Http\Controllers\Assessor_Therapist\DashboardController as AssessorTherapistDashboard;
use App\Http\Controllers\Assessor_Therapist\TherapySessionController as AssessorTherapistTherapySession;
use App\Http\Controllers\Assessor_Therapist\TherapySoapController as AssessorTherapistTherapySoap;
use App\Http\Controllers\Admin_Assessor_Therapist\TherapySoapController as AdminAssessorTherapistTherapySoap;
use App\Http\Controllers\Owner\EmployeeController as OwnerEmployeeManagement;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboard;
use App\Http\Controllers\Owner\SchoolVerificationController as OwnerSchoolVerification;
use App\Http\Controllers\Owner\AdminRoleController as OwnerAdminRoleManagement;
use App\Http\Controllers\Owner_Admin\UserController as OwnerAdminUserManagement;
use App\Http\Controllers\Parent\AssessmentController as ParentAssessmentManagement;
use App\Http\Controllers\Parent\ChildController as ParentChildManagement;
use App\Http\Controllers\Parent\ProfileController as ParentProfileManagement;
use App\Http\Controllers\Parent\DashboardController as ParentDashboard;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/cors-test', function () {
    return response()->json(['message' => 'CORS test successful!']);
});

Route::get('/test-paths', function () {
    return response()->json([
        'public_path' => public_path(),
        'storage_link' => public_path('storage'),
        'real_path' => realpath(public_path('storage')),
        'storage_app_public' => storage_path('app/public'),
        'config_public_root' => config('filesystems.disks.public.root'),
        'symlink_exists' => is_link(public_path('storage')),
        'symlink_target' => is_link(public_path('storage')) ? readlink(public_path('storage')) : null,
        'can_write' => is_writable(storage_path('app/public')),
    ]);
});

Route::get('/clear-cache', function () {
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('optimize:clear');

    config()->offsetUnset('filesystems');

    return response()->json([
        'success' => true,
        'public_path' => public_path(),
        'base_path' => base_path(),
        'storage_path' => public_path('storage'),
        'config_root' => config('filesystems.disks.public.root'),
    ]);
});

Route::post('/registration', [RegistrationController::class, 'store'])
    ->middleware('throttle:api');

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register');;
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:api');

    Route::get('/email-verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:verification'])
        ->name('verification.verify');
    Route::post('/resend-verification/{user}', [VerificationController::class, 'resendNotification'])
        ->name('verification.resend');
    Route::get('/resend-status/{user}', [VerificationController::class, 'checkResendStatus'])
        ->name('verification.status');

    Route::post('/forgot-password', [ResetPasswordController::class, 'forgotPassword'])
        ->middleware('throttle:forgot-password')
        ->name('password.email');
    Route::post('/resend-reset/{email}', [ResetPasswordController::class, 'resendResetLink'])
        ->middleware('throttle:forgot-password')
        ->name('password.resend');
    Route::post('/reset-password', [ResetPasswordController::class, 'resetPassword'])
        ->name('password.reset')
        ->middleware('throttle:reset-password');
});

// ================== ROUTE AUTHENTICATED ==================
Route::middleware('auth:sanctum')->group(function () {
    // ================== GLOBAL ==================
    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->middleware('throttle:logout');
    Route::get('/auth/protected', [AuthController::class, 'protected']);

    Route::put('/profile/update-password', [AuthController::class, 'updatePassword']);

    // ================== NOTIFICATIONS ==================
    Route::prefix('notifications')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index']);
        Route::get('/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll']);
        Route::get('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read']);
        Route::delete('/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy']);
        Route::delete('/', [\App\Http\Controllers\NotificationController::class, 'destroyAll']);
    });


    // ================== ROLE OWNER / MANAGER ==================
    Route::middleware(['role:owner|manager', 'throttle:authenticated'])->group(function () {
        Route::get('/owners/dashboard', [OwnerDashboard::class, 'index']);
        Route::get('/manager/dashboard', [OwnerDashboard::class, 'index']);
        Route::get('/users/{type}/unverified', [OwnerEmployeeManagement::class, 'indexUnverified'])
            ->whereIn('type', ['admin', 'therapist']);
        Route::get('/users/{user}/promote-to-assessor', [OwnerEmployeeManagement::class, 'promoteToAssessor'])
            ->whereUlid('user');
        Route::match(['get', 'post'], '/users/{user}/activate', [OwnerEmployeeManagement::class, 'activateAccount'])
            ->whereUlid('user');
        Route::get('/users/{user}/deactive', [OwnerEmployeeManagement::class, 'deleteAccount'])
            ->whereUlid('user');

        // School Verification & All Schools for Manager / Owner
        Route::get('/owner/schools', [OwnerSchoolVerification::class, 'index']);
        Route::get('/manager/schools', [OwnerSchoolVerification::class, 'index']);
        Route::get('/owner/schools/unverified', [OwnerSchoolVerification::class, 'unverified']);
        Route::get('/manager/schools/unverified', [OwnerSchoolVerification::class, 'unverified']);
        Route::post('/owner/schools/{school}/verify', [OwnerSchoolVerification::class, 'verify'])
            ->whereUlid('school');
        Route::post('/manager/schools/{school}/verify', [OwnerSchoolVerification::class, 'verify'])
            ->whereUlid('school');
        Route::post('/owner/schools/{school}/reject', [OwnerSchoolVerification::class, 'reject'])
            ->whereUlid('school');
        Route::post('/manager/schools/{school}/reject', [OwnerSchoolVerification::class, 'reject'])
            ->whereUlid('school');

        // Admin Roles & Permissions Management (Jenis Admin)
        Route::get('/owner/admin-roles', [OwnerAdminRoleManagement::class, 'index']);
        Route::get('/manager/admin-roles', [OwnerAdminRoleManagement::class, 'index']);
        Route::post('/owner/admin-roles', [OwnerAdminRoleManagement::class, 'store']);
        Route::post('/manager/admin-roles', [OwnerAdminRoleManagement::class, 'store']);
        Route::put('/owner/admin-roles/{role}', [OwnerAdminRoleManagement::class, 'update']);
        Route::put('/manager/admin-roles/{role}', [OwnerAdminRoleManagement::class, 'update']);
        Route::delete('/owner/admin-roles/{role}', [OwnerAdminRoleManagement::class, 'destroy']);
        Route::delete('/manager/admin-roles/{role}', [OwnerAdminRoleManagement::class, 'destroy']);
        Route::get('/owner/admin-roles/{role}/users', [OwnerAdminRoleManagement::class, 'users']);
        Route::get('/manager/admin-roles/{role}/users', [OwnerAdminRoleManagement::class, 'users']);

        // RBAC Management - Khusus Role Owner & Manager yang bisa mengedit hak akses
        Route::put('/roles/permissions', [RolePermissionController::class, 'updatePermission']);
    });

    // ================== ROLE OWNER, MANAGER & ADMIN (WITH PERMISSION CHECKS) ==================
    Route::middleware(['role_or_permission:owner|manager|access_admin', 'throttle:authenticated'])->group(function () {
        Route::middleware('role_or_permission:owner|manager|show_admins')->group(function () {
            Route::get('/admins', [OwnerAdminUserManagement::class, 'indexAdmin']);
            Route::get('/admins/{admin}', [AdminUserManagement::class, 'showAdminDetail'])
                ->whereUlid('admin');
        });

        Route::middleware('role_or_permission:owner|manager|show_therapists')->group(function () {
            Route::get('/therapists/options', [OwnerAdminUserManagement::class, 'therapistOptions']);
            Route::get('/therapists', [OwnerAdminUserManagement::class, 'indexTherapist']);
            Route::get('/therapists/{therapist}', [AdminUserManagement::class, 'showTherapistDetail'])
                ->whereUlid('therapist');
        });

        Route::middleware('role_or_permission:owner|manager|show_children')->group(function () {
            Route::get('/children', [OwnerAdminUserManagement::class, 'indexChild']);
            Route::get('/children/{child}', [AdminUserManagement::class, 'showChild'])
                ->whereUlid('child');
        });

        // School Read Access for Admin & Owner
        Route::middleware('role_or_permission:owner|manager|show_schools')->group(function () {
            Route::get('/schools/options', [AdminSchoolManagement::class, 'options']);
            Route::get('/schools', [AdminSchoolManagement::class, 'index']);
            Route::get('/schools/{school}', [AdminSchoolManagement::class, 'show'])
                ->whereUlid('school');
        });

        // ================== PRESENSI & RESCHEDULE ==================
        Route::middleware('role_or_permission:owner|manager|mark_attendance_qr')->group(function () {
            Route::get('/sessions/today', [AttendanceController::class, 'todaySessions']);
            Route::get('/sessions/rescheduled', [AttendanceController::class, 'rescheduledSessions']);
            Route::get('/sessions/export', [AttendanceController::class, 'export']);
            Route::post('/sessions/qr-scan', [AttendanceController::class, 'scanQrCode']);
            Route::get('/sessions/{session}/qr', [AttendanceController::class, 'getQrCode'])
                ->whereUlid('session');
            Route::post('/sessions/{session}/attendance', [AttendanceController::class, 'markAttendance'])
                ->whereUlid('session');
            Route::put('/sessions/{session}/attendance', [AttendanceController::class, 'updateAttendance'])
                ->whereUlid('session');
            Route::post('/sessions/{session}/reschedule', [RescheduleController::class, 'store'])
                ->whereUlid('session');
        });

        // ================== KEUANGAN / FINANCE ==================
        Route::middleware('role_or_permission:owner|manager|manage_invoices')->group(function () {
            Route::get('/finance/children-guardians', [FinanceController::class, 'childrenWithGuardians']);
            Route::get('/finance/invoices', [FinanceController::class, 'indexInvoices']);
            Route::post('/finance/invoices', [FinanceController::class, 'storeInvoice']);
            Route::put('/finance/invoices/{id}', [FinanceController::class, 'updateInvoice'])->whereUlid('id');
            Route::delete('/finance/invoices/{id}', [FinanceController::class, 'deleteInvoice'])->whereUlid('id');
            Route::post('/finance/invoices/{id}/pay', [FinanceController::class, 'payInvoice'])->whereUlid('id');
            Route::get('/finance/invoices/{id}/refund-attendance', [FinanceController::class, 'attendanceForRefund']);
            Route::post('/finance/invoices/{id}/refund', [FinanceController::class, 'refundInvoice']);
            Route::get('/finance/credits', [FinanceController::class, 'credits']);
            Route::get('/finance/credits/child/{childId}', [FinanceController::class, 'childCredit'])->whereUlid('childId');
            Route::get('/finance/transactions', [FinanceController::class, 'transactions']);
        });
    });

    // ================== SCHEDULES & PERMISSIONS - READ ACCESS ==================
    Route::middleware(['role_or_permission:owner|manager|terapis|asesor|user|access_admin', 'throttle:authenticated'])->group(function () {
        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::get('/schedules/{schedule}', [ScheduleController::class, 'show'])
            ->whereUlid('schedule');
        Route::get('/auth/me/permissions', [RolePermissionController::class, 'myPermissions']);
        Route::get('/roles/matrix', [RolePermissionController::class, 'matrix']);
    });

    // ================== ROLE ADMIN (WITH PERMISSION CHECKS) ==================
    Route::middleware(['role_or_permission:owner|manager|access_admin', 'throttle:authenticated'])->group(function () {
        Route::get('/admins/dashboard/stats', [AdminDashboard::class, 'index']);
        Route::get('/admins/dashboard/today-schedule', [AdminDashboard::class, 'todayTherapySchedule']);
        Route::get('/admins/profile', [AdminProfileManagement::class, 'showProfile']);
        Route::post('/admins/{admin}/profile', [AdminProfileManagement::class, 'updateProfile'])
            ->whereUlid('admin');

        Route::middleware('role_or_permission:owner|manager|add_admin')->post('/admins', [AdminUserManagement::class, 'storeAdmin']);
        Route::middleware('role_or_permission:owner|manager|edit_admin')->put('/admins/{admin}', [AdminUserManagement::class, 'updateAdmin'])
            ->whereUlid('admin');
        Route::middleware('role_or_permission:owner|manager|delete_admin')->delete('/admins/{admin}', [AdminUserManagement::class, 'destroyAdmin'])
            ->whereUlid('admin');

        Route::middleware('role_or_permission:owner|manager|add_therapist')->post('/therapists', [AdminUserManagement::class, 'storeTherapist']);
        Route::middleware('role_or_permission:owner|manager|edit_therapist')->put('/therapists/{therapist}', [AdminUserManagement::class, 'updateTherapist'])
            ->whereUlid('therapist');
        Route::middleware('role_or_permission:owner|manager|delete_therapist')->delete('/therapists/{therapist}', [AdminUserManagement::class, 'destroyTherapist'])
            ->whereUlid('therapist');

        Route::get('/guardians/search', [AdminUserManagement::class, 'searchGuardians']);
        Route::middleware('role_or_permission:owner|manager|show_children')->post('/children', [AdminUserManagement::class, 'storeChild']);
        Route::middleware('role_or_permission:owner|manager|edit_child')->put('/children/{child}', [AdminUserManagement::class, 'updateChild'])
            ->whereUlid('child');
        Route::middleware('role_or_permission:owner|manager|delete_child')->delete('/children/{child}', [AdminUserManagement::class, 'destroyChild'])
            ->whereUlid('child');

        Route::middleware('role_or_permission:owner|manager|show_observations')->group(function () {
            Route::put('/observations/{observation}', [AdminObservationManagement::class, 'updateObservationDate'])
                ->whereNumber('observation');
            Route::put('/observations/{observation}/agreement', [AdminObservationManagement::class, 'assessmentAgreement'])
                ->whereNumber('observation');
            Route::get('/observations/{observation}/therapist-options', [AdminObservationManagement::class, 'therapistOptions'])
                ->whereNumber('observation');
        });

        // ================== SCHOOL MANAGEMENT ==================
        Route::middleware('role_or_permission:owner|manager|add_school')->post('/schools', [AdminSchoolManagement::class, 'store']);
        Route::middleware('role_or_permission:owner|manager|edit_school')->put('/schools/{school}', [AdminSchoolManagement::class, 'update'])
            ->whereUlid('school');
        Route::middleware('role_or_permission:owner|manager|delete_school')->delete('/schools/{school}', [AdminSchoolManagement::class, 'destroy'])
            ->whereUlid('school');

        Route::middleware('role_or_permission:owner|manager|show_assessments')->group(function () {
            Route::get('/assessments/{status}/admin', [AdminAssessmentManagement::class, 'indexAssessments']); // using query filter: date, and search
            Route::get('/assessments/{assessment}', [AdminAssessmentManagement::class, 'showAssessments'])
                ->whereNumber('assessment');
            Route::post('/assessments/{assessment}/send-to-school', [AdminAssessmentManagement::class, 'sendToSchool'])
                ->whereNumber('assessment');
            Route::post('/assessments/{assessment}/report-upload', [AdminAssessorAssessmentManagement::class, 'uploadReportFile'])
                ->whereNumber('assessment');
        });

        // ================== SCHEDULES (JADWAL TERAPI) - WRITE ACCESS ==================
        Route::middleware('role_or_permission:owner|manager|manage_schedules')->group(function () {
            Route::post('/schedules', [ScheduleController::class, 'store']);
            Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])
                ->whereUlid('schedule');
            Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])
                ->whereUlid('schedule');
        });
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])
            ->whereUlid('schedule');
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])
            ->whereUlid('schedule');
    });

    // ================== ROLE ADMIN, THERAPIST, ASSESSOR ==================
    Route::middleware(['role_or_permission:terapis|asesor|access_admin', 'throttle:authenticated'])->group(function () {
        // for status pending using query: search
        // for status scheduled & completed using query: date, search
        Route::get('/observations/{status}', [AdminAssessorTherapistObservationManagement::class, 'indexByStatus']);
        Route::get('/observations/{observation}/detail', [AdminAssessorTherapistObservationManagement::class, 'showDetailByType'])
            ->whereNumber('observation')
            ->whereIn('type', ['scheduled', 'completed', 'question', 'answer']);
        Route::get('/therapy_soaps/{session}', [AdminAssessorTherapistTherapySoap::class, 'show'])
            ->whereUlid('session');
        Route::get('/therapy_soaps/export/filter-options', [AdminAssessorTherapistTherapySoap::class, 'exportFilterOptions']);
        Route::get('/therapy_soaps/preview', [AdminAssessorTherapistTherapySoap::class, 'preview']);
        Route::get('/therapy_soaps/export', [AdminAssessorTherapistTherapySoap::class, 'export']);

        // ================== ROLE THERAPIST & ASSESSOR ==================
        Route::middleware(['role:terapis|asesor', 'throttle:authenticated'])->group(function () {
            Route::get('/asse-thera/dashboard', [AssessorTherapistDashboard::class, 'index']);
            Route::get('/asse-thera/profile', [AssessorTherapistProfileManagement::class, 'showProfile']);
            Route::post('/asse-thera/{therapist}/profile', [AssessorTherapistProfileManagement::class, 'updateProfile'])
                ->whereUlid('therapist');
            Route::get('/asse-thera/upcoming-schedules', [AssessorTherapistDashboard::class, 'upcomingSchedules']);
            Route::post('/observations/{observation}/submit', [AssessorTherapistObservationManagement::class, 'submit'])
                ->whereNumber('observation');

            // ================== THERAPY SESSIONS ==================
            Route::get('/therapy_sessions', [AssessorTherapistTherapySession::class, 'index']);
            Route::get('/therapy_sessions/{session}', [AssessorTherapistTherapySession::class, 'show'])
                ->whereUlid('session');

            // ================== THERAPY SOAPS ==================
            Route::post('/therapy_soaps', [AssessorTherapistTherapySoap::class, 'store']);
        });

        // ================== ROLE ASSESSOR & ADMIN ==================
        Route::middleware(['role_or_permission:asesor|access_admin', 'throttle:authenticated'])->group(function () {
            Route::prefix('assessments')->group(function () {
                Route::patch('/{assessment}', [AdminAssessmentManagement::class, 'updateAssessmentDate'])
                    ->whereNumber('assessment');
                Route::get('/{assessment}/therapist-options', [AdminAssessmentManagement::class, 'therapistOptions'])
                    ->whereNumber('assessment');
                Route::get('/{assessment}/detail', [AdminAssessorAssessmentManagement::class, 'showDetailScheduled'])
                    ->whereNumber('assessment');
                Route::get('/{assessment}/answer/{type}', [AdminAssessorAssessmentManagement::class, 'indexAnswersAssessment'])
                    ->whereNumber('assessment')
                    ->whereIn('type', [
                        'paedagog_assessor',
                        'wicara_assessor',
                        'fisio_assessor',
                        'okupasi_assessor',
                        'umum_parent',
                        'wicara_parent',
                        'paedagog_parent',
                        'okupasi_parent',
                        'fisio_parent'
                    ]);
            });
        });

        // ================== ROLE ASSESSOR ==================
        Route::middleware(['role:asesor', 'throttle:authenticated'])->group(function () {
            Route::prefix('assessments')->group(function () {
                Route::get('/{status}', [AssessorAssessmentManagement::class, 'indexAssessmentsByType'])
                    ->whereIn('status', ['scheduled', 'completed']); // using query filter: date, and search
                Route::get('/{type}/question', [AssessorAssessmentManagement::class, 'indexAssessorQuestionsByType'])
                    ->whereIn('type', [
                        'paedagog',
                        'wicara_oral',
                        'wicara_bahasa',
                        'fisio',
                        'okupasi',
                        'parent_general',
                        'parent_wicara',
                        'parent_paedagog',
                        'parent_okupasi',
                        'parent_fisio'
                    ]);
                Route::get('/{status}/parent', [AssessorAssessmentManagement::class, 'indexParentsAssessment'])
                    ->whereIn('status', ['completed', 'pending']); // with query filter: date, search
                Route::post('/{assessment}/submit/{type}', [AssessorAssessmentManagement::class, 'storeAssessorAssessment'])
                    ->whereNumber('assessment')
                    ->whereIn('type', [
                        'paedagog_assessor',
                        'wicara_assessor',
                        'fisio_assessor',
                        'okupasi_assessor'
                    ]);
            });
        });
    });

    // ================== ROLE ORANG TUA / USER ==================
    Route::middleware(['verified', 'role:user', 'throttle:authenticated'])->prefix('my')->group(function () {
        Route::prefix('dashboard')->group(function () {
            Route::get('/stats', [ParentDashboard::class, 'index']);
            Route::get('/chart', [ParentDashboard::class, 'chartData']);
            Route::get('/upcoming-schedules', [ParentDashboard::class, 'upcomingSchedules']);
            Route::get('/today-therapy-sessions', [ParentDashboard::class, 'todayTherapySessions']);
            Route::get('/therapy-history', [ParentDashboard::class, 'therapyHistory']);
        });
        Route::get('/therapy-history', [ParentDashboard::class, 'therapyHistory']);

        Route::get('/profile', [ParentProfileManagement::class, 'showProfile']);
        Route::post('/profile/{guardian}', [ParentProfileManagement::class, 'updateProfile'])
            ->whereUlid('guardian');

        Route::get('/children', [ParentChildManagement::class, 'indexChildren']);
        Route::get('/children/{child}', [ParentChildManagement::class, 'showChild'])
            ->whereUlid('child');
        Route::delete('/children/{child}', [ParentChildManagement::class, 'destroyChild'])
            ->whereUlid('child');
        Route::put('/children/{child}', [ParentChildManagement::class, 'updateChild'])
            ->whereUlid('child');
        Route::post('/children', [ParentChildManagement::class, 'storeChild']);

        // Untuk menyimpan data lengkap ortu Ayah, Ibu, & Wali (Termasuk di Data Umum)
        Route::put('/identity', [ParentAssessmentManagement::class, 'updateFamilyData']);

        // Untuk menampilkan asasmen terjadwal milik anak
        Route::get('/assessments', [ParentAssessmentManagement::class, 'indexChildrenAssessment']);

        Route::prefix('assessments')->group(function () {
            Route::get('/{type}/question', [ParentAssessmentManagement::class, 'indexParentQuestionsByType'])
                ->whereIn('type', [
                    'parent_general',
                    'parent_wicara',
                    'parent_paedagog',
                    'parent_okupasi',
                    'parent_fisio'
                ]);
            Route::post('/{assessment}/submit/{type}', [ParentAssessmentManagement::class, 'storeParentAssessment'])
                ->whereNumber('assessment')
                ->whereIn('type', [
                    'umum_parent',
                    'wicara_parent',
                    'paedagog_parent',
                    'okupasi_parent',
                    'fisio_parent'
                ]);
            Route::get('/{assessment}/answer/{type}', [ParentAssessmentManagement::class, 'indexAnswersAssessment'])
                ->whereNumber('assessment')
                ->whereIn('type', [
                    'umum_parent',
                    'wicara_parent',
                    'paedagog_parent',
                    'okupasi_parent',
                    'fisio_parent'
                ]);
            Route::get('/{assessment}/report-download', [ParentAssessmentManagement::class, 'downloadReportFile'])
                ->whereNumber('assessment')
                ->name('parent.assessment.report.download');
            Route::get('/{assessment}', [ParentAssessmentManagement::class, 'show'])
                ->whereNumber('assessment');
        });
    });
    // ================== ROLE ADMIN & ORANG TUA / USER ==================
    Route::middleware(['verified', 'role_or_permission:user|access_admin', 'throttle:authenticated'])->group(function () {
        // ================== SCHEDULES (JADWAL TERAPI) ==================
        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::get('/schedules/{schedule}', [ScheduleController::class, 'show'])
            ->whereUlid('schedule');
    });

    // ================== ROLE SEKOLAH (DEDICATED PORTAL) ==================
    Route::middleware(['verified', 'role:sekolah', 'throttle:authenticated'])->prefix('school')->group(function () {
        Route::get('/dashboard', [SchoolPortalController::class, 'dashboard']);
        Route::get('/profile', [SchoolPortalController::class, 'profile']);
        Route::put('/profile', [SchoolPortalController::class, 'updateProfile']);
        Route::get('/students', [SchoolPortalController::class, 'indexStudents']);
        Route::get('/students/{child}', [SchoolPortalController::class, 'showStudent'])
            ->whereUlid('child');
        Route::get('/students/{child}/assessment-report', [SchoolPortalController::class, 'downloadAssessmentReport'])
            ->whereUlid('child');
        Route::get('/assessments/{child}/report-download', [SchoolPortalController::class, 'downloadAssessmentReport'])
            ->whereUlid('child');
    });
});
