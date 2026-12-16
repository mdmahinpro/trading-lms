<?php

use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\VipController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::get('/faq', [FaqController::class, 'index'])->name('faq');

Route::get('/p/{key}', [PageController::class, 'show'])->name('page');

// VIP status checker (core feature) — result states only, never leaks list.
Route::post('/vip/check', [VipController::class, 'check'])->name('vip.check')->middleware('throttle:10,1');

// Chat widget endpoints (AJAX polling — shared-hosting safe)
Route::post('/chat/ticket', [ChatController::class, 'createTicket'])->name('chat.ticket')->middleware('throttle:5,1');
Route::post('/chat/ai', [ChatController::class, 'askAi'])->name('chat.ai')->middleware('throttle:20,1');

Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');

// Public certificate verification — an employer or partner must be able to
// check a certificate without an account.
Route::get('/verify/certificate', [CertificateController::class, 'verify'])
    ->name('certificates.verify.lookup')
    ->middleware('throttle:30,1');

Route::get('/verify/certificate/{number}', [CertificateController::class, 'verify'])
    ->name('certificates.verify')
    ->middleware('throttle:30,1');

// Live subscriber count (mirrors the reference's /api/youtube/subscribers).
Route::get('/api/youtube/subscribers', [\App\Http\Controllers\SeoController::class, 'youtubeSubscribers'])->name('api.youtube.subscribers');
