<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RegistrationController extends Controller
{
    /**
     * FOLDER: Pages/Admin/Register
     * Menampilkan list pendaftar yang statusnya masih pending
     */
    public function index()
    {
        // Transfer manual + order Midtrans yang SUDAH lunas (yang belum bayar tidak ditampilkan)
        $registrations = Registration::awaitingReview()
                        ->orderBy('created_at', 'desc')
                        ->get();

        // Mengarah ke: resources/js/Pages/Admin/Register/Manage-member.tsx
        return Inertia::render('Admin/Register/Manage-member', [
            'registrations' => $registrations
        ]);
    }

    /**
     * FOLDER: Pages/Admin/Register
     * Detail pendaftaran (Masih ada tombol Approve/Reject)
     */
    public function showRegistration($id)
    {
        $registration = Registration::findOrFail($id);
        
        // Mengarah ke: resources/js/Pages/Admin/Register/Registration-detail.tsx
        return Inertia::render('Admin/Register/Registration-detail', [
            'registration' => $registration
        ]);
    }

    /**
     * FOLDER: Pages/Admin
     * Menampilkan list semua atlet yang sudah APPROVED
     */
    public function memberIndex(Request $request)
    {
        $query = Registration::where('status', 'approved');

        // Fitur Search sederhana
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $members = $query->orderBy('created_at', 'desc')->get();

        // Mengarah ke: resources/js/Pages/Admin/Member.tsx
        return Inertia::render('Admin/Member', [
            'members' => $members,
            'filters' => $request->only(['search']) // Mengirim balik kata kunci pencarian ke UI
        ]);
    }

    /**
     * FOLDER: Pages/Admin
     * Detail member yang sudah aktif (Tanpa tombol action approve/reject)
     */
    public function showMember($id)
    {
        $member = Registration::where('status', 'approved')->findOrFail($id);
        
        // Mengarah ke: resources/js/Pages/Admin/Member-detail.tsx
        return Inertia::render('Admin/Member-detail', [
            'member' => $member
        ]);
    }

    /**
     * ACTION: Approve Pendaftar
     */
    public function accept($id)
    {
        $registration = Registration::findOrFail($id);

        // Jangan sampai atlet yang belum membayar via Midtrans ikut di-approve.
        if (! $registration->isPaymentSettled()) {
            return back()->with('error', 'Pembayaran Midtrans belum lunas, pendaftar belum bisa di-approve.');
        }

        $registration->update(['status' => 'approved']);
        
        return redirect()->route('admin.manage-member')->with('success', 'Athlete approved successfully!');
    }

    /**
     * ACTION: Reject Pendaftar
     */
    public function reject($id)
    {
        $registration = Registration::findOrFail($id);
        $registration->update(['status' => 'rejected']);
        
        return redirect()->route('admin.manage-member')->with('error', 'Registration rejected.');
    }

    /**
     * Tampilkan bukti pembayaran. File disimpan PRIVATE, hanya bisa dibuka admin yang login
     * (route ada di grup auth). Upload baru ada di disk 'local'; 'public' = fallback data lama.
     */
    public function proof($id)
    {
        $path = Registration::findOrFail($id)->getRawOriginal('payment_proof_url');

        abort_if(blank($path), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, null, [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control'          => 'private, no-store',
                ]);
            }
        }

        abort(404);
    }
}
