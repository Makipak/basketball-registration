<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Registration;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class MemberController extends Controller
{
    /** Nama program yang valid (sesuai Program.tsx). Form saat ini belum mengirim pilihan program. */
    private const PROGRAMS = ['Junior Elite', 'Pro Prospect', 'Private Camp'];

    /** Dipakai bila form tidak mengirim program_type (form pendaftaran saat ini memakai biaya tunggal). */
    private const DEFAULT_PROGRAM = 'Member';

    /** Halaman form pendaftaran. */
    public function create(MidtransService $midtrans)
    {
        return Inertia::render('program/Member', [
            // true = bayar lewat Midtrans; false = alur lama (transfer manual + upload bukti)
            'midtransEnabled' => $midtrans->isEnabled(),
            'registrationFee' => (int) config('midtrans.registration_fee'),
        ]);
    }

    public function store(Request $request, MidtransService $midtrans)
    {
        $useMidtrans = $midtrans->isEnabled();

        // Normalisasi nomor HP: buang spasi, strip, titik, dan kurung ("0812-3456 7890" -> "081234567890")
        $request->merge([
            'phone' => preg_replace('/[\s\-().]/', '', (string) $request->input('phone')),
        ]);

        // 1. Validasi data (bukti transfer hanya wajib untuk alur manual)
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['nullable', 'email:rfc', 'max:255'],
            'phone'         => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'program_type'  => ['nullable', Rule::in(self::PROGRAMS)],
            'age'           => ['required', 'integer', 'between:4,70'],
            'school'        => ['required', 'string', 'max:255'],
            'payment_proof' => $useMidtrans
                ? ['nullable']
                : ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'phone.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            'age.between' => 'Umur harus antara 4 dan 70 tahun.',
        ]);

        $attributes = [
            'name'    => $validated['name'],
            'email'   => $validated['email'] ?? null,
            'phone'   => $validated['phone'],
            'program' => $validated['program_type'] ?? self::DEFAULT_PROGRAM,
            'age'     => $validated['age'],
            'school'  => $validated['school'],
            'status'  => 'pending',
        ];

        if ($useMidtrans) {
            return $this->storeWithMidtrans($attributes, $midtrans);
        }

        // 2. Simpan bukti pembayaran ke disk PRIVATE (storage/app/private/payments).
        //    Tidak bisa diakses lewat URL publik; admin melihatnya lewat route admin.registrations.proof.
        $path = $request->file('payment_proof')->store('payments', 'local');

        // 3. Simpan ke Database
        Registration::create($attributes + ['payment_proof_url' => $path]);

        // 4. Redirect kembali
        return redirect()->back()->with('message', 'Pendaftaran berhasil dikirim!');
    }

    /**
     * Alur Midtrans: simpan pendaftaran, buat order + Snap token, lalu arahkan ke halaman bayar.
     * Bila Midtrans gagal dihubungi, pendaftaran dibatalkan agar tidak ada data yatim.
     */
    private function storeWithMidtrans(array $attributes, MidtransService $midtrans)
    {
        $registration = Registration::create($attributes + [
            'payment_method' => 'midtrans',
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        try {
            $midtrans->initiate($registration);
        } catch (Throwable $e) {
            report($e);
            $registration->delete();

            return back()->withInput()->withErrors([
                'payment' => 'Sistem pembayaran sedang bermasalah. Silakan coba lagi beberapa saat lagi.',
            ]);
        }

        return redirect()->route('payment.show', ['orderId' => $registration->order_id]);
    }
}
