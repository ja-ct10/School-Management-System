<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Common Controllers
use App\Http\Controllers\{
    DashboardsController,
    UsersController,
    StandardController,
    ParentsController,
    StudentsController,
    FeesController,
    EnrollmentsController
};

// Client Admin Controllers
use App\Http\Controllers\ClientAdmin\{
    DashboardsController as ClientDashboardsController,
    ParentsController as ClientParentsController,
    UsersController as ClientUsersController,
    StudentsController as ClientStudentsController,
    FeesController as ClientFeesController,
    EnrollmentsController as ClientEnrollmentsController,
    PaymentsController as ClientPaymentsController
};

// Parent Controllers
use App\Http\Controllers\ParentUser\{
    DashboardsController as ParentDashboardsController,
    ParentsController as ParentParentsController,
    UsersController as ParentUsersController,
    StudentsController as ParentStudentsController,
    FeesController as ParentFeesController,
    EnrollmentsController as ParentEnrollmentsController,
    PaymentsController as ParentPaymentsController
};

// ------------------------------------------------------------
// Authentication Routes
// ------------------------------------------------------------
Auth::routes(['verify' => true]);

// Parent Registration Route
Route::get('/parent/register', function () {
    return view('auth.parent-registration');
})->name('parent.register');

// Email Verification Routes
Route::get('/verify-email/{token}', [App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])->name('parent.verification.verify');
Route::post('/parent/resend-verification', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])->middleware('throttle:3,15')->name('parent.verification.resend');

Route::get('/', fn() => redirect()->route('login'));

// ------------------------------------------------------------
// Protected Routes (Auth + Verified + Profile Complete)
// ------------------------------------------------------------
Route::middleware(['auth', 'verified', 'check_profile'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD (Shared)
    |--------------------------------------------------------------------------
    */
    /* Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardsController::class, 'index'])->name('dashboard');
        Route::get('/enrollments-monthly', [DashboardsController::class, 'getEnrollmentsBarChart'])->name('dashboard.enrollments_monthly');
        Route::get('/enrollments-new-re-enrollees', [DashboardsController::class, 'getEnrollmentsPieChart'])->name('dashboard.enrollments_pie');
        Route::get('/payment-status', [DashboardsController::class, 'getPaymentStatus'])->name('dashboard.payment_status');
        Route::get('/grade-level-bar-chart', [DashboardsController::class, 'getGradeLevelBarChart'])->name('dashboard.grade_level_bar');
    }); */

    /*
    |--------------------------------------------------------------------------
    | CLIENT ADMIN ROUTES
    |--------------------------------------------------------------------------
    */
    Route::prefix('client-admin')
        ->middleware('super_admin') // optional if using role-based access
        ->name('client-admin.')
        ->group(function () {

            Route::prefix('dashboard')->name('dashboard.')->group(function () {
                Route::get('/', [ClientDashboardsController::class, 'index'])->name('index');
                Route::get('/enrollments-monthly', [ClientDashboardsController::class, 'getEnrollmentsBarChart'])->name('enrollments_monthly');
                Route::get('/enrollments-new-re-enrollees', [ClientDashboardsController::class, 'getEnrollmentsPieChart'])->name('enrollments_pie');
                Route::get('/payment-status', [ClientDashboardsController::class, 'getPaymentStatus'])->name('payment_status');
                Route::get('/grade-level-bar-chart', [ClientDashboardsController::class, 'getGradeLevelBarChart'])->name('grade_level_bar');
            });

            // Parents
            Route::get('/parents', [ClientParentsController::class, 'index'])->name('client.parents.index');
            Route::post('/PARENT-load-item', [ClientParentsController::class, 'loadItem']);
            Route::post('/PARENT-load-items', [ClientParentsController::class, 'loadItems']);
            Route::post('/PARENT-save-data', [ClientParentsController::class, 'saveData']);
            Route::post('/PARENT-delete-data', [ClientParentsController::class, 'deleteData']);
            Route::post('/PARENT-min-data', [ClientParentsController::class, 'minData']);

            // Users
            Route::get('/users', [ClientUsersController::class, 'index'])->name('client.users.index');
            Route::post('/USER-load-item', [ClientUsersController::class, 'loadItem']);
            Route::post('/USER-load-items', [ClientUsersController::class, 'loadItems']);
            Route::post('/USER-save-data', [ClientUsersController::class, 'saveData']);
            Route::post('/USER-delete-data', [ClientUsersController::class, 'deleteData']);
            Route::post('/USER-min-data', [ClientUsersController::class, 'minData']);

            // Students
            Route::get('/students', [ClientStudentsController::class, 'index'])->name('client.students.index');
            Route::post('/STUDENT-load-item', [ClientStudentsController::class, 'loadItem']);
            Route::post('/STUDENT-load-items', [ClientStudentsController::class, 'loadItems']);
            Route::post('/STUDENT-save-data', [ClientStudentsController::class, 'saveData']);
            Route::post('/STUDENT-delete-data', [ClientStudentsController::class, 'deleteData']);
            Route::post('/STUDENT-min-data', [ClientStudentsController::class, 'minData']);
            Route::get('/students/{id}/latest-enrollment', [ClientStudentsController::class, 'getLatestEnrollment']);

            // Fees
            Route::get('/fees', [ClientFeesController::class, 'index'])->name('client.fees.index');
            Route::post('/FEE-load-item', [ClientFeesController::class, 'loadItem']);
            Route::post('/FEE-load-items', [ClientFeesController::class, 'loadItems']);
            Route::post('/FEE-save-data', [ClientFeesController::class, 'saveData']);
            Route::post('/FEE-delete-data', [ClientFeesController::class, 'deleteData']);
            Route::post('/FEE-min-data', [ClientFeesController::class, 'minData']);

            // Fees & dropdown options
            Route::post('/FEES-student', [ClientFeesController::class, 'student']);
            Route::post('/FEES-parent', [ClientFeesController::class, 'parent']);
            Route::post('/FEES-options', [ClientFeesController::class, 'selectOptions2']);
            Route::post('/FEES-options-all', [ClientFeesController::class, 'selectOptions2']);

            // Enrollments
            Route::get('/enrollments', [ClientEnrollmentsController::class, 'index'])->name('client.enrollments.index');
            Route::post('/ENROLLMENT-load-item', [ClientEnrollmentsController::class, 'loadItem']);
            Route::post('/ENROLLMENT-load-items', [ClientEnrollmentsController::class, 'loadItems']);
            Route::post('/ENROLLMENT-save-data', [ClientEnrollmentsController::class, 'saveData']);
            Route::post('/ENROLLMENT-delete-data', [ClientEnrollmentsController::class, 'deleteData']);
            Route::post('/ENROLLMENT-min-data', [ClientEnrollmentsController::class, 'minData']);

            // Payments
            Route::get('/payments', [ClientPaymentsController::class, 'index'])->name('client.payments.index');
            Route::post('/PAYMENT-load-item', [ClientPaymentsController::class, 'loadItem']);
            Route::post('/PAYMENT-load-items', [ClientPaymentsController::class, 'loadItems']);
            Route::post('/PAYMENT-save-data', [ClientPaymentsController::class, 'saveData']);
            Route::post('/PAYMENT-delete-data', [ClientPaymentsController::class, 'deleteData']);
            Route::post('/PAYMENT-min-data', [ClientPaymentsController::class, 'minData']);

            // Home (Announcements)
            Route::get('/home', function () {
                return view('client-admin.home');
            })->name('home.index');
        });

    /*
    |--------------------------------------------------------------------------
    | PARENT ROUTES
    |--------------------------------------------------------------------------
    */
    Route::prefix('parent')
        ->middleware('parent_only')
        ->name('parent.')
        ->group(function () {

            Route::prefix('dashboard')->name('dashboard.')->group(function () {
                Route::get('/', [ParentDashboardsController::class, 'index'])->name('index');
                Route::get('/enrollments-monthly', [ParentDashboardsController::class, 'getEnrollmentsBarChart'])->name('enrollments_monthly');
                Route::get('/enrollments-new-re-enrollees', [ParentDashboardsController::class, 'getEnrollmentsPieChart'])->name('enrollments_pie');
                Route::get('/payment-status', [ParentDashboardsController::class, 'getPaymentStatus'])->name('payment_status');
                Route::get('/grade-level-bar-chart', [ParentDashboardsController::class, 'getGradeLevelBarChart'])->name('grade_level_bar');
            });

            Route::prefix('students')->name('students.')->group(function () {
                // Students
                Route::get('/', [ParentStudentsController::class, 'index'])->name('students.index');
                Route::post('/STUDENT-load-item', [ParentStudentsController::class, 'loadItem']);
                Route::post('/STUDENT-load-items', [ParentStudentsController::class, 'loadItems']);
                Route::post('/STUDENT-save-data', [ParentStudentsController::class, 'saveData']);
                Route::post('/STUDENT-delete-data', [ParentStudentsController::class, 'deleteData']);
                Route::post('/STUDENT-min-data', [ParentStudentsController::class, 'minData']);
            });

            // Enrollments
            Route::get('/enrollments', [ParentEnrollmentsController::class, 'index'])->name('enrollments.index');
            Route::post('/ENROLLMENT-load-item', [ParentEnrollmentsController::class, 'loadItem']);
            Route::post('/ENROLLMENT-load-items', [ParentEnrollmentsController::class, 'loadItems']);
            Route::post('/ENROLLMENT-save-data', [ParentEnrollmentsController::class, 'saveData']);
            Route::post('/ENROLLMENT-delete-data', [ParentEnrollmentsController::class, 'deleteData']);
            Route::post('/ENROLLMENT-min-data', [ParentEnrollmentsController::class, 'minData']);

            // Payments
            Route::get('/payments', [ParentPaymentsController::class, 'index'])->name('payments.index');
            Route::post('/PAYMENT-load-item', [ParentPaymentsController::class, 'loadItem']);
            Route::post('/PAYMENT-load-items', [ParentPaymentsController::class, 'loadItems']);
            Route::post('/PAYMENT-save-data', [ParentPaymentsController::class, 'saveData']);
            Route::post('/PAYMENT-delete-data', [ParentPaymentsController::class, 'deleteData']);
            Route::post('/PAYMENT-min-data', [ParentPaymentsController::class, 'minData']);

            // Home (Announcements)
            Route::get('/home', function () {
                return view('parent.home');
            })->name('home.index');
        });

    /*
    |--------------------------------------------------------------------------
    | SHARED / ACCOUNT / UTILITIES
    |--------------------------------------------------------------------------
    */
    Route::get('/enrollments/{enrollment}', [ParentEnrollmentsController::class, 'loadDetailedItem'])->name('enrollments.show');
    Route::post('/enrollments/document/upload', [ParentEnrollmentsController::class, 'uploadDocument']);
    Route::delete('/enrollments/document/{id}', [ParentEnrollmentsController::class, 'deleteDocument']);
    Route::get('/user_account', [UsersController::class, 'getUserAccount']);
    Route::post('/change-password', [UsersController::class, 'changePassword'])->name('change.password');
    Route::post('/update-user-account', [UsersController::class, 'updateUserAccount']);

    Route::get('/logout', [StandardController::class, 'logout']);
    Route::post('/activate', [StandardController::class, 'activate']);
    Route::post('/lists', [StandardController::class, 'lists']);


    Route::post('/STUDENT-options', [ClientStudentsController::class, 'selectOptions']);
    Route::post('/PARENT-options', [ClientParentsController::class, 'selectOptions']);
});

// ------------------------------------------------------------
// LOCAL TESTING ROUTE
// ------------------------------------------------------------
if (env('APP_ENV') !== 'production') {
    Route::get('/test-database', function () {
        try {
            DB::connection()->getPdo();
            return 'Connected to the database!';
        } catch (\Exception $e) {
            return 'Database connection failed: ' . $e->getMessage();
        }
    });
}
