<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Schedule;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /** Ringkasan admin: semua angka dihitung dari database. */
    public function index()
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();

        $approved = Registration::countable()->where('status', 'approved');

        $approvedTotal = (clone $approved)->count();
        $approvedThisMonth = (clone $approved)->where('created_at', '>=', $monthStart)->count();

        $revenueTotal = $this->sumRevenue(clone $approved);
        $revenueThisMonth = $this->sumRevenue((clone $approved)->where('created_at', '>=', $monthStart));

        $newLast24h = Registration::countable()
            ->where('created_at', '>=', $now->copy()->subDay())
            ->count();

        $awaitingReview = Registration::awaitingReview()->count();

        $schedulesTotal = Schedule::count();
        $schedulesFull = Schedule::where('status', 'Penuh')->count();

        $stats = [
            [
                'key' => 'members',
                'label' => 'Total Members',
                'value' => number_format($approvedTotal, 0, ',', '.'),
                'trend' => '+'.$approvedThisMonth.' bln ini',
            ],
            [
                'key' => 'sessions',
                'label' => 'Sesi Aktif',
                'value' => number_format($schedulesTotal, 0, ',', '.'),
                'trend' => $schedulesFull.' sesi penuh',
            ],
            [
                'key' => 'bookings',
                'label' => 'Pendaftar Baru',
                'value' => number_format($newLast24h, 0, ',', '.'),
                'trend' => '24 jam terakhir',
            ],
            [
                'key' => 'revenue',
                'label' => 'Pendapatan',
                'value' => $this->rupiah($revenueTotal),
                'trend' => $this->rupiah($revenueThisMonth).' bln ini',
            ],
        ];

        $recent = Registration::countable()
            ->latest('created_at')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn (Registration $r) => [
                'id' => $r->id,
                'user' => $r->name,
                'class' => $r->program,
                'date' => $r->created_at->locale('id')->translatedFormat('d M, H:i'),
                'status' => $this->statusLabel($r),
                'href' => $r->status === 'approved'
                    ? route('admin.member-detail', ['id' => $r->id], false)
                    : route('admin.registration-detail', ['id' => $r->id], false),
            ])
            ->values();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'recentBookings' => $recent,
            'awaitingReview' => $awaitingReview,
            'activities' => $this->activities(),
            'breadcrumbs' => [
                ['label' => 'Admin', 'href' => '#'],
                ['label' => 'Dashboard', 'href' => route('admin.dashboard')],
            ],
        ]);
    }

    public function analytics()
    {
        $fallbackFee = (int) config('midtrans.registration_fee', 450000);

        // Harga lama per paket, hanya dipakai bila kolom amount kosong (data sebelum Midtrans).
        $prices = [
            'pro' => 600000,
            'junior' => 450000,
            'private' => 200000,
        ];

        // Ambil data mentah lalu agregasi di PHP agar query portabel
        // (SQLite tidak punya DATE_FORMAT seperti MySQL).
        $registrations = Registration::countable()
            ->where('status', 'approved')
            ->orderBy('created_at')
            ->get(['created_at', 'program', 'amount']);

        $grouped = $registrations->groupBy(
            fn ($row) => Carbon::parse($row->created_at)->format('Y-m')
        )->sortKeys();

        // 1. Data Member Approved
        $memberData = $grouped->map(fn ($rows, $key) => [
            'month' => Carbon::createFromFormat('Y-m', $key)->format('M'),
            'members' => $rows->count(),
        ])->values();

        // 2. Revenue: pakai nominal yang benar-benar dibayar (amount); fallback ke harga paket / biaya default.
        $revenueData = $grouped->map(fn ($rows, $key) => [
            'month' => Carbon::createFromFormat('Y-m', $key)->format('M'),
            'revenue' => $rows->sum(
                fn ($row) => $row->amount
                    ?? $prices[strtolower((string) $row->program)]
                    ?? $fallbackFee
            ),
        ])->values();

        return Inertia::render('Admin/Chart', [
            'memberData' => $memberData,
            'revenueData' => $revenueData,
            'breadcrumbs' => [
                ['label' => 'Admin', 'href' => '#'],
                ['label' => 'Analytics', 'href' => route('admin.analytics')],
            ],
        ]);
    }

    /** Total nominal: kolom amount bila ada, selain itu biaya pendaftaran default (data manual lama). */
    private function sumRevenue($query): int
    {
        $fee = (int) config('midtrans.registration_fee', 450000);

        return (int) $query->get(['amount'])->sum(fn ($row) => $row->amount ?? $fee);
    }

    private function rupiah(int $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }

    private function statusLabel(Registration $r): string
    {
        return match (true) {
            $r->status === 'approved' => 'Disetujui',
            $r->status === 'rejected' => 'Ditolak',
            $r->isMidtrans() => 'Lunas',
            default => 'Pending',
        };
    }

    /** Aktivitas terbaru: pendaftaran masuk dan pembayaran Midtrans lunas. */
    private function activities(): array
    {
        $rows = Registration::countable()->latest('created_at')->take(10)->get();

        $events = collect();
        foreach ($rows as $r) {
            $events->push([
                'at' => $r->created_at,
                'text' => 'Pendaftaran baru dari',
                'name' => $r->name,
            ]);
            if ($r->paid_at) {
                $events->push([
                    'at' => $r->paid_at,
                    'text' => 'Pembayaran Midtrans lunas dari',
                    'name' => $r->name,
                ]);
            }
        }

        return $events
            ->sortByDesc('at')
            ->take(5)
            ->map(fn ($e) => [
                'text' => $e['text'],
                'name' => $e['name'],
                'time' => $e['at']->copy()->locale('id')->diffForHumans(),
            ])
            ->values()
            ->all();
    }
}
