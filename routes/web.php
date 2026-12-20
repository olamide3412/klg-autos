<?php

use App\Http\Controllers\Admin\CarController as AdminCarController;
use App\Http\Controllers\Admin\CarImportController;
use App\Http\Controllers\Admin\CarRequestController as AdminCarRequestController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\MakeController;
use App\Http\Controllers\Admin\PageAnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImageUploadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\CarController;
use App\Http\Controllers\Public\CarRequestController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TestimonyController;
use Illuminate\Support\Facades\Route;

// ── Public Routes ───────────────────────────────────────────────────────────
Route::get('/', HomeController::class)->name('home');
Route::get('/cars', [CarController::class, 'index'])->name('cars.index');
Route::get('/inventory', fn () => redirect()->route('cars.index', request()->query()));
Route::get('/cars/{slug}', [CarController::class, 'show'])->name('cars.show');

// Car Request
Route::get('/request-a-car', [CarRequestController::class, 'create'])->name('car-requests.create');
Route::post('/request-a-car', [CarRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('car-requests.store');

// Info Pages
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/services', [PageController::class, 'services'])->name('services.index');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'submitContact'])
    ->middleware('throttle:10,1')
    ->name('contact.store');

// Blog & Testimonials (hidden from nav when empty)
Route::get('/blog', [BlogController::class, 'publicIndex'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'publicShow'])->name('blog.show');
Route::get('/testimonials', [TestimonyController::class, 'publicIndex'])->name('testimonials.index');
Route::post('/testimonials', [TestimonyController::class, 'publicStore'])
    ->middleware('throttle:5,1')
    ->name('testimonials.store');

// Legal Pages
Route::get('/privacy-policy', fn () => app(PageController::class)->legal('privacy-policy'))->name('pages.privacy');
Route::get('/terms', fn () => app(PageController::class)->legal('terms'))->name('pages.terms');

// Sitemap & Robots
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// ── Auth Routes ─────────────────────────────────────────────────────────────
Route::get('/login', [AuthController::class, 'showLinkRequestForm'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ── Staff & Admin Routes ────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Media & 3D Model Uploads
    Route::post('/admin/upload-image', [ImageUploadController::class, 'store'])->name('admin.upload-image');
    Route::post('/admin/upload-media', [ImageUploadController::class, 'uploadMedia'])->name('admin.upload-media');
    Route::post('/admin/upload-model', [ImageUploadController::class, 'uploadModel'])->name('admin.upload-model');

    // CSV Bulk Import (declare before /admin/cars/{car})
    Route::get('/admin/cars/import', [CarImportController::class, 'index'])->name('admin.cars.import');
    Route::get('/admin/cars/import/template', [CarImportController::class, 'template'])->name('admin.cars.import.template');
    Route::post('/admin/cars/import', [CarImportController::class, 'store'])->name('admin.cars.import.store');

    // Cars CRUD
    Route::get('/admin/cars', [AdminCarController::class, 'index'])->name('admin.cars.index');
    Route::get('/admin/cars/create', [AdminCarController::class, 'create'])->name('admin.cars.create');
    Route::post('/admin/cars', [AdminCarController::class, 'store'])->name('admin.cars.store');
    Route::get('/admin/cars/{car}/edit', [AdminCarController::class, 'edit'])->name('admin.cars.edit');
    Route::put('/admin/cars/{car}', [AdminCarController::class, 'update'])->name('admin.cars.update');
    Route::delete('/admin/cars/{car}', [AdminCarController::class, 'destroy'])->name('admin.cars.destroy');

    // Makes & Models
    Route::get('/admin/makes', [MakeController::class, 'index'])->name('admin.makes.index');
    Route::post('/admin/makes', [MakeController::class, 'store'])->name('admin.makes.store');
    Route::put('/admin/makes/{make}', [MakeController::class, 'update'])->name('admin.makes.update');
    Route::delete('/admin/makes/{make}', [MakeController::class, 'destroy'])->name('admin.makes.destroy');
    Route::post('/admin/makes/{make}/models', [MakeController::class, 'storeModel'])->name('admin.makes.models.store');
    Route::delete('/admin/models/{carModel}', [MakeController::class, 'destroyModel'])->name('admin.models.destroy');

    // Car Requests Inbox
    Route::get('/admin/requests', [AdminCarRequestController::class, 'index'])->name('admin.requests.index');
    Route::get('/admin/requests/export', [AdminCarRequestController::class, 'export'])->name('admin.requests.export');
    Route::patch('/admin/requests/{carRequest}', [AdminCarRequestController::class, 'update'])->name('admin.requests.update');
    Route::delete('/admin/requests/{carRequest}', [AdminCarRequestController::class, 'destroy'])->name('admin.requests.destroy');

    // Contact Messages Inbox
    Route::get('/admin/messages', [ContactMessageController::class, 'index'])->name('admin.messages.index');
    Route::patch('/admin/messages/{contactMessage}', [ContactMessageController::class, 'update'])->name('admin.messages.update');
    Route::delete('/admin/messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('admin.messages.destroy');

    // FAQs
    Route::get('/admin/faqs', [AdminFaqController::class, 'index'])->name('admin.faqs.index');
    Route::post('/admin/faqs', [AdminFaqController::class, 'store'])->name('admin.faqs.store');
    Route::put('/admin/faqs/{faq}', [AdminFaqController::class, 'update'])->name('admin.faqs.update');
    Route::delete('/admin/faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('admin.faqs.destroy');

    // Blog
    Route::get('/admin/blog', [BlogController::class, 'index'])->name('admin.blog.index');
    Route::get('/admin/blog/create', [BlogController::class, 'create'])->name('admin.blog.create');
    Route::post('/admin/blog', [BlogController::class, 'store'])->name('admin.blog.store');
    Route::get('/admin/blog/{blog}/edit', [BlogController::class, 'edit'])->name('admin.blog.edit');
    Route::put('/admin/blog/{blog}', [BlogController::class, 'update'])->name('admin.blog.update');
    Route::delete('/admin/blog/{blog}', [BlogController::class, 'destroy'])->name('admin.blog.destroy');

    // Testimonials
    Route::get('/admin/testimonials', [TestimonyController::class, 'index'])->name('admin.testimonials.index');
    Route::patch('/admin/testimonials/{testimony}/approve', [TestimonyController::class, 'approve'])->name('admin.testimonials.approve');
    Route::patch('/admin/testimonials/{testimony}/reject', [TestimonyController::class, 'reject'])->name('admin.testimonials.reject');
    Route::delete('/admin/testimonials/{testimony}', [TestimonyController::class, 'destroy'])->name('admin.testimonials.destroy');

    // Page View Analytics
    Route::get('/admin/analytics', [PageAnalyticsController::class, 'index'])->name('admin.analytics.index');

    // Profile
    Route::get('/admin/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/admin/profile', [ProfileController::class, 'update'])->name('admin.profile.update');

    // Admin-Only Settings
    Route::middleware('admin')->group(function () {
        Route::get('/admin/settings', [SettingController::class, 'index'])->name('admin.settings.index');
        Route::post('/admin/settings', [SettingController::class, 'update'])->name('admin.settings.update');
        Route::post('/admin/settings/slides', [SettingController::class, 'storeSlide'])->name('admin.settings.slides.store');
        Route::put('/admin/settings/slides/{slide}', [SettingController::class, 'updateSlide'])->name('admin.settings.slides.update');
        Route::delete('/admin/settings/slides/{slide}', [SettingController::class, 'destroySlide'])->name('admin.settings.slides.destroy');
    });
});
