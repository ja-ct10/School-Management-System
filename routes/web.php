<?php

use App\Http\Controllers\DashboardsController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UsersController;
use App\Http\Controllers\StandardController;

use App\Http\Controllers\ParentsController;
use App\Http\Controllers\StudentsController;
use App\Http\Controllers\FeesController;

use App\Http\Controllers\EnrollmentsController;
use App\Http\Controllers\PaymentsController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::middleware(['whitelist'])->group(function () {
Auth::routes(["verify" => true]);
// });

const MODULES = [
    [
        "page_url" => "parents",
        "page_ajax" => "PARENT",
        "controller" => "App\Http\Controllers\ParentsController"
    ],
    [
        "page_url" => "users",
        "page_ajax" => "USER",
        "controller" => "App\Http\Controllers\UsersController"
    ],
    [
        "page_url" => "students",
        "page_ajax" => "STUDENT",
        "controller" => "App\Http\Controllers\StudentsController"
    ],
    [
        "page_url" => "fees",
        "page_ajax" => "FEE",
        "controller" => "App\Http\Controllers\FeesController"
    ],
    [
        "page_url" => "enrollments",
        "page_ajax" => "ENROLLMENT",
        "controller" => "App\Http\Controllers\EnrollmentsController"
    ],
    [
        "page_url" => "payments",
        "page_ajax" => "PAYMENT",
        "controller" => "App\Http\Controllers\PaymentsController"
    ],
];

Route::middleware(['auth', 'verified', 'check_profile'])->group(function () {

    Route::get('/', function () { return redirect('dashboard'); });
    Route::get('dashboard', [DashboardsController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/enrollments-monthly', [DashboardsController::class, 'getEnrollmentsBarChart'])->name('dashboard.getEnrollmentsBarChart');
    Route::get('/dashboard/enrollments-new-re-enrollees', [DashboardsController::class, 'getEnrollmentsPieChart'])->name('dashboard.getEnrollmentsPieChart');
    Route::get('/dashboard/payment-status', [DashboardsController::class, 'getPaymentStatus'])->name('dashboard.payment_status');
    Route::get('/dashboard/grade-level-bar-chart', [DashboardsController::class, 'getGradeLevelBarChart'])->name('dashboard.getGradeLevelBarChart');

    foreach (MODULES as $module) {
        Route::get('/' . $module["page_url"], [$module["controller"], 'index']);
        Route::post('/' . $module["page_ajax"] . '-load-item', [$module["controller"], 'loadItem']);
        Route::post('/' . $module["page_ajax"] . '-load-items', [$module["controller"], 'loadItems']);
        Route::post('/' . $module["page_ajax"] . '-save-data', [$module["controller"], 'saveData']);
        Route::post('/' . $module["page_ajax"] . '-delete-data', [$module["controller"], 'deleteData']);
        Route::post('/' . $module["page_ajax"] . '-min-data', [$module["controller"], 'minData']);
    }

    Route::get('/user_account', [UsersController::class, 'getUserAccount']);
    Route::post('/change-password', [UsersController::class, 'changePassword'])->name('change.password.post');
    Route::post('/update-user-account', [UsersController::class, 'updateUserAccount']);

    /** Start Standards */
    Route::get('/logout', [StandardController::class, 'logout']);

    Route::post('/activate', [StandardController::class, 'activate']);
    Route::post('/lists', [StandardController::class, 'lists']);
    /** End Standards */

    Route::post('/FEES-student', [FeesController::class, 'student']);
    Route::post('/FEES-parent', [FeesController::class, 'parent']);
    Route::post('/FEES-options', [FeesController::class, 'selectOptions2']);
    Route::post('/FEES-options-all', [FeesController::class, 'selectOptions2']);
    Route::post('/STUDENT-options', [StudentsController::class, 'selectOptions']);
    Route::post('/PARENT-options', [ParentsController::class, 'selectOptions']);

    Route::group(['prefix' => 'enrollments'], function () {
        Route::get('/{uuid}', [EnrollmentsController::class, 'loadDetailedItem']);
        Route::post('/document/upload', [EnrollmentsController::class, 'uploadDocument'])->name('enrollments.document.upload');
        Route::delete('/document/{id}', [EnrollmentsController::class, 'deleteDocument'])->name('enrollments.document.delete');
    });

    Route::group(['prefix' => 'students'], function () {
        Route::get('/{uuid}', [StudentsController::class, 'loadDetailedItem']);
        Route::get('/{uuid}/latest-enrollment', [StudentsController::class, 'getLatestEnrollment']);
    });
});

// Route::get('/test-class', [AttendancesController::class, 'getWorkAssignmentOptions']);

if (env("APP_ENV") != "production") {
    Route::get('/test-database', function () {
        try {
            DB::connection()->getPdo();
            return 'Connected to the database!';
        } catch (\Exception $e) {
            return 'Database connection failed: ' . $e->getMessage();
        }
    });
}