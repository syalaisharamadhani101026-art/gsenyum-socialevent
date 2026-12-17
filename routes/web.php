<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AccountingReportController;
use App\Http\Controllers\Admin\BanquetInquiryController;
use App\Http\Controllers\Admin\BanquetPackageController as AdminBanquetPackageController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventCategoryController;
use App\Http\Controllers\Admin\EventExpenseController;
use App\Http\Controllers\Admin\EventFinanceReviewController;
use App\Http\Controllers\Admin\EventMasterController;
use App\Http\Controllers\Admin\EventScheduleController;
use App\Http\Controllers\Admin\JournalEntryController;
use App\Http\Controllers\Admin\PlannedModuleController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\RevenueAccountingController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\BanquetPackageController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\EmailVerificationController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventHelpController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReservationLookupController;
use App\Http\Controllers\ReservationRecoveryController;
use App\Http\Controllers\ReservationTicketPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'home'])->name('home');
Route::get('/paket', [BanquetPackageController::class, 'index'])->name('packages.index');
Route::post('/paket/inquiry', [BanquetPackageController::class, 'inquiry'])->middleware('throttle:10,1')->name('packages.inquiry');
Route::view('/poster', 'poster')->name('poster');
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return back(fallback: route('home'));
})->name('lang.switch');
Route::get('/acara', [EventController::class, 'index'])->name('events.index');
Route::get('/acara/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/acara/{slug}/reservasi', [ReservationController::class, 'create'])->name('reservations.create');
Route::post('/acara/{slug}/reservasi/ringkasan', [ReservationController::class, 'preview'])->name('reservations.preview');
Route::get('/reservasi/ringkasan/{token}', [ReservationController::class, 'summary'])->whereUuid('token')->name('reservations.summary');
Route::post('/reservasi/konfirmasi/{token}', [ReservationController::class, 'store'])->whereUuid('token')->name('reservations.store');
Route::get('/reservasi/hasil', [ReservationController::class, 'result'])->name('reservations.result');
Route::get('/reservasi/{reservation}/e-ticket', ReservationTicketPdfController::class)
    ->whereNumber('reservation')->middleware('throttle:20,1')->name('reservations.tickets.download');
Route::get('/cek-reservasi', [ReservationLookupController::class, 'create'])->name('reservations.lookup');
Route::get('/lupa-kode-reservasi', [ReservationRecoveryController::class, 'create'])->name('reservations.recovery.create');
Route::post('/lupa-kode-reservasi', [ReservationRecoveryController::class, 'store'])->middleware('throttle:reservation-recovery')->name('reservations.recovery.store');
Route::get('/pulihkan-reservasi/{token}', [ReservationRecoveryController::class, 'show'])->where('token', '[a-f0-9]{64}')
    ->middleware('throttle:30,1')->name('reservations.recovery.show');
Route::post('/pulihkan-reservasi', [ReservationRecoveryController::class, 'consume'])->middleware('throttle:20,1')->name('reservations.recovery.consume');
Route::get('/reservasi/pilihan-pemulihan', [ReservationRecoveryController::class, 'choices'])->name('reservations.recovery.choices');
Route::post('/reservasi/pilihan-pemulihan', [ReservationRecoveryController::class, 'select'])->name('reservations.recovery.select');
Route::post('/bantuan-acara', EventHelpController::class)->middleware('throttle:event-help')->name('event-help');
Route::post('/cek-reservasi', [ReservationLookupController::class, 'store'])->middleware('throttle:reservation-lookup')->name('reservations.lookup.store');
Route::post('/reservasi/{reservation}/bayar', [PaymentController::class, 'store'])->middleware('throttle:20,1')->name('payments.store');
Route::get('/reservasi/{reservation}/pembayaran', [PaymentController::class, 'show'])->name('payments.show');
Route::post('/reservasi/{reservation}/periksa-pembayaran', [PaymentController::class, 'check'])->middleware('throttle:20,1')->name('payments.check');
Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('payments.webhook');

// Autentikasi dan Dashboard Pelanggan
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [CustomerAuthController::class, 'login'])->name('login.attempt');
    Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [CustomerAuthController::class, 'register'])->name('register.store');
});

Route::get('/verifikasi-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->whereNumber('id')->name('verification.verify');

Route::middleware('auth')->group(function (): void {
    Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verification.send');
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->middleware('verified')->name('customer.dashboard');
    Route::get('/dashboard/reservasi/{reservation}', [CustomerDashboardController::class, 'showReservation'])
        ->middleware('verified')->name('customer.reservations.show');
    Route::get('/dashboard/pengajuan/{inquiry}', [CustomerDashboardController::class, 'showInquiry'])
        ->middleware('verified')->name('customer.inquiries.show');
    Route::post('/keluar', [CustomerAuthController::class, 'logout'])->name('logout');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    });
    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/jurnal-umum', [AccountingReportController::class, 'journal'])->name('reports.journal');
        Route::get('/jurnal-umum/{journal}', [JournalEntryController::class, 'show'])->name('journals.show');
        Route::get('/buku-besar', [AccountingReportController::class, 'ledger'])->name('reports.ledger');
        Route::get('/laporan-beban', [AccountingReportController::class, 'expenses'])->name('reports.expenses');
        Route::get('/laporan-pendapatan', [AccountingReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('/laporan-pendapatan/{journal}', [AccountingReportController::class, 'revenueShow'])->name('reports.revenue.show');
        Route::get('/laporan-laba-rugi', [AccountingReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::resource('daftar-akun', AccountController::class)->parameters(['daftar-akun' => 'account'])->names('accounts')->except(['show']);
        Route::resource('kategori-acara', EventCategoryController::class)->parameters(['kategori-acara' => 'category'])->names('categories')->except(['show']);
        Route::get('/pemetaan-jurnal', [RevenueAccountingController::class, 'edit'])->name('revenue-mapping.edit');
        Route::put('/pemetaan-jurnal', [RevenueAccountingController::class, 'update'])->name('revenue-mapping.update');
        Route::post('/pembayaran-midtrans/{payment}/posting-jurnal', [RevenueAccountingController::class, 'retry'])->name('payments.post-journal');
        Route::resource('beban-acara', EventExpenseController::class)->parameters(['beban-acara' => 'expense'])->names('expenses')->except(['destroy']);
        Route::post('/beban-acara/{expense}/posting', [EventExpenseController::class, 'post'])->name('expenses.post');
        Route::get('/inquiry-paket', [BanquetInquiryController::class, 'index'])->name('packages.inquiries');
        Route::get('/inquiry-paket/{inquiry}', [BanquetInquiryController::class, 'show'])->name('packages.inquiries.show');
        Route::post('/inquiry-paket/{inquiry}/status', [BanquetInquiryController::class, 'updateStatus'])->name('packages.inquiries.status');
        Route::resource('master-paket', AdminBanquetPackageController::class)
            ->parameters(['master-paket' => 'package'])->names('packages.master')->except(['destroy']);
        Route::patch('/master-paket/{package}/status', [AdminBanquetPackageController::class, 'status'])->name('packages.master.status');
        Route::get('/validasi-tiket', [CheckinController::class, 'index'])->name('checkin.index');
        Route::post('/validasi-tiket/cari', [CheckinController::class, 'lookup'])->name('checkin.lookup');
        Route::post('/validasi-tiket/konfirmasi', [CheckinController::class, 'confirm'])->name('checkin.confirm');
        Route::post('/validasi-tiket/{ticket}/batal', [CheckinController::class, 'undo'])->name('checkin.undo');
        Route::get('/reservasi', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservasi/{reservation}', [AdminReservationController::class, 'show'])->name('reservations.show');
        Route::get('/pembayaran-midtrans', [App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran-midtrans/{payment}/verifikasi', [App\Http\Controllers\Admin\PaymentController::class, 'check'])->name('payments.check');
        Route::post('/pembayaran-midtrans/{payment}/batalkan', [App\Http\Controllers\Admin\PaymentController::class, 'cancel'])->middleware('throttle:20,1')->name('payments.cancel');
        Route::resource('master-acara', EventMasterController::class)
            ->parameters(['master-acara' => 'master'])->names('masters')->except(['show']);
        Route::resource('jadwal-acara', EventScheduleController::class)
            ->parameters(['jadwal-acara' => 'schedule'])->names('schedules')->except(['destroy']);
        Route::post('/jadwal-acara/{schedule}/konfirmasi-terlaksana', [EventScheduleController::class, 'complete'])->name('schedules.complete');
        Route::post('/jadwal-acara/{schedule}/tinjau-keuangan', [EventFinanceReviewController::class, 'confirm'])->name('schedules.finance-review.confirm');
        Route::post('/jadwal-acara/{schedule}/buka-peninjauan', [EventFinanceReviewController::class, 'reopen'])->name('schedules.finance-review.reopen');
        Route::post('/jadwal-acara/{schedule}/publikasikan', [EventScheduleController::class, 'publish'])->name('schedules.publish');
        Route::post('/jadwal-acara/{schedule}/tutup-pendaftaran', [EventScheduleController::class, 'close'])->name('schedules.close');
        Route::get('/rencana/{module}', PlannedModuleController::class)->name('planned');
    });
    Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
});
