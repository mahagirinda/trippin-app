<?php

use App\Http\Controllers\Admin\AiController as AdminAiController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PexelsPhotoController;
use App\Http\Controllers\PlaceSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Catalog
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/compare', [DestinationController::class, 'compare'])->name('destinations.compare');
Route::get('/destinations/{destination:slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::get('/privacy-policy', [LegalController::class, 'privacyPolicy'])->name('legal.privacy');
Route::get('/terms-of-service', [LegalController::class, 'termsOfService'])->name('legal.terms');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Authenticated User Routes
Route::middleware('auth')->group(function () {
    // Profile, Password & Session Manager
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/sessions/revoke-others', [ProfileController::class, 'revokeOtherSessions'])->name('profile.sessions.revoke-others');
    Route::delete('/profile/sessions/{sessionId}', [ProfileController::class, 'revokeSession'])->name('profile.sessions.destroy');

    // Reviews & Favorites
    Route::post('/destinations/{destination:slug}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/reviews/{review}/helpful', [ReviewController::class, 'toggleHelpful'])->name('reviews.helpful');
    Route::post('/destinations/{destination:slug}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::patch('/favorites/{favorite}/folder', [FavoriteController::class, 'moveToFolder'])->name('favorites.move');
    Route::post('/favorites/folders', [FavoriteController::class, 'storeFolder'])->name('favorites.folders.store');
    Route::put('/favorites/folders/{folder}', [FavoriteController::class, 'updateFolder'])->name('favorites.folders.update');
    Route::delete('/favorites/folders/{folder}', [FavoriteController::class, 'destroyFolder'])->name('favorites.folders.destroy');

    // Itineraries
    Route::get('/itineraries', [ItineraryController::class, 'index'])->name('itineraries.index');
    Route::post('/itineraries', [ItineraryController::class, 'store'])->name('itineraries.store');
    Route::get('/itineraries/{itinerary}', [ItineraryController::class, 'show'])->name('itineraries.show');
    Route::post('/itineraries/{itinerary}/clone', [ItineraryController::class, 'clone'])->name('itineraries.clone');
    Route::get('/itineraries/{itinerary}/print', [ItineraryController::class, 'print'])->name('itineraries.print');
    Route::get('/itineraries/{itinerary}/export-pdf', [ItineraryController::class, 'exportPdf'])->name('itineraries.export-pdf');
    Route::post('/itineraries/{itinerary}/optimize', [ItineraryController::class, 'optimizeRoute'])->name('itineraries.optimize');
    Route::get('/itineraries/{itinerary}/weather', [ItineraryController::class, 'weather'])->name('itineraries.weather');
    Route::delete('/itineraries/{itinerary}', [ItineraryController::class, 'destroy'])->name('itineraries.destroy');

    Route::post('/itineraries/{itinerary}/items', [ItineraryController::class, 'addItem'])->name('itineraries.items.add');
    Route::put('/itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'updateItem'])->name('itineraries.items.update');
    Route::post('/itineraries/{itinerary}/reorder', [ItineraryController::class, 'reorder'])->name('itineraries.items.reorder');
    Route::delete('/itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'removeItem'])->name('itineraries.items.remove');

    Route::post('/itineraries/{itinerary}/expenses', [ItineraryController::class, 'addExpense'])->name('itineraries.expenses.add');
    Route::delete('/itineraries/{itinerary}/expenses/{expense}', [ItineraryController::class, 'removeExpense'])->name('itineraries.expenses.remove');
});

// Place Search & Live Maps API
Route::get('/places/search', [PlaceSearchController::class, 'search'])->name('places.search');
Route::post('/places/import-or-create', [PlaceSearchController::class, 'importOrCreate'])->name('places.import-or-create');

// Pexels Lazy-Loading Photo API (foto wisata Indonesia untuk landing page, katalog & galeri)
Route::post('/pexels/resolve', [PexelsPhotoController::class, 'resolve'])
    ->middleware('throttle:120,1')
    ->name('pexels.resolve');
Route::get('/pexels/destinations/{destination:slug}/gallery', [PexelsPhotoController::class, 'destinationGallery'])
    ->middleware('throttle:60,1')
    ->name('pexels.destination-gallery');

// DeepSeek AI Features (hanya aktif jika DEEPSEEK_API_KEY diisi di .env)
Route::middleware('deepseek.enabled')->group(function () {
    Route::post('/ai/smart-search', [AiController::class, 'smartSearch'])
        ->middleware('throttle:15,1')
        ->name('ai.smart-search');
    Route::get('/destinations/{destination:slug}/ai-review-summary', [AiController::class, 'reviewSummary'])
        ->middleware('throttle:20,1')
        ->name('ai.destinations.review-summary');

    Route::middleware('auth')->group(function () {
        Route::get('/ai/recommendations', [AiController::class, 'recommendations'])
            ->middleware('throttle:15,1')
            ->name('ai.recommendations');
        Route::post('/itineraries/ai-generate', [AiController::class, 'generateItinerary'])
            ->middleware('throttle:6,1')
            ->name('ai.itineraries.generate');
        Route::post('/itineraries/{itinerary}/ai-analyze', [AiController::class, 'analyzeItinerary'])
            ->middleware('throttle:10,1')
            ->name('ai.itineraries.analyze');
    });
});

// Admin Routes (Role: admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Dashboard Analytics JSON endpoint (Chart.js)
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.data');

    // Destinations, Maps Importer, CSV Import/Export, Bulk Actions & Trash
    Route::get('/destinations/import-maps', [AdminDestinationController::class, 'importMaps'])->name('destinations.import-maps');
    Route::post('/destinations/import-maps', [AdminDestinationController::class, 'storeImportMaps'])->name('destinations.import-maps.store');
    Route::get('/destinations/export', [AdminDestinationController::class, 'export'])->name('destinations.export');
    Route::get('/destinations/import/template', [AdminDestinationController::class, 'downloadTemplate'])->name('destinations.import.template');
    Route::post('/destinations/import', [AdminDestinationController::class, 'import'])->name('destinations.import');
    Route::post('/destinations/bulk-action', [AdminDestinationController::class, 'bulkAction'])->name('destinations.bulk-action');
    Route::get('/destinations/trash', [AdminDestinationController::class, 'trash'])->name('destinations.trash');
    Route::delete('/destinations/trash/empty', [AdminDestinationController::class, 'emptyTrash'])->name('destinations.trash.empty');
    Route::post('/destinations/trash/restore-all', [AdminDestinationController::class, 'restoreAll'])->name('destinations.trash.restore-all');
    Route::post('/destinations/trash/{id}/restore', [AdminDestinationController::class, 'restore'])->whereNumber('id')->name('destinations.restore');
    Route::delete('/destinations/trash/{id}/force-delete', [AdminDestinationController::class, 'forceDelete'])->whereNumber('id')->name('destinations.force-delete');
    Route::get('/destinations', [AdminDestinationController::class, 'index'])->name('destinations.index');
    Route::get('/destinations/create', [AdminDestinationController::class, 'create'])->name('destinations.create');
    Route::post('/destinations', [AdminDestinationController::class, 'store'])->name('destinations.store');
    Route::get('/destinations/{destination:slug}/edit', [AdminDestinationController::class, 'edit'])->name('destinations.edit');
    Route::put('/destinations/{destination:slug}', [AdminDestinationController::class, 'update'])->name('destinations.update');
    Route::delete('/destinations/{destination:slug}', [AdminDestinationController::class, 'destroy'])->name('destinations.destroy');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->name('users.unlock');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Security Audit Logs
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

    // Itinerary Management
    Route::get('/itineraries', [App\Http\Controllers\Admin\ItineraryController::class, 'index'])->name('itineraries.index');
    Route::get('/itineraries/{itinerary}', [App\Http\Controllers\Admin\ItineraryController::class, 'show'])->name('itineraries.show');
    Route::delete('/itineraries/{itinerary}', [App\Http\Controllers\Admin\ItineraryController::class, 'destroy'])->name('itineraries.destroy');

    // Review Moderation
    Route::get('/reviews', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Admin DeepSeek AI Helpers (hanya aktif jika DEEPSEEK_API_KEY diisi di .env)
    Route::middleware('deepseek.enabled')->prefix('ai')->name('ai.')->group(function () {
        Route::post('/destinations/autofill', [AdminAiController::class, 'autofillDestination'])
            ->middleware('throttle:15,1')
            ->name('destinations.autofill');
        Route::post('/reviews/moderate', [AdminAiController::class, 'moderateReviews'])
            ->middleware('throttle:15,1')
            ->name('reviews.moderate');
    });
});
