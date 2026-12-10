<?php

use App\Http\Controllers\Admin\LetterTypeController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin: kelola akun & jenis surat. Organisasi di bawah (admin/Waka).
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('letter-types', LetterTypeController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    // Surat: status hanya berubah lewat ApprovalController -> LetterWorkflowService.
    Route::get('/letters/export', [LetterController::class, 'export'])->name('letters.export');
    Route::get('/letters/{letter}/preview', [LetterController::class, 'preview'])->name('letters.preview');
    Route::get('/letters/{letter}/pdf', [LetterController::class, 'downloadPdf'])->name('letters.pdf');
    Route::get('/letters/{letter}/file', [LetterController::class, 'downloadFile'])->name('letters.file.download');
    Route::get('/letters/{letter}/attachments/{attachment}/download', [LetterController::class, 'downloadAttachment'])->name('letters.attachments.download');
    Route::delete('/letters/{letter}/attachments/{attachment}', [LetterController::class, 'destroyAttachment'])->name('letters.attachments.destroy');
    Route::resource('letters', LetterController::class);

    Route::post('/letters/{letter}/submit', [ApprovalController::class, 'submit'])->name('letters.submit');
    Route::post('/letters/{letter}/forward', [ApprovalController::class, 'forward'])->name('letters.forward');
    Route::post('/letters/{letter}/approve', [ApprovalController::class, 'approve'])->name('letters.approve');
    Route::post('/letters/{letter}/revise', [ApprovalController::class, 'revise'])->name('letters.revise');
    Route::post('/letters/{letter}/reject', [ApprovalController::class, 'reject'])->name('letters.reject');
    Route::post('/letters/{letter}/print', [ApprovalController::class, 'print'])->name('letters.print');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Organisasi: admin semua tipe; Waka hanya ekskul + tugaskan pembina existing.
    Route::resource('organizations', OrganizationController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';
