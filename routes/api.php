<?php

use App\Http\Controllers\Api\TutorialController;
use Illuminate\Support\Facades\Route;

Route::get('/tutorials', TutorialController::class)->name('api.tutorials');
