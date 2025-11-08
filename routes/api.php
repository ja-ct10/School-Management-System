<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;

use Illuminate\Support\Facades\Log;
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

/*
|--------------------------------------------------------------------------
| Parent Registration API
|--------------------------------------------------------------------------
*/

// Parent registration API with full backend implementation
Route::post('/parents/register', [App\Http\Controllers\Api\ParentRegistrationController::class, 'register']);

/*
|--------------------------------------------------------------------------
| Announcement Comments API
|--------------------------------------------------------------------------
| TODO BACKEND: Create AnnouncementCommentController with these methods
*/

// TODO BACKEND: Implement these API endpoints
/*
Route::middleware(['auth:sanctum'])->group(function () {
    // Store new comment
    Route::post('/announcements/{announcement}/comments', [
        App\Http\Controllers\AnnouncementCommentController::class,
        'store'
    ])->name('api.announcements.comments.store');

    // Update comment
    Route::put('/comments/{comment}', [
        App\Http\Controllers\AnnouncementCommentController::class,
        'update'
    ])->name('api.comments.update');

    // Delete comment
    Route::delete('/comments/{comment}', [
        App\Http\Controllers\AnnouncementCommentController::class,
        'destroy'
    ])->name('api.comments.destroy');
});
*/

// TEMPORARY: Placeholder API routes for frontend testing - REMOVE when controller is ready
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/announcements/{announcement}/comments', function () {
        return response()->json([
            'success' => false,
            'message' => 'TODO BACKEND: Implement AnnouncementCommentController@store'
        ]);
    });

    Route::put('/comments/{comment}', function () {
        return response()->json([
            'success' => false,
            'message' => 'TODO BACKEND: Implement AnnouncementCommentController@update'
        ]);
    });

    Route::delete('/comments/{comment}', function () {
        return response()->json([
            'success' => false,
            'message' => 'TODO BACKEND: Implement AnnouncementCommentController@destroy'
        ]);
    });
});
