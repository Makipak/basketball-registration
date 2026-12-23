<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class SchedulePageController extends Controller
{
    /** Halaman jadwal publik: data dari tabel schedules (dikelola admin). */
    public function index()
    {
        $sessions = Schedule::ordered()
            ->get(['id', 'day', 'time', 'duration', 'title', 'coach', 'court', 'category', 'intensity', 'status'])
            ->map(fn (Schedule $s) => [
                'id' => $s->id,
                'day' => $s->day,
                'time' => substr((string) $s->time, 0, 5),
                'duration' => $s->duration,
                'title' => $s->title,
                'coach' => $s->coach,
                'court' => $s->court,
                'category' => $s->category,
                'intensity' => $s->intensity,
                'status' => $s->status,
            ])
            ->values();

        return Inertia::render('Schedule', [
            'sessions' => $sessions,
            // isoWeekday: 1 = Senin ... 7 = Minggu
            'today' => Schedule::DAYS[Carbon::now()->isoWeekday() - 1],
        ]);
    }
}
