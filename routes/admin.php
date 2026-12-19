<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Users & signup approvals
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/approve', [Admin\UserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [Admin\UserController::class, 'reject'])->name('users.reject');
    Route::post('/users/{user}/toggle-admin', [Admin\UserController::class, 'toggleAdmin'])->name('users.toggle-admin');

    // Enrollments & payments
    Route::get('/enrollments', [Admin\EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::post('/enrollments/{enrollment}/approve', [Admin\EnrollmentController::class, 'approve'])->name('enrollments.approve');
    Route::post('/enrollments/{enrollment}/reject', [Admin\EnrollmentController::class, 'reject'])->name('enrollments.reject');
    Route::post('/payments/{payment}/verify', [Admin\EnrollmentController::class, 'verifyPayment'])->name('payments.verify');
    Route::post('/payments/{payment}/reject', [Admin\EnrollmentController::class, 'rejectPayment'])->name('payments.reject');

    // Courses & curriculum
    Route::resource('courses', Admin\CourseController::class)->except('show');
    Route::post('/courses/{course}/sync-youtube', [Admin\CourseController::class, 'syncYoutube'])->name('courses.sync-youtube');
    Route::post('/courses/{course}/modules', [Admin\ModuleController::class, 'store'])->name('modules.store');
    Route::put('/modules/{module}', [Admin\ModuleController::class, 'update'])->name('modules.update');
    Route::delete('/modules/{module}', [Admin\ModuleController::class, 'destroy'])->name('modules.destroy');
    Route::post('/modules/{module}/lessons', [Admin\LessonController::class, 'store'])->name('lessons.store');
    Route::put('/lessons/{lesson}', [Admin\LessonController::class, 'update'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [Admin\LessonController::class, 'destroy'])->name('lessons.destroy');
    // One-click: paste any YouTube link → save the video ID (+ title/duration when API key set).
    Route::post('/modules/{module}/lessons/quick', [Admin\LessonController::class, 'quickSave'])->name('lessons.quick');
    Route::post('/lessons/{lesson}/quick', [Admin\LessonController::class, 'quickUpdate'])->name('lessons.quick-update');

    // Course editor JSON API — powers the admin course editor so saving
    // patches the page in place instead of reloading it.
    Route::prefix('editor')->name('editor.')->group(function () {
        Route::get('/courses/{course}', [Admin\CourseEditorController::class, 'show'])->name('courses.show');
        Route::put('/courses/{course}', [Admin\CourseEditorController::class, 'updateCourse'])->name('courses.update');
        Route::post('/courses/{course}/modules', [Admin\CourseEditorController::class, 'storeModule'])->name('modules.store');
        Route::post('/courses/{course}/sync-youtube', [Admin\CourseEditorController::class, 'syncYoutube'])->name('courses.sync-youtube');
        Route::put('/modules/{module}', [Admin\CourseEditorController::class, 'updateModule'])->name('modules.update');
        Route::delete('/modules/{module}', [Admin\CourseEditorController::class, 'destroyModule'])->name('modules.destroy');
        Route::post('/modules/{module}/lessons', [Admin\CourseEditorController::class, 'storeLesson'])->name('lessons.store');
        Route::put('/lessons/{lesson}', [Admin\CourseEditorController::class, 'updateLesson'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [Admin\CourseEditorController::class, 'destroyLesson'])->name('lessons.destroy');
    });

    // VIP members + CSV import
    Route::get('/vip', [Admin\VipController::class, 'index'])->name('vip.index');
    Route::post('/vip', [Admin\VipController::class, 'store'])->name('vip.store');
    Route::put('/vip/{vipMember}', [Admin\VipController::class, 'update'])->name('vip.update');
    Route::delete('/vip/{vipMember}', [Admin\VipController::class, 'destroy'])->name('vip.destroy');
    Route::post('/vip/import', [Admin\VipController::class, 'import'])->name('vip.import');

    // Support tickets
    Route::get('/tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/status', [Admin\TicketController::class, 'status'])->name('tickets.status');

    // Content
    Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
    Route::resource('faqs', Admin\FaqController::class)->except('show');
    Route::get('/pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
    Route::get('/messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/{message}/toggle', [Admin\ContactMessageController::class, 'toggle'])->name('messages.toggle');

    // Settings (batch date, stats, links, brand …)
    Route::get('/settings', [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/image', [Admin\SettingController::class, 'uploadImage'])->name('settings.image');

    // YouTube — the video times, the API key, and the playlist import.
    Route::get('/youtube', [Admin\YouTubeController::class, 'index'])->name('youtube.index');
    Route::post('/youtube/key', [Admin\YouTubeController::class, 'saveKey'])->name('youtube.key');
    Route::post('/youtube/backfill', [Admin\YouTubeController::class, 'backfill'])->name('youtube.backfill');

    // System Status — the plain-language health screen and the safe actions
    // a non-technical site owner can take (maintenance, backup, test email).
    Route::get('/system', [Admin\SystemStatusController::class, 'index'])->name('system.index');
    Route::post('/system/maintenance', [Admin\SystemStatusController::class, 'toggleMaintenance'])->name('system.maintenance');
    Route::post('/system/backup', [Admin\SystemStatusController::class, 'runBackup'])->name('system.backup');
    Route::post('/system/backup/verify', [Admin\SystemStatusController::class, 'verifyBackup'])->name('system.backup.verify');
    Route::post('/system/certificates', [Admin\SystemStatusController::class, 'regenerateCertificates'])->name('system.certificates');
    Route::post('/system/test-email', [Admin\SystemStatusController::class, 'sendTestEmail'])->name('system.test-email');

    // RAG document
    Route::get('/rag', [Admin\RagController::class, 'index'])->name('rag.index');
    Route::post('/rag', [Admin\RagController::class, 'store'])->name('rag.store');
    Route::post('/rag/text', [Admin\RagController::class, 'storeText'])->name('rag.text');
    Route::put('/rag/settings', [Admin\RagController::class, 'updateSettings'])->name('rag.settings');
});
