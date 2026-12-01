<?php

use App\Http\Controllers\Admin\QuoteAttachmentDownloadController;
use App\Http\Controllers\Api\QuoteChunkUploadController;
use App\Http\Controllers\Front\BlogController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\DivisionHomeController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\PaymentController;
use App\Http\Controllers\Front\PayPalController;
use App\Http\Controllers\Front\PortfolioController;
use App\Http\Controllers\Front\QuoteController;
use App\Http\Controllers\Front\RobotsController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\UploadFilesController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\Webhooks\PayPalWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', RobotsController::class)->name('front.robots');
Route::get('/sitemap.xml', SitemapController::class)->name('front.sitemap');

Route::get('/', DivisionHomeController::class)->name('front.home');
Route::get('/video', DivisionHomeController::class)->name('front.video');
Route::get('/it', DivisionHomeController::class)->name('front.it');

Route::get('/get-a-quote', QuoteController::class)->name('front.quote');
Route::get('/{prefix}/get-a-quote', QuoteController::class)
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.quote');

Route::get('/contact', ContactController::class)->name('front.contact');
Route::get('/{prefix}/contact', ContactController::class)
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.contact');

Route::get('/upload-files', UploadFilesController::class)->name('front.upload-files');
Route::get('/{prefix}/upload-files', UploadFilesController::class)
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.upload-files');

Route::get('/blog', [BlogController::class, 'index'])->name('front.blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('front.blog.show');
Route::get('/{prefix}/blog', [BlogController::class, 'index'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.blog');
Route::get('/{prefix}/blog/{slug}', [BlogController::class, 'showForDivision'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.blog.show');

Route::get('/portfolio', PortfolioController::class)->name('front.portfolio');
Route::get('/{prefix}/portfolio', PortfolioController::class)
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.portfolio');

Route::get('/payment', [PaymentController::class, 'show'])->name('front.payment');
Route::get('/payment/success', [PaymentController::class, 'success'])->name('front.payment.success');
Route::get('/payment/cancelled', [PaymentController::class, 'cancelled'])->name('front.payment.cancelled');
Route::get('/payment/failed', [PaymentController::class, 'failed'])->name('front.payment.failed');
Route::get('/payment/paypal/return', [PayPalController::class, 'return'])->name('front.payment.paypal.return');
Route::get('/payment/paypal/cancel', [PayPalController::class, 'cancel'])->name('front.payment.paypal.cancel');

Route::get('/{prefix}/payment', [PaymentController::class, 'show'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment');
Route::get('/{prefix}/payment/success', [PaymentController::class, 'success'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment.success');
Route::get('/{prefix}/payment/cancelled', [PaymentController::class, 'cancelled'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment.cancelled');
Route::get('/{prefix}/payment/failed', [PaymentController::class, 'failed'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment.failed');
Route::get('/{prefix}/payment/paypal/return', [PayPalController::class, 'return'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment.paypal.return');
Route::get('/{prefix}/payment/paypal/cancel', [PayPalController::class, 'cancel'])
    ->whereIn('prefix', ['video', 'it'])
    ->name('front.division.payment.paypal.cancel');

Route::post('/webhooks/paypal', PayPalWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.paypal');

Route::post('/quote/uploads', [QuoteChunkUploadController::class, 'init'])
    ->middleware('throttle:quote-upload-init')
    ->name('quote.uploads.init');
Route::post('/quote/uploads/{uuid}/chunk', [QuoteChunkUploadController::class, 'chunk'])
    ->middleware('throttle:quote-upload-chunk')
    ->name('quote.uploads.chunk');

Route::middleware('auth')->group(function (): void {
    Route::get('/internal/quote-attachments/{quoteRequest}/{media}', QuoteAttachmentDownloadController::class)
        ->name('admin.quote-attachments.download');
});

Route::get('/preview/page/{page}', PagePreviewController::class)
    ->middleware(['signed', 'auth'])
    ->name('pages.preview');

Route::get('/{slug}/', PageController::class)
    ->where('slug', '^(?!admin$|video$|it$).+')
    ->name('front.page');
