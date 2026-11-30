<?php

use App\Http\Controllers\Admin\TutorialController;
use App\Http\Controllers\Admin\YouTubeMetadataController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HelpController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HelpController::class, 'index'])->name('help.index');
Route::get('/tutorials/{tutorial}', [HelpController::class, 'show'])->whereNumber('tutorial')->name('tutorials.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/tutorials');
        Route::post('/youtube/metadata', YouTubeMetadataController::class)->middleware('throttle:30,1')->name('youtube.metadata');
        Route::resource('tutorials', TutorialController::class)->except(['show', 'destroy']);
    });
});
