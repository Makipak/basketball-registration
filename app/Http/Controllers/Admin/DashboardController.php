<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function analytics()
    {
        // Harga paket yang dipakai untuk menghitung revenue
        $prices = [
            'pro' => 600000,
            'junior' => 450000,
            'private' => 200000,
        ];

        // Ambil data mentah lalu agregasi di PHP agar query portabel
        // (SQLite tidak punya DATE_FORMAT seperti MySQL).
        $registrations = DB::table('registrations')
            ->where('status', 'approved')
            ->orderBy('created_at')
            ->get(['created_at', 'program']);

        $grouped = $registrations->groupBy(
            fn ($row) => Carbon::parse($row->created_at)->format('Y-m')
        )->sortKeys();

        // 1. Data Member Approved
        $memberData = $grouped->map(fn ($rows, $key) => [
            'month' => Carbon::createFromFormat('Y-m', $key)->format('M'),
            'members' => $rows->count(),
        ])->values();

        // 2. Data Revenue berdasarkan Harga Paket Terbaru
        $revenueData = $grouped->map(fn ($rows, $key) => [
            'month' => Carbon::createFromFormat('Y-m', $key)->format('M'),
            'revenue' => $rows->sum(
                fn ($row) => $prices[strtolower((string) $row->program)] ?? 0
            ),
        ])->values();

        return Inertia::render('Admin/Chart', [
            'memberData' => $memberData,
            'revenueData' => $revenueData,
            'breadcrumbs' => [
                ['label' => 'Admin', 'href' => '#'],
                ['label' => 'Analytics', 'href' => route('admin.analytics')],
            ]
        ]);
    }
}