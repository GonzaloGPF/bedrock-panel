<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AutoCompleteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RootController;
use App\Http\Controllers\ServerBackupController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\ServerMessageController;
use App\Http\Controllers\ServerUpgradeController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserTrashController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RootController::class, 'show'])->name('root');
Route::get('/about', [AboutController::class, 'show'])->name('about.show');
Route::put('/language', [LanguageController::class, 'update'])->name('language.update');
Route::get('/sitemap.xml', [SitemapController::class, 'show'])->name('sitemap.show');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // In the web group, as it needs the session of the user, but under /api
    Route::get('/api/autocomplete/{model}', [AutoCompleteController::class, 'index'])->name('autocomplete.index');

    Route::prefix('admin')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('server', [ServerController::class, 'show'])->name('server.show');
            Route::post('server/backups', [ServerBackupController::class, 'store'])->name('server-backups.store');
            Route::post('server/upgrades', [ServerUpgradeController::class, 'store'])->name('server-upgrades.store');
            Route::post('server/messages', [ServerMessageController::class, 'store'])->name('server-messages.store');
            Route::resource('users', UserController::class);
            Route::put('users/{user}/restore', [UserTrashController::class, 'update'])->withTrashed()->name('users.restore');
            Route::delete('users/{user}/force', [UserTrashController::class, 'destroy'])->withTrashed()->name('users.force-delete');
        });
});

require __DIR__.'/auth.php';
