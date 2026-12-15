<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookReviewModerationController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\GuestbookController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\UserPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetLinkController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetLinkController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update.reset');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/buku-tamu', [GuestbookController::class, 'index'])->name('guestbook.index');
    Route::post('/buku-tamu/kunjungan', [GuestbookController::class, 'store'])
        ->middleware('role:member,dosen')
        ->name('guestbook.store');

    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/books/{book}/content', [BookController::class, 'content'])
        ->whereNumber('book')
        ->name('books.content');
    Route::get('/books/{book}', [BookController::class, 'show'])->whereNumber('book')->name('books.show');
    Route::get('/books/{book}/reviews', [BookController::class, 'reviews'])->name('books.reviews');
    Route::post('/books/{book}/reviews', [BookController::class, 'storeReview'])->name('books.reviews.store');
    Route::get('/user/transactions', [UserPortalController::class, 'transactions'])
        ->middleware('role:member,dosen')
        ->name('user.transactions');
    Route::post('/books/{book}/favorite', [UserPortalController::class, 'toggleFavorite'])->name('books.favorite');
    Route::post('/books/{book}/borrow', [BorrowingController::class, 'borrowAsUser'])->name('books.borrow');
    Route::get('/books/{book}/read', [BookController::class, 'read'])->name('books.read');
    Route::get('/borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
    Route::get('/borrowings/{borrowing}', [BorrowingController::class, 'show'])->whereNumber('borrowing')->name('borrowings.show');
    Route::post('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnAsUser'])->name('borrowings.return');
    Route::get('/returns', [BorrowingController::class, 'returns'])->name('returns.index');
    Route::get('/user/dashboard', [DashboardController::class, 'index'])->name('user.dashboard');
    Route::get('/user/borrowings', [UserPortalController::class, 'borrowings'])->name('user.borrowings');
    Route::get('/user/fines', [UserPortalController::class, 'fines'])->name('user.fines');
    Route::get('/absensi/sesi/{pertemuan}/{kode_absensi}', [AbsensiController::class, 'checkInForm'])
        ->whereNumber('pertemuan')
        ->where('kode_absensi', '[A-Z0-9]{8}')
        ->name('attendance.check-in.show');
    Route::post('/absensi/sesi/{pertemuan}/{kode_absensi}', [AbsensiController::class, 'checkIn'])
        ->whereNumber('pertemuan')
        ->where('kode_absensi', '[A-Z0-9]{8}')
        ->middleware('throttle:10,1')
        ->name('attendance.check-in.store');
    Route::get('/profile', [UserPortalController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [UserPortalController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/admin/absensi', [AbsensiController::class, 'index'])->name('admin.attendance.index');
    Route::post('/admin/absensi/sesi', [AbsensiController::class, 'storeSession'])
        ->name('admin.attendance.sessions.store');
    Route::patch('/admin/absensi/sesi/{pertemuan}/status', [AbsensiController::class, 'toggleSession'])
        ->whereNumber('pertemuan')
        ->name('admin.attendance.sessions.toggle');
    Route::get('/admin/absensi/sesi/{pertemuan}/qr.svg', [AbsensiController::class, 'downloadAttendanceQr'])
        ->whereNumber('pertemuan')
        ->name('admin.attendance.sessions.qr');
    Route::get('/admin/absensi/sesi/{pertemuan}/qr.svg/preview', [AbsensiController::class, 'previewAttendanceQr'])
        ->whereNumber('pertemuan')
        ->name('admin.attendance.sessions.qr.preview');
    Route::get('/admin/absensi/sesi/{pertemuan}', [AbsensiController::class, 'show'])
        ->whereNumber('pertemuan')
        ->name('admin.attendance.sessions.show');
    Route::get('/admin/website-qr.svg', [AbsensiController::class, 'downloadWebsiteQr'])
        ->name('admin.website.qr');
    Route::get('/admin/website-qr.svg/preview', [AbsensiController::class, 'previewWebsiteQr'])
        ->name('admin.website.qr.preview');
    Route::get('/admin/books', [BookController::class, 'manage'])->name('books.manage');
    Route::get('/admin/guestbook/qr-code/preview', [GuestbookController::class, 'previewQr'])
        ->name('guestbook.qr.preview');
    Route::get('/admin/guestbook/qr-code', [GuestbookController::class, 'downloadQr'])
        ->name('guestbook.qr.download');
    Route::get('/admin/users', [AdminPortalController::class, 'users'])->name('admin.users.index');
    Route::get('/admin/fines', [AdminPortalController::class, 'fines'])->name('admin.fines.index');
    Route::get('/admin/reports', [AdminPortalController::class, 'reports'])->name('admin.reports.index');
    Route::get('/admin/borrowings/export', [BorrowingController::class, 'export'])
        ->name('borrowings.export');
    Route::get('/admin/borrowings/export/pdf', [BorrowingController::class, 'exportPdf'])
        ->name('borrowings.export.pdf');
    Route::get('/admin/reviews', [BookReviewModerationController::class, 'index'])->name('admin.reviews.index');
    Route::patch('/admin/reviews/{review}/visibility', [BookReviewModerationController::class, 'toggleVisibility'])
        ->whereNumber('review')
        ->name('admin.reviews.visibility');
    Route::resource('books', BookController::class)->except(['index', 'show']);
    Route::resource('categories', CategoryController::class);
    Route::resource('borrowings', BorrowingController::class)->except(['index', 'show']);
    Route::resource('mahasiswa', MahasiswaController::class);
    Route::resource('dosen', DosenController::class);
});
