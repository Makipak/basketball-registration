<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ScheduleController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Schedule', [
            'schedules' => Schedule::orderBy('day')->get(),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Schedules', 'url' => '#'],
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        Schedule::create($validated);

        return redirect()->back()->with('message', 'Jadwal berhasil ditambahkan!');
    }

    public function update(Request $request, Schedule $schedule)
    {
        // Digunakan juga oleh fitur toggleStatus di frontend (kirim seluruh item + status baru).
        // Hanya field yang tervalidasi yang diterapkan; field lain (id, created_at, dst) diabaikan.
        $schedule->update($request->validate($this->rules(partial: true)));

        return redirect()->back();
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();
        return redirect()->back()->with('message', 'Jadwal berhasil dihapus!');
    }

    /**
     * Aturan validasi, disamakan dengan kolom/enum di migration schedules.
     */
    private function rules(bool $partial = false): array
    {
        $rules = [
            'day'       => ['string', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'time'      => ['string', 'max:20'],
            'duration'  => ['string', 'max:20'],
            'title'     => ['string', 'max:255'],
            'coach'     => ['string', 'max:255'],
            'court'     => ['string', 'max:255'],
            'category'  => ['string', Rule::in(['Junior', 'Pro', 'Private'])],
            'intensity' => ['string', Rule::in(['Low', 'Medium', 'High'])],
            'status'    => ['string', Rule::in(['Tersedia', 'Penuh'])],
        ];

        $presence = $partial ? 'sometimes' : 'required';

        return array_map(fn (array $rule) => [$presence, ...$rule], $rules);
    }
}
