<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Common Controllers
use App\Http\Controllers\{
    UsersController,
    StandardController
};

// Client Admin Controllers
use App\Http\Controllers\ClientAdmin\{
    DashboardsController as ClientDashboardsController,
    ParentsController as ClientParentsController,
    UsersController as ClientUsersController,
    StudentsController as ClientStudentsController,
    FeesController as ClientFeesController,
    EnrollmentsController as ClientEnrollmentsController,
    PaymentsController as ClientPaymentsController,
    HomeController as ClientHomeController
};

// Parent Controllers
use App\Http\Controllers\ParentUser\{
    DashboardsController as ParentDashboardsController,
    ParentsController as ParentParentsController,
    UsersController as ParentUsersController,
    StudentsController as ParentStudentsController,
    FeesController as ParentFeesController,
    EnrollmentsController as ParentEnrollmentsController,
    PaymentsController as ParentPaymentsController,
    HomeController as ParentHomeController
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
Route::get('/verify-email/{token}', [App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])->middleware('signed')->name('parent.verification.verify');
Route::post('/parent/resend-verification', [App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])->name('parent.verification.resend');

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

            // Home
            Route::get('/home', [ClientHomeController::class, 'index'])->name('home.index');


            // Dashboard
            Route::get('/dashboard', [ClientDashboardsController::class, 'index'])->name('dashboard.index');

            

            // Parents
            Route::get('/parents', [ClientParentsController::class, 'index'])->name('parents.index');

            // Users
            Route::get('/users', [ClientUsersController::class, 'index'])->name('users.index');

            // Students
            Route::get('/students', [ClientStudentsController::class, 'index'])->name('students.index');
            Route::post('/STUDENT-load-item', [ClientStudentsController::class, 'loadItem']);

            // Fees
            Route::get('/fees', [ClientFeesController::class, 'index'])->name('fees.index');

            // Enrollments
            Route::get('/enrollments', [ClientEnrollmentsController::class, 'index'])->name('enrollments.index');

            // Payments
            Route::get('/payments', [ClientPaymentsController::class, 'index'])->name('client.payments.index');
            Route::post('/PAYMENT-load-item', [ClientPaymentsController::class, 'loadItem']);
            Route::post('/PAYMENT-load-items', [ClientPaymentsController::class, 'loadItems']);
            Route::post('/PAYMENT-save-data', [ClientPaymentsController::class, 'saveData']);
            Route::post('/PAYMENT-delete-data', [ClientPaymentsController::class, 'deleteData']);
            Route::post('/PAYMENT-min-data', [ClientPaymentsController::class, 'minData']);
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

            // Home --> Parent Home Page  xx
            Route::get('/home', [ParentHomeController::class, 'index'])->name('home.index');


            // Dashboard
            Route::get('/dashboard', [ParentDashboardsController::class, 'index'])->name('dashboard.index');

            // Students
            Route::get('/students', [ParentStudentsController::class, 'index'])->name('students.index');

            // Enrollments
            Route::get('/enrollments', [ParentEnrollmentsController::class, 'index'])->name('enrollments.index');

            // Payments
            Route::get('/payments', [ParentPaymentsController::class, 'index'])->name('payments.index');
            Route::post('/PAYMENT-load-item', [ParentPaymentsController::class, 'loadItem']);
            Route::post('/PAYMENT-load-items', [ParentPaymentsController::class, 'loadItems']);
            Route::post('/PAYMENT-save-data', [ParentPaymentsController::class, 'saveData']);
            Route::post('/PAYMENT-delete-data', [ParentPaymentsController::class, 'deleteData']);
            Route::post('/PAYMENT-min-data', [ParentPaymentsController::class, 'minData']);
        });

    /*
    |--------------------------------------------------------------------------
    | SHARED / ACCOUNT / UTILITIES
    |--------------------------------------------------------------------------
    */
    Route::get('/user_account', [UsersController::class, 'getUserAccount']);
    Route::post('/change-password', [UsersController::class, 'changePassword'])->name('change.password');
    Route::post('/update-user-account', [UsersController::class, 'updateUserAccount']);

    Route::get('/logout', [StandardController::class, 'logout']);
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
