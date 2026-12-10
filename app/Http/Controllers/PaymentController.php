<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Halaman pembayaran publik. Diakses lewat order_id (ULID acak, tidak bisa ditebak);
 * hanya menampilkan nama, nominal, dan status.
 */
class PaymentController extends Controller
{
    public function show(string $orderId, MidtransService $midtrans): Response
    {
        $registration = $midtrans->refresh($this->findOrFail($orderId));
        $status = $registration->payment_status;

        return Inertia::render('program/Payment', [
            'registration' => [
                'order_id' => $registration->order_id,
                'name' => $registration->name,
                'amount' => $registration->amount,
                'payment_status' => $status->value,
                'approval_status' => $registration->status,
                'paid_at' => $registration->paid_at?->toIso8601String(),
            ],
            // Token hanya dikirim bila popup memang masih boleh dibuka.
            'snapToken' => $status->canReopen() ? $registration->snap_token : null,
            'clientKey' => $midtrans->clientKey(),
            'snapJsUrl' => $midtrans->snapJsUrl(),
            'canRetry' => $status->canRetry() && $midtrans->isEnabled(),
        ]);
    }

    /** Buat order baru untuk pendaftaran yang order-nya sudah dibatalkan / kedaluwarsa. */
    public function retry(string $orderId, MidtransService $midtrans): RedirectResponse
    {
        $registration = $this->findOrFail($orderId);

        abort_unless($registration->payment_status?->canRetry() && $midtrans->isEnabled(), 422);

        try {
            $registration = $midtrans->initiate($registration);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'payment' => 'Gagal membuat pembayaran baru. Silakan coba lagi sebentar lagi.',
            ]);
        }

        return redirect()->route('payment.show', ['orderId' => $registration->order_id]);
    }

    private function findOrFail(string $orderId): Registration
    {
        return Registration::where('order_id', $orderId)
            ->where('payment_method', 'midtrans')
            ->firstOrFail();
    }
}
