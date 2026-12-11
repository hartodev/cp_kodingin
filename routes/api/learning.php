<?php

use App\Http\Controllers\Api\V1\DiscussionController;
use App\Http\Controllers\Api\V1\LearnController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BELAJAR API  - wajib login
| /api/v1/learn/...
| Rute dengan {course} (slug) dijaga middleware "enrolled": terdaftar atau admin.
|--------------------------------------------------------------------------
*/

Route::prefix('v1/learn')
    ->middleware([ForceJsonResponse::class, 'auth:sanctum', 'throttle:120,1'])
    ->name('api.v1.learn.')
    ->group(function () {
        Route::get('my-courses', [LearnController::class, 'myCourses'])->name('my-courses');
        Route::get('certificates', [LearnController::class, 'certificates'])->name('certificates');

        Route::prefix('courses/{course}')
            ->where(['course' => '[A-Za-z0-9_-]+'])
            ->middleware('enrolled')
            ->name('courses.')
            ->group(function () {
                Route::get('/', [LearnController::class, 'course'])->name('show');
                Route::get('lessons/{lesson}', [LearnController::class, 'lesson'])->whereNumber('lesson')->name('lessons.show');
                Route::post('lessons/{lesson}/progress', [LearnController::class, 'progress'])
                    ->whereNumber('lesson')
                    ->middleware('throttle:60,1')
                    ->name('lessons.progress');
                Route::get('certificate', [LearnController::class, 'certificate'])->name('certificate');

                Route::get('discussions', [DiscussionController::class, 'index'])->name('discussions.index');
                Route::post('discussions', [DiscussionController::class, 'store'])
                    ->middleware('throttle:10,1')
                    ->name('discussions.store');
            });

        // Akses dicek di controller (pengguna harus terdaftar di kursus diskusi tersebut).
        Route::get('discussions/{thread}', [DiscussionController::class, 'show'])->whereNumber('thread')->name('discussions.show');
        Route::delete('discussions/{thread}', [DiscussionController::class, 'destroy'])->whereNumber('thread')->name('discussions.destroy');
        Route::post('discussions/{thread}/replies', [DiscussionController::class, 'reply'])
            ->whereNumber('thread')
            ->middleware('throttle:20,1')
            ->name('discussions.replies.store');
        Route::post('discussion-replies/{reply}/answer', [DiscussionController::class, 'markAnswer'])->whereNumber('reply')->name('discussions.replies.answer');
        Route::delete('discussion-replies/{reply}', [DiscussionController::class, 'destroyReply'])->whereNumber('reply')->name('discussions.replies.destroy');
    });