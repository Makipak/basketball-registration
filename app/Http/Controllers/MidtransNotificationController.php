<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook "Payment Notification URL" Midtrans. Publik, tanpa login & CSRF
 * (dikecualikan di bootstrap/app.php); keamanannya dari verifikasi signature_key.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->json()->all();

        if (! $midtrans->verifySignature($payload)) {
            Log::warning('Midtrans: notifikasi dengan signature tidak valid ditolak', [
                'ip' => $request->ip(),
                'order_id' => is_scalar($payload['order_id'] ?? null) ? $payload['order_id'] : null,
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $registration = Registration::where('order_id', (string) $payload['order_id'])->first();

        // Satu akun Midtrans bisa dipakai beberapa aplikasi (Notification URL berlaku per akun),
        // jadi order asing dijawab 200 supaya Midtrans tidak mengulang kirim terus-menerus.
        if (! $registration) {
            Log::info('Midtrans: notifikasi untuk order tak dikenal diabaikan', [
                'order_id' => $payload['order_id'],
            ]);

            return response()->json(['message' => 'Ignored']);
        }

        $midtrans->applyStatus($registration, $payload);

        return response()->json(['message' => 'OK']);
    }
}
