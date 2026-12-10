<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Registration extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'program', 
        'age', 'school', 'status', 'payment_proof_url',
        // Midtrans
        'payment_method', 'payment_status', 'amount', 'order_id', 'snap_token',
        'payment_type', 'transaction_id', 'payment_expires_at', 'paid_at',
    ];

    /** Snap token tidak boleh ikut terserialisasi ke halaman admin / props Inertia. */
    protected $hidden = ['snap_token'];

    /**
     * Menambahkan atribut 'date' secara otomatis saat dikirim ke Inertia/Frontend.
     * Jadi di React kamu bisa panggil {registration.date}
     */
    protected $appends = ['date'];

    protected function casts(): array
    {
        return [
            'payment_status'     => PaymentStatus::class,
            'amount'             => 'integer',
            'payment_expires_at' => 'datetime',
            'paid_at'            => 'datetime',
        ];
    }

    public function getDateAttribute()
    {
        // Mengubah "2026-04-12 21:35:00" menjadi "12 April 2026"
        return Carbon::parse($this->attributes['created_at'])->translatedFormat('d F Y');
    }

    /**
     * URL bukti pembayaran. File disimpan private, jadi URL-nya mengarah ke route admin
     * (admin.registrations.proof) yang mewajibkan login, bukan ke /storage publik.
     */
    public function getPaymentProofUrlAttribute($value)
    {
        if (!$value || $value === '#') return '#';
        
        return route('admin.registrations.proof', ['id' => $this->getKey()], false);
    }

    /**
     * Pendaftaran yang "nyata" untuk statistik admin: transfer manual, atau Midtrans yang
     * sudah lunas. Order Midtrans yang ditinggalkan (belum dibayar / kedaluwarsa) tidak dihitung.
     */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('payment_method', 'manual')
              ->orWhere('payment_status', PaymentStatus::Paid->value);
        });
    }

    public function isMidtrans(): bool
    {
        return $this->payment_method === 'midtrans';
    }

    /** Midtrans: sudah lunas. Manual: dianggap lunas (admin yang memverifikasi bukti transfer). */
    public function isPaymentSettled(): bool
    {
        return ! $this->isMidtrans() || $this->payment_status === PaymentStatus::Paid;
    }

    /**
     * Pendaftar yang layak ditinjau admin: status masih pending DAN (transfer manual
     * ATAU pembayaran Midtrans sudah lunas). Order Midtrans yang ditinggalkan / belum
     * dibayar tidak ikut tampil.
     */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', 'pending')->where(function (Builder $q) {
            $q->where('payment_method', 'manual')
              ->orWhere('payment_status', PaymentStatus::Paid->value);
        });
    }

    /** Order ID unik & sulit ditebak, sesuai aturan Midtrans (maks 50 karakter). */
    public static function newOrderId(): string
    {
        return 'ROAR-'.Str::upper((string) Str::ulid());
    }
}
