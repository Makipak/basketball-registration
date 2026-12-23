<?php

use App\Enums\PaymentStatus;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

const SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v1/transactions';
const STATUS_URL = 'https://api.sandbox.midtrans.com/v2/*';

beforeEach(function () {
    $this->withoutVite();

    config([
        'midtrans.enabled' => true,
        'midtrans.is_production' => false,
        'midtrans.server_key' => 'SB-Mid-server-test-key',
        'midtrans.client_key' => 'SB-Mid-client-test-key',
        'midtrans.registration_fee' => 450000,
        'midtrans.expiry_minutes' => 1440,
        'midtrans.auto_approve' => false,
    ]);
});

function formInput(array $overrides = []): array
{
    return array_merge([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '0812-3456-7890',
        'age' => 17,
        'school' => 'SMA Negeri 1 Serang',
    ], $overrides);
}

function midtransOrder(array $overrides = []): Registration
{
    return Registration::create(array_merge([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'program' => 'Member',
        'age' => 17,
        'school' => 'SMA Negeri 1 Serang',
        'status' => 'pending',
        'payment_method' => 'midtrans',
        'payment_status' => PaymentStatus::Unpaid,
        'amount' => 450000,
        'order_id' => 'ROAR-TEST-1',
        'snap_token' => 'snap-token-abc',
        'payment_expires_at' => now()->addDay(),
    ], $overrides));
}

function signed(array $payload): array
{
    $payload['signature_key'] = $payload['signature_key'] ?? hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'),
    );

    return $payload;
}

function notification(Registration $registration, array $overrides = []): array
{
    return signed(array_merge([
        'order_id' => $registration->order_id,
        'status_code' => '200',
        'gross_amount' => '450000.00',
        'transaction_status' => 'settlement',
        'fraud_status' => 'accept',
        'payment_type' => 'bank_transfer',
        'transaction_id' => 'trx-001',
    ], $overrides));
}

// ---------------------------------------------------------------------------
// Form pendaftaran
// ---------------------------------------------------------------------------

it('membuat order Midtrans dan mengarahkan ke halaman pembayaran', function () {
    Http::fake([SNAP_URL => Http::response(['token' => 'snap-token-123'], 201)]);

    // "amount" dari browser harus diabaikan; nominal selalu dari server.
    $response = $this->post('/program/member', formInput(['amount' => 1]));

    $registration = Registration::firstOrFail();

    expect($registration->payment_method)->toBe('midtrans')
        ->and($registration->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($registration->amount)->toBe(450000)
        ->and($registration->snap_token)->toBe('snap-token-123')
        ->and($registration->order_id)->toStartWith('ROAR-')
        ->and($registration->phone)->toBe('081234567890')
        ->and($registration->payment_proof_url)->toBe('#');

    $response->assertRedirect(route('payment.show', ['orderId' => $registration->order_id]));

    Http::assertSent(function (HttpRequest $request) use ($registration) {
        return $request->url() === SNAP_URL
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test-key:'))
            && $request['transaction_details']['order_id'] === $registration->order_id
            && $request['transaction_details']['gross_amount'] === 450000
            && $request['item_details'][0]['price'] === 450000
            && $request['expiry'] === ['unit' => 'minute', 'duration' => 1440]
            && $request['customer_details']['email'] === 'budi@example.com';
    });
});

it('expires a Snap order after the configured number of minutes', function () {
    $this->travelTo(now()->startOfSecond());
    config(['midtrans.expiry_minutes' => 1]);
    Http::fake([SNAP_URL => Http::response(['token' => 'snap-token-123'], 201)]);

    $start = now();
    $this->post('/program/member', formInput())->assertRedirect();

    $registration = Registration::firstOrFail();
    expect($registration->payment_expires_at->equalTo($start->copy()->addMinute()))->toBeTrue();

    Http::assertSent(fn (HttpRequest $request) => $request['expiry'] === [
        'unit' => 'minute',
        'duration' => 1,
    ]);
});

it('tidak menyimpan pendaftaran bila Midtrans menolak', function () {
    Http::fake([SNAP_URL => Http::response(['error_messages' => ['Access denied']], 401)]);

    $this->post('/program/member', formInput())->assertSessionHasErrors('payment');

    expect(Registration::count())->toBe(0);
});

it('tetap memakai alur transfer manual saat Midtrans nonaktif', function () {
    config(['midtrans.enabled' => false]);
    Storage::fake('local');
    Http::fake();

    $this->post('/program/member', formInput())->assertSessionHasErrors('payment_proof');
    expect(Registration::count())->toBe(0);

    $this->post('/program/member', formInput(['payment_proof' => UploadedFile::fake()->image('bukti.jpg')]))
        ->assertSessionHasNoErrors();

    $registration = Registration::firstOrFail();
    expect($registration->payment_method)->toBe('manual')
        ->and($registration->payment_status)->toBeNull();

    Http::assertNothingSent();
});

it('menganggap Midtrans nonaktif bila key belum diisi walau flag menyala', function () {
    config(['midtrans.server_key' => null]);
    Http::fake();

    $this->post('/program/member', formInput())->assertSessionHasErrors('payment_proof');

    Http::assertNothingSent();
});

// ---------------------------------------------------------------------------
// Webhook
// ---------------------------------------------------------------------------

it('menandai lunas saat notifikasi settlement valid masuk', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration))->assertOk();

    $registration->refresh();
    expect($registration->payment_status)->toBe(PaymentStatus::Paid)
        ->and($registration->paid_at)->not->toBeNull()
        ->and($registration->payment_type)->toBe('bank_transfer')
        ->and($registration->transaction_id)->toBe('trx-001')
        ->and($registration->status)->toBe('pending'); // menunggu approve admin
});

it('otomatis approve bila MIDTRANS_AUTO_APPROVE aktif', function () {
    config(['midtrans.auto_approve' => true]);
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration))->assertOk();

    expect($registration->fresh()->status)->toBe('approved');
});

it('menolak notifikasi dengan signature salah', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration, ['signature_key' => 'palsu']))
        ->assertForbidden();

    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
});

it('menolak semua notifikasi bila server key kosong', function () {
    config(['midtrans.server_key' => '']);
    $registration = midtransOrder();

    // Penyerang menghitung signature dengan key kosong
    $this->postJson('/midtrans/notification', notification($registration))->assertForbidden();

    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
});

it('mengabaikan notifikasi bila nominal tidak sama', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration, ['gross_amount' => '1000.00']))
        ->assertOk();

    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Unpaid);
});

it('tidak menurunkan status lunas karena notifikasi pending yang terlambat', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration))->assertOk();
    $this->postJson('/midtrans/notification', notification($registration, ['transaction_status' => 'pending']))->assertOk();

    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('menjawab 200 untuk order asing agar Midtrans tidak mengulang', function () {
    $payload = signed([
        'order_id' => 'APLIKASI-LAIN-99',
        'status_code' => '200',
        'gross_amount' => '100000.00',
        'transaction_status' => 'settlement',
    ]);

    $this->postJson('/midtrans/notification', $payload)->assertOk();
});

it('memproses capture kartu kredit: challenge dulu, lalu lunas', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration, [
        'transaction_status' => 'capture', 'fraud_status' => 'challenge', 'payment_type' => 'credit_card',
    ]))->assertOk();
    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Challenge);

    $this->postJson('/midtrans/notification', notification($registration, [
        'transaction_status' => 'settlement', 'payment_type' => 'credit_card',
    ]))->assertOk();
    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('menandai kedaluwarsa dan tidak bisa hidup lagi', function () {
    $registration = midtransOrder();

    $this->postJson('/midtrans/notification', notification($registration, ['transaction_status' => 'expire', 'status_code' => '407']))->assertOk();
    $this->postJson('/midtrans/notification', notification($registration))->assertOk();

    expect($registration->fresh()->payment_status)->toBe(PaymentStatus::Expired);
});

// ---------------------------------------------------------------------------
// Halaman pembayaran
// ---------------------------------------------------------------------------

it('menyinkronkan status dari Midtrans saat halaman bayar dibuka', function () {
    $registration = midtransOrder();

    Http::fake([STATUS_URL => Http::response([
        'order_id' => 'ROAR-TEST-1',
        'status_code' => '200',
        'gross_amount' => '450000.00',
        'transaction_status' => 'settlement',
        'payment_type' => 'qris',
    ])]);

    $this->get('/program/member/pay/ROAR-TEST-1')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('program/Payment')
            ->where('registration.payment_status', 'paid')
            ->where('snapToken', null)
            ->where('canRetry', false));

    expect($registration->fresh()->payment_type)->toBe('qris');
});

it('menampilkan token Snap untuk order yang belum dibayar', function () {
    midtransOrder();

    Http::fake([STATUS_URL => Http::response(['status_code' => '404', 'status_message' => 'Transaction doesn\'t exist.'])]);

    $this->get('/program/member/pay/ROAR-TEST-1')
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.payment_status', 'unpaid')
            ->where('snapToken', 'snap-token-abc')
            ->where('clientKey', 'SB-Mid-client-test-key')
            ->where('snapJsUrl', 'https://app.sandbox.midtrans.com/snap/snap.js'));
});

it('tetap bisa dibuka walau Midtrans sedang bermasalah', function () {
    midtransOrder();

    Http::fake([STATUS_URL => Http::response('boom', 500)]);

    $this->get('/program/member/pay/ROAR-TEST-1')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('registration.payment_status', 'unpaid'));
});

it('menandai order yang tidak pernah dibuka sebagai kedaluwarsa', function () {
    midtransOrder(['payment_expires_at' => now()->subMinute()]);

    Http::fake([STATUS_URL => Http::response(['status_code' => '404'])]);

    $this->get('/program/member/pay/ROAR-TEST-1')
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.payment_status', 'expired')
            ->where('snapToken', null)
            ->where('canRetry', true));
});

it('404 untuk order yang tidak ada atau pendaftaran manual', function () {
    Registration::create([
        'name' => 'Manual', 'phone' => '081234567890', 'program' => 'Member', 'age' => 17,
        'school' => 'SMA', 'status' => 'pending', 'order_id' => 'ROAR-MANUAL',
    ]);

    $this->get('/program/member/pay/TIDAK-ADA')->assertNotFound();
    $this->get('/program/member/pay/ROAR-MANUAL')->assertNotFound();
});

it('membuat order baru untuk pembayaran yang kedaluwarsa', function () {
    $registration = midtransOrder(['payment_status' => PaymentStatus::Expired]);

    Http::fake([SNAP_URL => Http::response(['token' => 'snap-token-baru'], 201)]);

    $response = $this->post('/program/member/pay/ROAR-TEST-1/retry');

    $registration->refresh();
    expect($registration->order_id)->not->toBe('ROAR-TEST-1')
        ->and($registration->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($registration->snap_token)->toBe('snap-token-baru');

    $response->assertRedirect(route('payment.show', ['orderId' => $registration->order_id]));
});

it('menolak retry untuk order yang sudah lunas', function () {
    midtransOrder(['payment_status' => PaymentStatus::Paid]);
    Http::fake();

    $this->post('/program/member/pay/ROAR-TEST-1/retry')->assertStatus(422);

    Http::assertNothingSent();
});

// ---------------------------------------------------------------------------
// Admin
// ---------------------------------------------------------------------------

it('hanya menampilkan transfer manual dan order Midtrans yang lunas di daftar admin', function () {
    midtransOrder(['order_id' => 'ROAR-UNPAID']);
    midtransOrder(['order_id' => 'ROAR-PAID', 'payment_status' => PaymentStatus::Paid]);
    Registration::create([
        'name' => 'Manual', 'phone' => '081234567890', 'program' => 'Member', 'age' => 17,
        'school' => 'SMA', 'status' => 'pending',
    ]);

    $this->actingAs(User::factory()->create())
        ->get('/admin/manage-member')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Register/Manage-member')
            ->has('registrations', 2));
});

it('tidak boleh meng-approve pendaftar Midtrans yang belum lunas', function () {
    $registration = midtransOrder();

    $this->actingAs(User::factory()->create())
        ->post("/admin/registrations/{$registration->id}/accept")
        ->assertSessionHas('error');

    expect($registration->fresh()->status)->toBe('pending');

    $registration->update(['payment_status' => PaymentStatus::Paid]);

    $this->actingAs(User::factory()->create())
        ->post("/admin/registrations/{$registration->id}/accept");

    expect($registration->fresh()->status)->toBe('approved');
});

it('tidak membocorkan snap token ke halaman admin', function () {
    $registration = midtransOrder(['payment_status' => PaymentStatus::Paid]);

    $this->actingAs(User::factory()->create())
        ->get("/admin/registration-detail/{$registration->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.order_id', 'ROAR-TEST-1')
            ->missing('registration.snap_token'));
});
