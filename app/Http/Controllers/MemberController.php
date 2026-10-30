<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    /** Nama program yang valid (sesuai Program.tsx). Form saat ini belum mengirim pilihan program. */
    private const PROGRAMS = ['Junior Elite', 'Pro Prospect', 'Private Camp'];

    /** Dipakai bila form tidak mengirim program_type (form pendaftaran saat ini memakai biaya tunggal). */
    private const DEFAULT_PROGRAM = 'Member';

    public function store(Request $request)
    {
        // Normalisasi nomor HP: buang spasi, strip, titik, dan kurung ("0812-3456 7890" -> "081234567890")
        $request->merge([
            'phone' => preg_replace('/[\s\-().]/', '', (string) $request->input('phone')),
        ]);

        // 1. Validasi data
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['nullable', 'email:rfc', 'max:255'],
            'phone'         => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'program_type'  => ['nullable', Rule::in(self::PROGRAMS)],
            'age'           => ['required', 'integer', 'between:4,70'],
            'school'        => ['required', 'string', 'max:255'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'phone.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            'age.between' => 'Umur harus antara 4 dan 70 tahun.',
        ]);

        // 2. Simpan bukti pembayaran ke disk PRIVATE (storage/app/private/payments).
        //    Tidak bisa diakses lewat URL publik; admin melihatnya lewat route admin.registrations.proof.
        $path = $request->file('payment_proof')->store('payments', 'local');

        // 3. Simpan ke Database
        Registration::create([
            'name'              => $validated['name'],
            'email'             => $validated['email'] ?? null,
            'phone'             => $validated['phone'],
            'program'           => $validated['program_type'] ?? self::DEFAULT_PROGRAM,
            'age'               => $validated['age'],
            'school'            => $validated['school'],
            'status'            => 'pending',
            'payment_proof_url' => $path,
        ]);

        // 4. Redirect kembali
        return redirect()->back()->with('message', 'Pendaftaran berhasil dikirim!');
    }
}
