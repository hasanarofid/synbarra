<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnglishCoachAdminController;
use App\Http\Controllers\Admin\Growth\FinanceController;
use App\Http\Controllers\Admin\Growth\DailyExecutionController;
use App\Http\Controllers\Admin\Growth\ReminderController;
use App\Http\Controllers\Admin\Growth\GoalController;
use App\Http\Controllers\Admin\Growth\GrowthDashboardController;
use App\Http\Controllers\Admin\Growth\HabitController;
use App\Http\Controllers\Admin\Growth\JournalController;
use App\Http\Controllers\Admin\Growth\MandalaController;
use App\Http\Controllers\Admin\Growth\ReviewController;
use App\Http\Controllers\Admin\Growth\TaskController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\OrderManagerController;
use App\Http\Controllers\Admin\ProductManagerController;
use App\Http\Controllers\Admin\RoadmapController;
use App\Http\Controllers\Admin\SeoGeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SynbarraController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SYNBARRA TECHNOLOGIES — Corporate Website Routes
| Domain: synbarra.com
|--------------------------------------------------------------------------
*/

Route::get('/', [SynbarraController::class, 'home'])->name('home');
Route::get('/about', [SynbarraController::class, 'about'])->name('about');
Route::get('/services', [SynbarraController::class, 'services'])->name('services');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/invoicerapi', fn () => redirect()->route('products.show', ['slug' => 'invoicerapi'], 301))->name('invoicerapi');
Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/blog', fn () => redirect()->route('articles.index', [], 301));
Route::get('/blog/{slug}', fn (string $slug) => redirect()->route('articles.show', ['slug' => $slug], 301));
Route::get('/approach', [SynbarraController::class, 'approach'])->name('approach');
Route::get('/portofolio', [SynbarraController::class, 'portfolio'])->name('portfolio');
Route::get('/portfolio', fn () => redirect()->route('portfolio', [], 301));
Route::get('/hasan-arofid', [SynbarraController::class, 'hasanPortfolio'])->name('hasan.portfolio');
Route::get('/hasan-arofid/projects/{slug}', [SynbarraController::class, 'hasanProject'])->name('hasan.project');
Route::get('/hasan-arofid/resume', [SynbarraController::class, 'hasanResume'])->name('hasan.resume');
Route::get('/contact', [SynbarraController::class, 'contact'])->name('contact');
Route::post('/contact', [SynbarraController::class, 'submitContact'])->name('contact.submit');
Route::get('/sitemap.xml', [SynbarraController::class, 'sitemap'])->name('sitemap');
Route::get('/llms.txt', [SynbarraController::class, 'llmsTxt'])->name('llms');
Route::get('/template-showcase', fn () => redirect()->route('products.index', [], 301))->name('template.showcase');

/*
|--------------------------------------------------------------------------
| Admin & Management Portal Routes
|--------------------------------------------------------------------------
*/

// Redirect /admin & /dashboard based on auth state
Route::get('/admin', function () {
    return auth()->check() ? redirect()->route('admin.dashboard') : redirect()->route('login');
})->name('admin');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Roadmap Pengembangan & Akuisisi Klien (Sprint Tahap 1 - 5)
    Route::resource('roadmap', RoadmapController::class);
    Route::patch('/roadmap/{roadmap}/status', [RoadmapController::class, 'updateStatus'])->name('roadmap.update-status');

    // Lead Management & Inbox Prospek
    Route::resource('leads', LeadController::class);

    // Products / Service Catalog Management
    Route::resource('products', ProductManagerController::class);

    // Orders / Inquiries Management
    Route::get('/orders', [OrderManagerController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderManagerController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderManagerController::class, 'updateStatus'])->name('orders.update-status');

    // GEO & SEO Traffic Analytics
    Route::get('/seo-geo', [SeoGeoController::class, 'index'])->name('seo-geo.index');
    Route::post('/seo-geo/config', [SeoGeoController::class, 'updateConfig'])->name('seo-geo.config');

    // Synbarra Speak (English Coach CMS)
    Route::get('/english-coach', [EnglishCoachAdminController::class, 'index'])->name('english-coach.index');
    Route::post('/english-coach/lessons', [EnglishCoachAdminController::class, 'storeLesson'])->name('english-coach.lessons.store');
    Route::patch('/english-coach/lessons/{lesson}/toggle', [EnglishCoachAdminController::class, 'toggleLessonStatus'])->name('english-coach.lessons.toggle');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Personal Growth OS
    Route::prefix('growth')->name('growth.')->group(function () {
        Route::get('/dashboard', [GrowthDashboardController::class, 'index'])->name('dashboard');
        Route::get('/daily', [DailyExecutionController::class, 'index'])->name('daily');
        Route::put('/daily/notes', [DailyExecutionController::class, 'notes'])->name('daily.notes');
        Route::post('/daily/items', [DailyExecutionController::class, 'store'])->name('daily.store');
        Route::patch('/daily/items/{item}', [DailyExecutionController::class, 'checkIn'])->name('daily.check-in');
        Route::put('/reminders', [ReminderController::class, 'update'])->name('reminders.update');
        Route::put('/reminders/subscription', [ReminderController::class, 'subscription'])->name('reminders.subscription');
        Route::get('/notifications', [ReminderController::class, 'index'])->name('notifications');
        Route::post('/notifications/test', [ReminderController::class, 'testNotification'])->middleware('throttle:1,1,growth-test:')->name('notifications.test');
        Route::patch('/notifications/{notification}', [ReminderController::class, 'read'])->name('notifications.read');
        Route::post('/notifications/{notification}/claim', [ReminderController::class, 'claim'])->name('notifications.claim');
        Route::get('/reports', [GrowthDashboardController::class, 'reports'])->name('reports');
        Route::get('/reports/export-csv', [GrowthDashboardController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('/settings', [GrowthDashboardController::class, 'settings'])->name('settings');
        Route::post('/visions', [GrowthDashboardController::class, 'storeVision'])->name('visions.store');
        Route::put('/visions/{vision}', [GrowthDashboardController::class, 'updateVision'])->name('visions.update');

        Route::get('/mandala', [MandalaController::class, 'index'])->name('mandala');
        Route::post('/mandala/template', [MandalaController::class, 'applyTemplate'])->name('mandala.template');
        Route::patch('/mandala/areas/{area}/actions/{index}', [MandalaController::class, 'updateAction'])->whereNumber('index')->name('mandala.actions.update');
        Route::post('/mandala/areas', [MandalaController::class, 'storeArea'])->name('mandala.areas.store');
        Route::put('/mandala/areas/{area}', [MandalaController::class, 'updateArea'])->name('mandala.areas.update');
        Route::delete('/mandala/areas/{area}', [MandalaController::class, 'destroyArea'])->name('mandala.areas.destroy');

        Route::get('/goals', [GoalController::class, 'index'])->name('goals');
        Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
        Route::put('/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');
        Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');
        Route::post('/goals/{goal}/duplicate', [GoalController::class, 'duplicate'])->name('goals.duplicate');
        Route::post('/goals/{goal}/progress', [GoalController::class, 'logProgress'])->name('goals.progress');
        Route::post('/goals/{goal}/milestones', [GoalController::class, 'storeMilestone'])->name('goals.milestones.store');
        Route::patch('/milestones/{milestone}/toggle', [GoalController::class, 'toggleMilestone'])->name('milestones.toggle');
        Route::delete('/milestones/{milestone}', [GoalController::class, 'destroyMilestone'])->name('milestones.destroy');

        Route::get('/progress', [GoalController::class, 'progressPage'])->name('progress');

        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggleComplete'])->name('tasks.toggle');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::post('/goals/{goal}/convert-tasks', [TaskController::class, 'convertGoalToTasks'])->name('goals.convert-tasks');

        Route::get('/habits', [HabitController::class, 'index'])->name('habits');
        Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
        Route::put('/habits/{habit}', [HabitController::class, 'update'])->name('habits.update');
        Route::post('/habits/{habit}/log', [HabitController::class, 'logHabit'])->name('habits.log');
        Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->name('habits.destroy');

        Route::get('/finance', [FinanceController::class, 'index'])->name('finance');
        Route::post('/finance/records', [FinanceController::class, 'storeRecord'])->name('finance.records.store');
        Route::delete('/finance/records/{record}', [FinanceController::class, 'destroyRecord'])->name('finance.records.destroy');
        Route::post('/finance/assets', [FinanceController::class, 'storeAsset'])->name('finance.assets.store');
        Route::delete('/finance/assets/{asset}', [FinanceController::class, 'destroyAsset'])->name('finance.assets.destroy');

        Route::get('/journal', [JournalController::class, 'index'])->name('journal');
        Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
        Route::put('/journal/{journal}', [JournalController::class, 'update'])->name('journal.update');
        Route::delete('/journal/{journal}', [JournalController::class, 'destroy'])->name('journal.destroy');

        Route::get('/reviews/weekly', [ReviewController::class, 'weekly'])->name('reviews.weekly');
        Route::get('/reviews/monthly', [ReviewController::class, 'monthly'])->name('reviews.monthly');
        Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
        Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
