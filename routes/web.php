<?php

use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Catalog
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{destination:slug}', [DestinationController::class, 'show'])->name('destinations.show');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Authenticated User Routes
Route::middleware('auth')->group(function () {
    // Reviews & Favorites
    Route::post('/destinations/{destination:slug}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/destinations/{destination:slug}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');

    // Itineraries
    Route::get('/itineraries', [ItineraryController::class, 'index'])->name('itineraries.index');
    Route::post('/itineraries', [ItineraryController::class, 'store'])->name('itineraries.store');
    Route::get('/itineraries/{itinerary}', [ItineraryController::class, 'show'])->name('itineraries.show');
    Route::delete('/itineraries/{itinerary}', [ItineraryController::class, 'destroy'])->name('itineraries.destroy');

    Route::post('/itineraries/{itinerary}/items', [ItineraryController::class, 'addItem'])->name('itineraries.items.add');
    Route::put('/itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'updateItem'])->name('itineraries.items.update');
    Route::post('/itineraries/{itinerary}/reorder', [ItineraryController::class, 'reorder'])->name('itineraries.items.reorder');
    Route::delete('/itineraries/{itinerary}/items/{item}', [ItineraryController::class, 'removeItem'])->name('itineraries.items.remove');
});

// Admin Routes (Role: admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/destinations', [AdminDestinationController::class, 'index'])->name('destinations.index');
    Route::get('/destinations/create', [AdminDestinationController::class, 'create'])->name('destinations.create');
    Route::post('/destinations', [AdminDestinationController::class, 'store'])->name('destinations.store');
    Route::get('/destinations/{destination:slug}/edit', [AdminDestinationController::class, 'edit'])->name('destinations.edit');
    Route::put('/destinations/{destination:slug}', [AdminDestinationController::class, 'update'])->name('destinations.update');
    Route::delete('/destinations/{destination:slug}', [AdminDestinationController::class, 'destroy'])->name('destinations.destroy');
});
