<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-courses', [DashboardController::class, 'myCourses'])->name('my.courses');

    Route::get('/my-account', [MyAccountController::class, 'edit'])->name('account.edit');
    Route::put('/my-account', [MyAccountController::class, 'update'])->name('account.update');
    Route::put('/my-account/password', [MyAccountController::class, 'updatePassword'])->name('account.password');

    // Enrollment request + manual payment submission
    Route::post('/enroll/{course:slug}', [EnrollmentController::class, 'store'])->name('enroll.store')->middleware('throttle:10,1');
    Route::post('/enroll/{course:slug}/payment', [EnrollmentController::class, 'payment'])->name('enroll.payment')->middleware('throttle:10,1');

    // Lesson player
    Route::get('/learn/{course:slug}', [LearnController::class, 'show'])->name('learn.show');
    Route::get('/learn/{course:slug}/{lesson}', [LearnController::class, 'lesson'])->name('learn.lesson');
    Route::post('/learn/progress', [LearnController::class, 'progress'])->name('learn.progress')->middleware('throttle:60,1');

    // Certificates
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::post('/certificates/{course:slug}', [CertificateController::class, 'store'])->name('certificates.store');
    Route::get('/certificates/{certificate}/download', [CertificateController::class, 'download'])->name('certificates.download');

    // Billing and receipts
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/{enrollment}/receipt', [BillingController::class, 'receipt'])->name('billing.receipt');

    // Support portal
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportController::class, 'store'])->name('support.store')->middleware('throttle:5,1');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply')->middleware('throttle:20,1');
});
