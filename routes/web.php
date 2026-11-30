<?php

use App\Http\Controllers\Api\QuoteChunkUploadController;
use App\Http\Controllers\Front\DivisionHomeController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\QuoteController;
use App\Http\Controllers\PagePreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', DivisionHomeController::class)->name('front.home');
Route::get('/video', DivisionHomeController::class)->name('front.video');
Route::get('/it', DivisionHomeController::class)->name('front.it');

Route::get('/get-a-quote', QuoteController::class)->name('front.quote');
Route::get('/{prefix}/get-a-quote', QuoteController::class)
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.quote');

Route::middleware('throttle:20,1')->group(function (): void {
    Route::post('/quote/uploads', [QuoteChunkUploadController::class, 'init'])
        ->name('quote.uploads.init');
    Route::post('/quote/uploads/{uuid}/chunk', [QuoteChunkUploadController::class, 'chunk'])
        ->name('quote.uploads.chunk');
});

Route::get('/preview/page/{page}', PagePreviewController::class)
    ->middleware(['signed', 'auth'])
    ->name('pages.preview');

Route::get('/{slug}', PageController::class)
    ->where('slug', '^(?!admin$|video$|it$).+')
    ->name('front.page');
