<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;
/* use App\Http\Controllers\Api\ParentRegistrationController; */


/* use App\Http\Controllers\ParentUser\DashboardsController;
use App\Http\Controllers\ClientAdmin\DashboardsController; */



use Illuminate\Support\Facades\Log;


// Common Controllers
use App\Http\Controllers\{
    StandardController
};

// Client Admin Controllers
use App\Http\Controllers\ClientAdmin\{
    DashboardsController as ClientDashboardsController,
    ParentsController as ClientParentsController,
    StaffController as ClientStaffController,
    StudentsController as ClientStudentsController,
    FeesController as ClientFeesController,
    EnrollmentsController as ClientEnrollmentsController,
    PaymentsController as ClientPaymentsController,
    AnnouncementsController as ClientAnnouncementsController,
    CommentsController as ClientCommentsController,
    LikesController as ClientLikesController
};

// Parent Controllers
use App\Http\Controllers\ParentUser\{
    ParentsController as ParentParentsController,
    StaffController as ParentStaffController,
    StudentsController as ParentStudentsController,
    FeesController as ParentFeesController,
    EnrollmentsController as ParentEnrollmentsController,
    PaymentsController as ParentPaymentsController,
    AnnouncementsController as ParentAnnouncementsController,
    CommentsController as ParentCommentsController,
    LikesController as ParentLikesController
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

// Parent Registration Route (outside auth middleware)
Route::post('/parents/register', [App\Http\Controllers\Auth\ParentRegistrationController::class, 'register'])->withoutMiddleware(['auth', 'verified', 'check_profile']);
/* Route::post('/parents/register', [ParentRegistrationController::class, 'register']); */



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
                Route::get('/load-item', [ClientParentsController::class, 'loadItem']);
                Route::get('/load-items', [ClientParentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientParentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientParentsController::class, 'deleteData']);
                Route::get('/min-data', [ClientParentsController::class, 'minData']);

                Route::get('/options', [ClientParentsController::class, 'selectOptions']);
            });

            // Staffs
            Route::prefix('staff')->name('staff.')->group(function () {
                Route::get('/load-item', [ClientStaffController::class, 'loadItem']);
                Route::get('/load-items', [ClientStaffController::class, 'loadItems']);
                Route::post('/save-data', [ClientStaffController::class, 'saveData']);
                Route::post('/delete-data', [ClientStaffController::class, 'deleteData']);
                Route::get('/min-data', [ClientStaffController::class, 'minData']);
            });
            // Students
            Route::prefix('students')->name('students.')->group(function () {
                Route::get('/load-item', [ClientStudentsController::class, 'loadItem']);
                Route::get('/load-items', [ClientStudentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientStudentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientStudentsController::class, 'deleteData']);
                Route::get('/min-data', [ClientStudentsController::class, 'minData']);
                Route::get('/{id}/latest-enrollment', [ClientStudentsController::class, 'getLatestEnrollment']);

                Route::get('/options', [ClientStudentsController::class, 'selectOptions']);
            });
            // Fees
            Route::prefix('fees')->name('fees.')->group(function () {
                Route::get('/load-item', [ClientFeesController::class, 'loadItem']);
                Route::get('/load-items', [ClientFeesController::class, 'loadItems']);
                Route::post('/save-data', [ClientFeesController::class, 'saveData']);
                Route::post('/delete-data', [ClientFeesController::class, 'deleteData']);
                Route::get('/min-data', [ClientFeesController::class, 'minData']);

                // Fees & dropdown options
                Route::get('/student', [ClientFeesController::class, 'student']);
                Route::get('/parent', [ClientFeesController::class, 'parent']);
                Route::get('/options', [ClientFeesController::class, 'selectOptions2']);
                Route::get('/options-all', [ClientFeesController::class, 'selectOptions2']);
            });

            // Enrollments
            Route::prefix('enrollments')->name('enrollments.')->group(function () {
                Route::get('/{uuid}', [ClientEnrollmentsController::class, 'loadDetailedItem']);
                Route::get('/', [ClientEnrollmentsController::class, 'loadItems']);
                Route::post('/', [ClientEnrollmentsController::class, 'saveData']);
                Route::delete('/', [ClientEnrollmentsController::class, 'deleteData']);
                Route::get('/min-data', [ClientEnrollmentsController::class, 'minData']);

                Route::post('/document/upload', [ClientEnrollmentsController::class, 'uploadDocument']);
                Route::delete('/document/{id}', [ClientEnrollmentsController::class, 'deleteDocument']);
            });

            // Payments
            Route::prefix('payments')->name('payments.')->group(function () {
                Route::get('/load-item', [ClientPaymentsController::class, 'loadItem']);
                Route::get('/load-items', [ClientPaymentsController::class, 'loadItems']);
                Route::post('/save-data', [ClientPaymentsController::class, 'saveData']);
                Route::post('/delete-data', [ClientPaymentsController::class, 'deleteData']);
                Route::get('/min-data', [ClientPaymentsController::class, 'minData']);
                Route::post('/update-status', [ClientPaymentsController::class, 'updateStatus']); // Add this
            });

            // Announcements
            Route::prefix('announcements')->name('announcements.')->group(function () {
                Route::get('/load-item', [ClientAnnouncementsController::class, 'loadAnnouncement']);
                Route::get('/load-items', [ClientAnnouncementsController::class, 'loadAnnouncements']);
                Route::post('/save-data', [ClientAnnouncementsController::class, 'saveAnnouncement']);
                Route::post('/update-data', [ClientAnnouncementsController::class, 'updateAnnouncement']);
                Route::post('/delete-data', [ClientAnnouncementsController::class, 'deleteAnnouncement']);
                Route::get('/min-data', [ClientAnnouncementsController::class, 'announcementMinData']);

                Route::get('/load-archived', [ClientAnnouncementsController::class, 'loadArchivedAnnouncements']);
                Route::post('/restore', [ClientAnnouncementsController::class, 'restoreAnnouncement']);
                Route::post('/permanent-delete', [ClientAnnouncementsController::class, 'permanentDeleteAnnouncement']);

                Route::post('/reply', [ClientCommentsController::class, 'saveComment']);
                Route::post('/comment', [ClientCommentsController::class, 'saveComment']);
                Route::post('/delete-comment', [ClientCommentsController::class, 'deleteComment']);
                Route::post('/delete-reply', [ClientCommentsController::class, 'deleteComment']);
            });
            // Comments
            Route::prefix('comments')->name('comments.')->group(function () {
                Route::get('/load-item', [ClientCommentsController::class, 'loadComment']);
                Route::get('/load-items', [ClientCommentsController::class, 'loadComments']);
                Route::post('/save-data', [ClientCommentsController::class, 'saveComment']);
                Route::post('/update-data', [ClientCommentsController::class, 'updateComment']);
                Route::post('/delete-data', [ClientCommentsController::class, 'deleteComment']);
                Route::get('/min-data', [ClientCommentsController::class, 'minCommentsData']);
            });

            // Likes
            Route::prefix('likes')->name('likes.')->group(function () {
                Route::post('/toggle', [ClientLikesController::class, 'toggleLike']);
                Route::get('/load-items', [ClientLikesController::class, 'loadLikes']);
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


            Route::prefix('students')->name('students.')->group(function () {
                Route::get('/load-item', [ParentStudentsController::class, 'loadItem']);
                Route::get('/load-items', [ParentStudentsController::class, 'loadItems']);
                Route::post('/save-data', [ParentStudentsController::class, 'saveData']);
                Route::post('/delete-data', [ParentStudentsController::class, 'deleteData']);
                Route::get('/min-data', [ParentStudentsController::class, 'minData']);
                Route::get('/{id}/latest-enrollment', [ParentStudentsController::class, 'getLatestEnrollment']);

                Route::get('/options', [ParentStudentsController::class, 'selectOptions']);
            });

            // Parents
            Route::prefix('parents')->name('parents.')->group(function () {
                Route::get('/options', [ClientParentsController::class, 'selectOptions']);
            });

            // Enrollments
            Route::prefix('enrollments')->name('enrollments.')->group(function () {
                Route::get('/{uuid}', [ParentEnrollmentsController::class, 'loadDetailedItem']);
                Route::get('/', [ParentEnrollmentsController::class, 'loadItems']);
                Route::post('/', [ParentEnrollmentsController::class, 'saveData']);
                Route::delete('/', [ParentEnrollmentsController::class, 'deleteData']);
                Route::get('/min-data', [ParentEnrollmentsController::class, 'minData']);

                Route::post('/ENROLLMENT-get-filtered-students', [ParentEnrollmentsController::class, 'getFilteredStudentsForModal'])->name('enrollments.get-filtered-students');

                Route::post('/document/upload', [ParentEnrollmentsController::class, 'uploadDocument']);
                Route::delete('/document/{id}', [ParentEnrollmentsController::class, 'deleteDocument']);
            });

            Route::prefix('payments')->name('payments.')->group(function () {
                Route::get('/load-item', [ParentPaymentsController::class, 'loadItem']);
                Route::get('/load-items', [ParentPaymentsController::class, 'loadItems']);
                Route::post('/save-data', [ParentPaymentsController::class, 'saveData']);
                Route::post('/delete-data', [ParentPaymentsController::class, 'deleteData']);
                Route::get('/min-data', [ParentPaymentsController::class, 'minData']);
                Route::post('/webhook', [ParentPaymentsController::class, 'handlePaymentSuccess'])->withoutMiddleware(['auth', 'verified', 'check_profile']);
            });

            // Fees
            Route::prefix('fees')->name('fees.')->group(function () {
                // Fees & dropdown options
                Route::get('/student', [ClientFeesController::class, 'student']);
                Route::get('/parent', [ClientFeesController::class, 'parent']);
                Route::get('/options', [ClientFeesController::class, 'selectOptions2']);
                Route::get('/options-all', [ClientFeesController::class, 'selectOptions2']);
            });

             // Announcements
            Route::prefix('announcements')->name('announcements.')->group(function () {
                Route::get('/load-item', [ParentAnnouncementsController::class, 'loadAnnouncement']);
                Route::get('/load-items', [ParentAnnouncementsController::class, 'loadAnnouncements']);
                Route::get('/min-data', [ParentAnnouncementsController::class, 'announcementMinData']);

                Route::post('/like', [ParentLikesController::class, 'toggleLike']);
                Route::post('/comment', [ParentCommentsController::class, 'saveComment']);
                Route::post('/reply', [ParentCommentsController::class, 'saveComment']);
                Route::post('/delete-comment', [ParentCommentsController::class, 'deleteComment']);
                Route::post('/delete-reply', [ParentCommentsController::class, 'deleteComment']);
                        /* http://127.0.0.1:8000/api/parent/announcements/load-items */


            });
            // Comments
            Route::prefix('comments')->name('comments.')->group(function () {
                Route::get('/load-item', [ParentCommentsController::class, 'loadComment']);
                Route::get('/load-items', [ParentCommentsController::class, 'loadComments']);
                Route::post('/save-data', [ParentCommentsController::class, 'saveComment']);
                Route::post('/update-data', [ParentCommentsController::class, 'updateComment']);
                Route::post('/delete-data', [ParentCommentsController::class, 'deleteComment']);
                Route::get('/min-data', [ParentCommentsController::class, 'minCommentsData']);
            });
            // Likes
            Route::prefix('likes')->name('likes.')->group(function () {
                Route::get('/load-items', [ParentLikesController::class, 'loadLikes']);
                Route::post('/toggle', [ParentLikesController::class, 'toggleLike']);
            });
        });

    /*
    |--------------------------------------------------------------------------
    | SHARED / ACCOUNT / UTILITIES
    |--------------------------------------------------------------------------
    */
    Route::post('/change-password', [ClientStaffController::class, 'changePassword'])->name('change_password_api');
    Route::post('/update-user-account', [ClientStaffController::class, 'updateUserAccount']);

    Route::post('/activate', [StandardController::class, 'activate']);
    Route::get('/lists', [StandardController::class, 'lists']);
});
