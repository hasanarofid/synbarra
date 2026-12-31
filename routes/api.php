<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EnglishCoach\AssessmentController;
use App\Http\Controllers\Api\EnglishCoach\CurriculumController;
use App\Http\Controllers\Api\EnglishCoach\DashboardController as EnglishCoachDashboardController;
use App\Http\Controllers\Api\EnglishCoach\LearningPathController;
use App\Http\Controllers\Api\EnglishCoach\ProfileController as EnglishCoachProfileController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\MandalaController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('v1')->group(function () {
    // Auth endpoints
    Route::post('/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/google', [AuthApiController::class, 'googleLogin'])->middleware('throttle:15,1');
    Route::post('/auth/speak', [AuthApiController::class, 'speakLogin'])->middleware('throttle:10,1');

    // Public / Storefront API endpoints
    Route::get('/products', [ProductApiController::class, 'index']);
    Route::get('/products/{id}', [ProductApiController::class, 'show']);
    Route::post('/checkout', [StorefrontController::class, 'checkout']);
    Route::post('/chat', [StorefrontController::class, 'chat']);

    // GEO endpoints
    Route::get('/geo/llms.txt', [StorefrontController::class, 'llmsTxt']);
    Route::get('/geo/sitemap.xml', [StorefrontController::class, 'sitemapXml']);
    Route::get('/geo/robots.txt', [StorefrontController::class, 'robotsTxt']);

    // Protected / Authenticated API endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::get('/me', [AuthApiController::class, 'me']);
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);

        Route::prefix('mandala')->middleware(CheckAbilities::class . ':mobile:mandala')->group(function () {
            Route::get('/', [MandalaController::class, 'show']);
            Route::post('/items', [\App\Http\Controllers\Admin\Growth\DailyExecutionController::class, 'store']);
            Route::patch('/items/{item}', [\App\Http\Controllers\Admin\Growth\DailyExecutionController::class, 'checkIn']);
            Route::put('/notes', [\App\Http\Controllers\Admin\Growth\DailyExecutionController::class, 'notes']);
            Route::put('/goals/{goal}', [MandalaController::class, 'progress']);
            Route::put('/review', [MandalaController::class, 'review']);
        });

        Route::prefix('english-coach')->group(function () {
            Route::middleware(CheckAbilities::class . ':mobile:english-coach')->group(function () {
                Route::get('/mandala', [\App\Http\Controllers\Api\EnglishCoach\MandalaPracticeController::class, 'index']);
                Route::get('/mandala/materials/{key}', [\App\Http\Controllers\Api\EnglishCoach\MandalaPracticeController::class, 'materials']);
                Route::post('/mandala', [\App\Http\Controllers\Api\EnglishCoach\MandalaPracticeController::class, 'store']);
            });
            Route::get('/dashboard', [EnglishCoachDashboardController::class, 'index']);
            Route::get('/profile', [EnglishCoachProfileController::class, 'show']);
            Route::put('/profile', [EnglishCoachProfileController::class, 'update']);
            Route::get('/onboarding', [EnglishCoachProfileController::class, 'onboarding']);
            Route::post('/onboarding/complete', [EnglishCoachProfileController::class, 'completeOnboarding']);

            // Placement Assessment (5 Modules -> 4 Skill Levels)
            Route::post('/assessments', [AssessmentController::class, 'start']);
            Route::post('/assessments/{assessment}/answers', [AssessmentController::class, 'submitAnswer']);
            Route::post('/assessments/{assessment}/complete', [AssessmentController::class, 'complete']);
            Route::get('/assessments/latest', [AssessmentController::class, 'latest']);

            // Personalized Learning Path Engine
            Route::get('/learning-path', [LearningPathController::class, 'index']);
            Route::post('/learning-path/recompute', [LearningPathController::class, 'recompute']);
            Route::post('/learning-path/{learningPath}/dismiss', [LearningPathController::class, 'dismiss']);

            // 5-Track Curriculum & Business Chat Practice
            Route::get('/tracks', [CurriculumController::class, 'tracks']);
            Route::get('/tracks/{slug}/lessons', [CurriculumController::class, 'trackLessons']);
            Route::get('/lessons/{lesson}', [CurriculumController::class, 'showLesson']);
            Route::post('/lessons/{lesson}/submit-chat', [CurriculumController::class, 'submitChat']);
        });

        Route::middleware(CheckAbilities::class . ':products:write')->group(function () {
            Route::post('/products', [ProductApiController::class, 'store']);
            Route::put('/products/{id}', [ProductApiController::class, 'update']);
            Route::delete('/products/{id}', [ProductApiController::class, 'destroy']);
        });
    });
});
