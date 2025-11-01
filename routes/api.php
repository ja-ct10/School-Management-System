<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;

use Illuminate\Support\Facades\Log;


// Common Controllers
use App\Http\Controllers\{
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


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware(['web', 'auth', 'verified', 'check_profile'])->group(function () {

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
                Route::get('/enrollments-monthly', [ClientDashboardsController::class, 'getEnrollmentsBarChart'])->name('enrollments_monthly');
                Route::get('/enrollments-new-re-enrollees', [ClientDashboardsController::class, 'getEnrollmentsPieChart'])->name('enrollments_pie');
                Route::get('/payment-status', [ClientDashboardsController::class, 'getPaymentStatus'])->name('payment_status');
                Route::get('/grade-level-bar-chart', [ClientDashboardsController::class, 'getGradeLevelBarChart'])->name('grade_level_bar');
            });

            // Parents
            Route::prefix('parents')->name('parents.')->group(function () {
                Route::post('/load-item', [ClientParentsController::class, 'loadItem']);
                Route::post('/load-items', [ClientParentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientParentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientParentsController::class, 'deleteData']);
                Route::post('/min-data', [ClientParentsController::class, 'minData']);

                Route::post('/options', [ClientParentsController::class, 'selectOptions']);
            });

            // Users
            Route::prefix('users')->name('users.')->group(function () {
                Route::post('/load-item', [ClientUsersController::class, 'loadItem']);
                Route::post('/load-items', [ClientUsersController::class, 'loadItems']);
                Route::post('/save-data', [ClientUsersController::class, 'saveData']);
                Route::post('/delete-data', [ClientUsersController::class, 'deleteData']);
                Route::post('/min-data', [ClientUsersController::class, 'minData']);
            });
            // Students
            Route::prefix('students')->name('students.')->group(function () {
                Route::post('/load-item', [ClientStudentsController::class, 'loadItem']);
                Route::post('/load-items', [ClientStudentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientStudentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientStudentsController::class, 'deleteData']);
                Route::post('/min-data', [ClientStudentsController::class, 'minData']);
                Route::get('/{id}/latest-enrollment', [ClientStudentsController::class, 'getLatestEnrollment']);

                Route::post('/options', [ClientStudentsController::class, 'selectOptions']);
            });
            // Fees
            Route::prefix('fees')->name('fees.')->group(function () {
                Route::post('/load-item', [ClientFeesController::class, 'loadItem']);
                Route::post('/load-items', [ClientFeesController::class, 'loadItems']);
                Route::post('/save-data', [ClientFeesController::class, 'saveData']);
                Route::post('/delete-data', [ClientFeesController::class, 'deleteData']);
                Route::post('/min-data', [ClientFeesController::class, 'minData']);

                // Fees & dropdown options
                Route::post('/student', [ClientFeesController::class, 'student']);
                Route::post('/parent', [ClientFeesController::class, 'parent']);
                Route::post('/options', [ClientFeesController::class, 'selectOptions2']);
                Route::post('/options-all', [ClientFeesController::class, 'selectOptions2']);
            });

            // Enrollments
            Route::prefix('enrollments')->name('enrollments.')->group(function () {
                Route::post('/load-item', [ClientEnrollmentsController::class, 'loadItem']);
                Route::post('/load-items', [ClientEnrollmentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientEnrollmentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientEnrollmentsController::class, 'deleteData']);
                Route::post('/min-data', [ClientEnrollmentsController::class, 'minData']);

                Route::post('/document/upload', [ClientEnrollmentsController::class, 'uploadDocument']);
                Route::delete('/document/{id}', [ClientEnrollmentsController::class, 'deleteDocument']);
            });

            // Payments
            Route::prefix('payments')->name('payments.')->group(function () {
                Route::post('/load-item', [ClientPaymentsController::class, 'loadItem']);
                Route::post('/load-items', [ClientPaymentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientPaymentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientPaymentsController::class, 'deleteData']);
                Route::post('/min-data', [ClientPaymentsController::class, 'minData']);
            });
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
                Route::get('/enrollments-monthly', [ParentDashboardsController::class, 'getEnrollmentsBarChart'])->name('enrollments_monthly');
                Route::get('/enrollments-new-re-enrollees', [ParentDashboardsController::class, 'getEnrollmentsPieChart'])->name('enrollments_pie');
                Route::get('/payment-status', [ParentDashboardsController::class, 'getPaymentStatus'])->name('payment_status');
                Route::get('/grade-level-bar-chart', [ParentDashboardsController::class, 'getGradeLevelBarChart'])->name('grade_level_bar');
            });

            Route::prefix('students')->name('students.')->group(function () {
                Route::post('/load-item', [ParentStudentsController::class, 'loadItem']);
                Route::post('/load-items', [ParentStudentsController::class, 'loadItems']);
                Route::post('/save-data', [ParentStudentsController::class, 'saveData']);
                Route::post('/delete-data', [ParentStudentsController::class, 'deleteData']);
                Route::post('/min-data', [ParentStudentsController::class, 'minData']);
                Route::get('/{id}/latest-enrollment', [ParentStudentsController::class, 'getLatestEnrollment']);

                Route::post('/options', [ParentStudentsController::class, 'selectOptions']);
            });

            // Parents
            Route::prefix('parents')->name('parents.')->group(function () {
                Route::post('/options', [ClientParentsController::class, 'selectOptions']);
            });

            // Enrollments
            Route::prefix('enrollments')->name('enrollments.')->group(function () {
                Route::post('/load-item', [ParentEnrollmentsController::class, 'loadItem']);
                Route::post('/load-items', [ParentEnrollmentsController::class, 'loadItems']);
                Route::post('/save-data', [ParentEnrollmentsController::class, 'saveData']);
                Route::post('/delete-data', [ParentEnrollmentsController::class, 'deleteData']);
                Route::post('/min-data', [ParentEnrollmentsController::class, 'minData']);
            });

            Route::prefix('payments')->name('payments.')->group(function () {
                Route::post('/load-item', [ParentPaymentsController::class, 'loadItem']);
                Route::post('/load-items', [ParentPaymentsController::class, 'loadItems']);
                Route::post('/save-data', [ParentPaymentsController::class, 'saveData']);
                Route::post('/delete-data', [ParentPaymentsController::class, 'deleteData']);
                Route::post('/min-data', [ParentPaymentsController::class, 'minData']);
            });

            // Fees
            Route::prefix('fees')->name('fees.')->group(function () {
                // Fees & dropdown options
                Route::post('/student', [ClientFeesController::class, 'student']);
                Route::post('/parent', [ClientFeesController::class, 'parent']);
                Route::post('/options', [ClientFeesController::class, 'selectOptions2']);
                Route::post('/options-all', [ClientFeesController::class, 'selectOptions2']);
            });
        });

    /*
    |--------------------------------------------------------------------------
    | SHARED / ACCOUNT / UTILITIES
    |--------------------------------------------------------------------------
    */
    Route::post('/change-password', [ClientUsersController::class, 'changePassword'])->name('change.password');
    Route::post('/update-user-account', [ClientUsersController::class, 'updateUserAccount']);

    Route::post('/activate', [StandardController::class, 'activate']);
    Route::post('/lists', [StandardController::class, 'lists']);
});
