<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\RoutePath;

// A signed-in visitor wants the app, not the front door.
Route::get('/', fn () => Auth::check()
    ? redirect()->route('dashboard')
    : Inertia::render('Welcome'))->name('home');

Route::get('health', HealthController::class)->name('health');

// Fortify registers sign-up with no limiter hook. App routes load after Fortify's, so
// declaring the same method, URI and name replaces its route with a throttled one.
if (Features::enabled(Features::registration())) {
    Route::post(RoutePath::for('register', '/register'), [RegisteredUserController::class, 'store'])
        ->middleware(['guest:'.config()->string('fortify.guard'), 'throttle:register'])
        ->name('register.store');
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Dashboard'))->name('dashboard');

    Route::resource('notes', NoteController::class)->except('show');
});

require __DIR__.'/settings.php';
