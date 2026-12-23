<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Registration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Integrasi Midtrans Snap lewat HTTP client Laravel (tanpa SDK tambahan).
 *
 * Prinsip keamanan:
 *  - Status pembayaran HANYA berubah lewat notifikasi Midtrans yang signature-nya valid
 *    atau lewat Status API (server-to-server). Callback dari browser tidak pernah dipercaya.
 *  - Nominal selalu dari config server dan dicocokkan lagi saat notifikasi masuk.
 */
class MidtransService
{
    /** Midtrans: Snap token berlaku maksimal 24 jam. */
    private const MAX_EXPIRY_MINUTES = 24 * 60;

    public function isEnabled(): bool
    {
        return (bool) config('midtrans.enabled')
            && filled(config('midtrans.server_key'))
            && filled(config('midtrans.client_key'));
    }

    public function clientKey(): ?string
    {
        return config('midtrans.client_key') ?: null;
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Buat order baru di Midtrans untuk pendaftaran ini dan simpan hasilnya.
     * Kolom di database baru berubah SETELAH Snap sukses, jadi bila gagal (exception)
     * data lama tetap utuh.
     *
     * @throws RuntimeException bila Midtrans menolak / tidak bisa dihubungi
     */
    public function initiate(Registration $registration): Registration
    {
        $orderId = Registration::newOrderId();
        $amount = (int) config('midtrans.registration_fee');

        $token = $this->requestSnapToken($registration, $orderId, $amount);

        $registration->forceFill([
            'payment_method' => 'midtrans',
            'payment_status' => PaymentStatus::Unpaid,
            'order_id' => $orderId,
            'amount' => $amount,
            'snap_token' => $token,
            'payment_type' => null,
            'transaction_id' => null,
            'payment_expires_at' => now()->addMinutes($this->expiryMinutes()),
        ])->save();

        return $registration;
    }

    private function requestSnapToken(Registration $registration, string $orderId, int $amount): string
    {
        $customer = array_filter([
            'first_name' => mb_substr((string) $registration->name, 0, 100),
            'email' => $registration->email,
            'phone' => $registration->phone,
        ], fn ($value) => filled($value));

        $response = $this->client()->post($this->snapUrl(), [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'item_details' => [[
                'id' => 'REGISTRATION-FEE',
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Biaya Pendaftaran Roar Basketball',
            ]],
            'customer_details' => $customer,
            'callbacks' => ['finish' => route('payment.show', ['orderId' => $orderId])],
            'expiry' => ['unit' => 'minute', 'duration' => $this->expiryMinutes()],
        ]);

        $token = $response->json('token');

        if ($response->failed() || blank($token)) {
            throw new RuntimeException(sprintf(
                'Midtrans Snap gagal (HTTP %d): %s',
                $response->status(),
                json_encode($response->json('error_messages') ?? $response->body()),
            ));
        }

        return $token;
    }

    /**
     * Cek signature_key notifikasi: SHA512(order_id + status_code + gross_amount + ServerKey).
     * Nilai dipakai persis seperti yang dikirim Midtrans (gross_amount berupa string "450000.00").
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');

        // Tanpa server key, signature bisa dipalsukan siapa saja -> tolak semua.
        if ($serverKey === '') {
            return false;
        }

        $parts = [];
        foreach (['order_id', 'status_code', 'gross_amount'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return false;
            }
            $parts[] = (string) $payload[$field];
        }

        $signature = $payload['signature_key'] ?? null;
        if (! is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(hash('sha512', implode('', $parts).$serverKey), $signature);
    }

    /**
     * Terapkan status dari Midtrans (notifikasi yang sudah diverifikasi, atau hasil Status API)
     * ke pendaftaran. Idempotent dan aman terhadap notifikasi yang datang tidak berurutan.
     */
    public function applyStatus(Registration $registration, array $payload): Registration
    {
        return DB::transaction(function () use ($registration, $payload) {
            // Kunci baris supaya notifikasi paralel (retry Midtrans) tidak saling timpa.
            $locked = Registration::whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            $gross = $payload['gross_amount'] ?? null;
            if ($gross !== null && (int) round((float) $gross) !== (int) $locked->amount) {
                Log::error('Midtrans: nominal tidak cocok, notifikasi diabaikan', [
                    'order_id' => $locked->order_id,
                    'expected' => $locked->amount,
                    'received' => $gross,
                ]);

                return $locked;
            }

            $new = $this->mapStatus(
                (string) ($payload['transaction_status'] ?? ''),
                isset($payload['fraud_status']) ? (string) $payload['fraud_status'] : null,
            );

            if ($new === null || ! $this->canTransition($locked->payment_status, $new)) {
                return $locked;
            }

            $attributes = ['payment_status' => $new];

            if (filled($payload['payment_type'] ?? null)) {
                $attributes['payment_type'] = (string) $payload['payment_type'];
            }
            if (filled($payload['transaction_id'] ?? null)) {
                $attributes['transaction_id'] = (string) $payload['transaction_id'];
            }

            if ($new === PaymentStatus::Paid) {
                $attributes['paid_at'] = $locked->paid_at ?? now();

                if (config('midtrans.auto_approve') && $locked->status === 'pending') {
                    $attributes['status'] = 'approved';
                }
            }

            $locked->update($attributes);

            return $locked;
        });
    }

    /**
     * Sinkronkan status dengan Midtrans lewat Status API. Dipakai saat pelanggan kembali ke
     * halaman pembayaran, jadi tetap benar walau webhook terlambat / belum terjangkau
     * (mis. saat development di localhost). Gagal sinkron tidak boleh merusak halaman.
     */
    public function refresh(Registration $registration): Registration
    {
        if (! $registration->payment_status?->isOpen()) {
            return $registration;
        }

        if (filled(config('midtrans.server_key'))) {
            try {
                $payload = $this->fetchStatus((string) $registration->order_id);

                if ($payload !== null && ($payload['order_id'] ?? null) === $registration->order_id) {
                    $registration = $this->applyStatus($registration, $payload);
                }
            } catch (Throwable $e) {
                Log::warning('Midtrans: sinkron status gagal', [
                    'order_id' => $registration->order_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->expireIfStale($registration);
    }

    /** @return array<string, mixed>|null null = order belum ada di Midtrans (pelanggan belum memilih metode bayar) */
    public function fetchStatus(string $orderId): ?array
    {
        $response = $this->client()->get($this->apiBase().'/v2/'.rawurlencode($orderId).'/status');
        $body = $response->json();

        if (is_array($body) && isset($body['transaction_status'])) {
            return $body;
        }

        if (is_array($body) && (string) ($body['status_code'] ?? '') === '404') {
            return null;
        }

        throw new RuntimeException('Midtrans Status API gagal (HTTP '.$response->status().')');
    }

    /**
     * Order yang tidak pernah dibuka pelanggan tidak punya transaksi di Midtrans, jadi
     * Midtrans tidak akan mengirim notifikasi "expire". Kita tandai sendiri setelah lewat batas.
     */
    private function expireIfStale(Registration $registration): Registration
    {
        if (
            $registration->payment_status === PaymentStatus::Unpaid
            && $registration->payment_expires_at !== null
            && $registration->payment_expires_at->isPast()
        ) {
            $registration->update(['payment_status' => PaymentStatus::Expired]);
        }

        return $registration;
    }

    private function mapStatus(string $transactionStatus, ?string $fraudStatus): ?PaymentStatus
    {
        return match ($transactionStatus) {
            'capture' => match ($fraudStatus) {
                'accept' => PaymentStatus::Paid,
                'deny' => PaymentStatus::Failed,
                default => PaymentStatus::Challenge,
            },
            'settlement' => PaymentStatus::Paid,
            'pending', 'authorize' => PaymentStatus::Pending,
            'deny', 'failure' => PaymentStatus::Failed,
            'cancel' => PaymentStatus::Cancelled,
            'expire' => PaymentStatus::Expired,
            'refund', 'chargeback' => PaymentStatus::Refunded,
            default => null, // partial_refund, partial_chargeback, dll: ditangani manual di dashboard Midtrans
        };
    }

    private function canTransition(?PaymentStatus $from, PaymentStatus $to): bool
    {
        return match ($from) {
            // Failed -> Paid dimungkinkan: Snap membolehkan coba kartu lain pada order yang sama.
            null, PaymentStatus::Unpaid, PaymentStatus::Pending,
            PaymentStatus::Challenge, PaymentStatus::Failed => true,
            // Lunas tidak boleh "mundur" karena notifikasi pending yang telat; hanya refund.
            PaymentStatus::Paid => $to === PaymentStatus::Refunded,
            PaymentStatus::Cancelled, PaymentStatus::Expired, PaymentStatus::Refunded => false,
        };
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function isProduction(): bool
    {
        return (bool) config('midtrans.is_production');
    }

    private function snapUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiBase(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function expiryMinutes(): int
    {
        return min(self::MAX_EXPIRY_MINUTES, max(1, (int) config('midtrans.expiry_minutes')));
    }
}
