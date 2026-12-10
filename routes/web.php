<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Inertia\Inertia;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\NewsController;
use App\Models\NewsPost;

Route::get('/', fn () => Inertia::render('welcome', [
    'canRegister'    => Features::enabled(Features::registration()),
    // Kosong => welcome.tsx otomatis fallback ke dummyPosts
    'instagramPosts' => NewsPost::where('is_published', true)
        ->orderByDesc('posted_at')->take(6)->get()
        ->map(fn (NewsPost $p) => $p->toFeed()),
]))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::inertia('/about', 'About')->name('about');
Route::inertia('/schedule', 'Schedule')->name('schedule');
Route::inertia('/coach', 'Coach')->name('coach');
Route::inertia('/faq', 'Faq')->name('faq');
Route::inertia('/program', 'Program')->name('program');

// HAPUS BAGIAN INI (Karena sudah diganti oleh Controller di bawah):
// Route::inertia('/admin/manage-member', 'Admin/Manage-member')... 

// GRUP ADMIN & BACKEND — seluruh /admin/* wajib login (auth) dan email terverifikasi
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {


    Route::get('/', function () {
        return Inertia::render('Admin/Dashboard', [
            'breadcrumbs' => [
                ['label' => 'Admin', 'href' => '#'],
                // Tetap gunakan nama route 'admin.dashboard' agar tidak merusak Link di frontend
                ['label' => 'Dashboard', 'href' => route('admin.dashboard')],
            ],
        ]);
    })->name('dashboard');



    // BAGIAN PENDAFTARAN (FOLDER: Pages/Admin/Register)
    // Menampilkan list calon member yang butuh verifikasi
    Route::get('/manage-member', [RegistrationController::class, 'index'])->name('manage-member');
    
    // Detail calon member (Ada tombol Approve/Reject)
    Route::get('/registration-detail/{id}', [RegistrationController::class, 'showRegistration'])->name('registration-detail');

    // Action untuk Approve/Reject
    Route::post('/registrations/{id}/accept', [RegistrationController::class, 'accept'])->name('registrations.accept');
    Route::post('/registrations/{id}/reject', [RegistrationController::class, 'reject'])->name('registrations.reject');

    // Bukti pembayaran (private) - hanya admin yang login
    Route::get('/registrations/{id}/proof', [RegistrationController::class, 'proof'])->name('registrations.proof');


    // BAGIAN MEMBER AKTIF (FOLDER: Pages/Admin)
    // Menampilkan list atlet yang sudah resmi/aktif
    Route::get('/member', [RegistrationController::class, 'memberIndex'])->name('member');
    
    // Detail atlet aktif (Tanpa tombol Approve/Reject)
    Route::get('/member-detail/{id}', [RegistrationController::class, 'showMember'])->name('member-detail');
    

    // ROUTE ANALYTICS (Halaman Chart.tsx)
    // Menggunakan DashboardController agar bisa memfilter status 'approved'
// ROUTE ANALYTICS (Halaman Chart.tsx)
// Menggunakan DashboardController agar bisa memfilter status 'approved'
Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');

    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
    Route::put('/schedule/{schedule}', [ScheduleController::class, 'update'])->name('schedule.update');
    Route::delete('/schedule/{schedule}', [ScheduleController::class, 'destroy'])->name('schedule.destroy');

    // LATEST NEWS (feed Instagram yang dikurasi admin)
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::post('/news', [NewsController::class, 'store'])->name('news.store');
    Route::put('/news/{news}', [NewsController::class, 'update'])->name('news.update');
    Route::delete('/news/{news}', [NewsController::class, 'destroy'])->name('news.destroy');

}); // Tutup dari Route::prefix('admin')







// Halaman Form (props: midtransEnabled, registrationFee)
Route::get('/program/member', [MemberController::class, 'create'])->name('member');

// Proses Kirim Form
// Publik & tanpa login -> dibatasi 6 percobaan / 10 menit / IP untuk mencegah spam & upload massal
Route::post('/program/member', [MemberController::class, 'store'])
    ->middleware('throttle:6,10')
    ->name('member.store');

// PEMBAYARAN MIDTRANS
// Halaman bayar (Snap popup). order_id berupa ULID acak; status disinkronkan dengan Midtrans saat dibuka.
Route::get('/program/member/pay/{orderId}', [PaymentController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('payment.show');

// Buat order baru bila order sebelumnya dibatalkan / kedaluwarsa
Route::post('/program/member/pay/{orderId}/retry', [PaymentController::class, 'retry'])
    ->middleware('throttle:6,10')
    ->name('payment.retry');

// Webhook "Payment Notification URL" dari Midtrans (tanpa CSRF; diamankan signature_key)
Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');

// SEO: robots.txt & sitemap.xml dinamis (public/robots.txt statis sudah dipindah)
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');

require __DIR__.'/settings.php';