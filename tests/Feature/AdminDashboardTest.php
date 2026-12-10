<?php

use App\Models\Registration;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Carbon;

function makeReg(array $attrs = []): Registration
{
    return Registration::create(array_merge([
        'name' => 'Atlet '.fake()->unique()->numerify('###'),
        'email' => 'a@example.com',
        'phone' => '081234567890',
        'program' => 'Member',
        'age' => 14,
        'school' => 'SMP 1',
        'status' => 'pending',
        'payment_method' => 'manual',
    ], $attrs));
}

beforeEach(function () {
    config(['midtrans.registration_fee' => 450000]);
    $this->admin = User::factory()->create();
});

test('dashboard requires login', function () {
    $this->get('/admin')->assertRedirect('/login');
});

test('dashboard shows real counts, revenue and recent registrations', function () {
    // 2 approved (1 midtrans 450k, 1 manual tanpa amount -> fallback fee), 1 manual pending, 1 midtrans paid pending
    makeReg(['name' => 'Budi', 'status' => 'approved', 'payment_method' => 'midtrans',
        'payment_status' => 'paid', 'amount' => 450000, 'paid_at' => now()]);
    makeReg(['name' => 'Citra', 'status' => 'approved']);
    makeReg(['name' => 'Dedi']);
    makeReg(['name' => 'Eka', 'payment_method' => 'midtrans', 'payment_status' => 'paid', 'amount' => 450000, 'paid_at' => now()]);

    // Order Midtrans yang ditinggalkan tidak boleh dihitung
    makeReg(['name' => 'Abandon', 'payment_method' => 'midtrans', 'payment_status' => 'pending', 'amount' => 450000]);

    Schedule::create(['day' => 'Senin', 'time' => '15:00', 'duration' => '120 min', 'title' => 'A',
        'coach' => 'C', 'court' => 'X', 'category' => 'Junior', 'intensity' => 'Low', 'status' => 'Penuh']);
    Schedule::create(['day' => 'Selasa', 'time' => '15:00', 'duration' => '120 min', 'title' => 'B',
        'coach' => 'C', 'court' => 'X', 'category' => 'Pro', 'intensity' => 'High', 'status' => 'Tersedia']);

    $this->actingAs($this->admin)->get('/admin')
        ->assertInertia(fn ($p) => $p
            ->component('Admin/Dashboard')
            ->where('stats.0.value', '2')              // approved
            ->where('stats.1.value', '2')              // jadwal
            ->where('stats.1.trend', '1 sesi penuh')
            ->where('stats.2.value', '4')              // countable 24 jam terakhir (Abandon tidak dihitung)
            ->where('stats.3.value', 'Rp 900.000')     // 450k + fallback 450k
            ->where('awaitingReview', 2)               // Dedi (manual) + Eka (midtrans paid)
            ->has('recentBookings', 4)
            ->where('recentBookings.0.user', fn ($u) => $u !== 'Abandon')
            ->has('activities')
        );
});

test('recent bookings expose correct status labels and links', function () {
    $paid = makeReg(['name' => 'Eka', 'payment_method' => 'midtrans', 'payment_status' => 'paid', 'amount' => 450000, 'paid_at' => now()]);
    $ok = makeReg(['name' => 'Budi', 'status' => 'approved']);
    $no = makeReg(['name' => 'Zed', 'status' => 'rejected']);
    $pend = makeReg(['name' => 'Dedi']);

    $this->actingAs($this->admin)->get('/admin')->assertInertia(function ($p) use ($paid, $ok, $no, $pend) {
        $rows = collect($p->toArray()['props']['recentBookings'])->keyBy('id');
        expect($rows[$paid->id]['status'])->toBe('Lunas');
        expect($rows[$ok->id]['status'])->toBe('Disetujui');
        expect($rows[$ok->id]['href'])->toBe("/admin/member-detail/{$ok->id}");
        expect($rows[$no->id]['status'])->toBe('Ditolak');
        expect($rows[$pend->id]['status'])->toBe('Pending');
        expect($rows[$pend->id]['href'])->toBe("/admin/registration-detail/{$pend->id}");
    });
});

test('dashboard is empty-safe with no data', function () {
    $this->actingAs($this->admin)->get('/admin')
        ->assertInertia(fn ($p) => $p
            ->where('stats.0.value', '0')
            ->where('stats.3.value', 'Rp 0')
            ->where('awaitingReview', 0)
            ->has('recentBookings', 0)
            ->has('activities', 0)
        );
});

test('old registrations are not counted as new in the last 24 hours', function () {
    $old = makeReg(['name' => 'Lama']);
    $old->forceFill(['created_at' => Carbon::now()->subDays(3)])->save();

    $this->actingAs($this->admin)->get('/admin')
        ->assertInertia(fn ($p) => $p->where('stats.2.value', '0'));
});

test('analytics revenue uses real amount and falls back for legacy rows', function () {
    makeReg(['status' => 'approved', 'payment_method' => 'midtrans', 'payment_status' => 'paid', 'amount' => 450000]);
    makeReg(['status' => 'approved', 'program' => 'Member']);           // legacy -> fallback fee
    makeReg(['status' => 'approved', 'program' => 'Pro']);              // legacy named plan -> 600k
    makeReg(['status' => 'approved', 'payment_method' => 'midtrans', 'payment_status' => 'pending', 'amount' => 450000]); // abandoned: excluded

    $this->actingAs($this->admin)->get('/admin/analytics')
        ->assertInertia(fn ($p) => $p
            ->component('Admin/Chart')
            ->where('revenueData.0.revenue', 450000 + 450000 + 600000)
            ->where('memberData.0.members', 3)
        );
});
