<?php

use App\Http\Controllers\Front\DivisionHomeController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\PagePreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', DivisionHomeController::class)->name('front.home');
Route::get('/video', DivisionHomeController::class)->name('front.video');
Route::get('/it', DivisionHomeController::class)->name('front.it');

Route::get('/preview/page/{page}', PagePreviewController::class)
    ->middleware(['signed', 'auth'])
    ->name('pages.preview');

Route::get('/{slug}', PageController::class)
    ->where('slug', '^(?!admin$|video$|it$).+')
    ->name('front.page');
