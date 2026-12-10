<?php

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Carbon;

function makeSession(array $attrs = []): Schedule
{
    return Schedule::create(array_merge([
        'day' => 'Senin',
        'time' => '15:00',
        'duration' => '120 min',
        'title' => 'Sesi',
        'coach' => 'Coach A',
        'court' => 'Court A',
        'category' => 'Junior',
        'intensity' => 'Medium',
        'status' => 'Tersedia',
    ], $attrs));
}

test('public schedule is accessible without login and shows database sessions', function () {
    makeSession(['title' => 'Basic Dribbling']);

    $this->get('/schedule')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('Schedule')
            ->has('sessions', 1)
            ->where('sessions.0.title', 'Basic Dribbling')
            ->where('sessions.0.time', '15:00')
            ->where('sessions.0.duration', '120 min')
            ->missing('sessions.0.created_at')
        );
});

test('sessions are ordered Monday to Sunday then by start time', function () {
    makeSession(['title' => 'Minggu pagi', 'day' => 'Minggu', 'time' => '08:00']);
    makeSession(['title' => 'Jumat', 'day' => 'Jumat', 'time' => '16:00']);
    makeSession(['title' => 'Senin sore', 'day' => 'Senin', 'time' => '17:00']);
    makeSession(['title' => 'Senin siang', 'day' => 'Senin', 'time' => '09:30']);
    makeSession(['title' => 'Kamis', 'day' => 'Kamis', 'time' => '10:00']);

    $this->get('/schedule')->assertInertia(fn ($p) => $p
        ->where('sessions', fn ($rows) => collect($rows)->pluck('title')->all() === [
            'Senin siang', 'Senin sore', 'Kamis', 'Jumat', 'Minggu pagi',
        ])
    );
});

test('time with seconds is trimmed to HH:MM', function () {
    makeSession(['time' => '15:00:00']);

    $this->get('/schedule')->assertInertia(fn ($p) => $p->where('sessions.0.time', '15:00'));
});

test('today prop follows the weekday of the app timezone', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00')); // Jumat
    $this->get('/schedule')->assertInertia(fn ($p) => $p->where('today', 'Jumat'));

    Carbon::setTestNow(Carbon::parse('2026-12-13 10:00:00')); // Minggu
    $this->get('/schedule')->assertInertia(fn ($p) => $p->where('today', 'Minggu'));

    Carbon::setTestNow();
});

test('empty schedule renders without errors', function () {
    $this->get('/schedule')->assertOk()->assertInertia(fn ($p) => $p->has('sessions', 0));
});

test('admin schedule list uses the same chronological order', function () {
    makeSession(['title' => 'Jumat', 'day' => 'Jumat']);
    makeSession(['title' => 'Senin', 'day' => 'Senin']);
    $admin = User::factory()->create();

    $this->actingAs($admin)->get('/admin/schedule')->assertInertia(fn ($p) => $p
        ->where('schedules', fn ($rows) => collect($rows)->pluck('title')->all() === ['Senin', 'Jumat'])
    );
});

test('status toggled by admin is reflected on the public page', function () {
    $s = makeSession(['status' => 'Tersedia']);
    $admin = User::factory()->create();

    $this->actingAs($admin)->put("/admin/schedule/{$s->id}", ['status' => 'Penuh'])->assertRedirect();

    $this->get('/schedule')->assertInertia(fn ($p) => $p->where('sessions.0.status', 'Penuh'));
});
