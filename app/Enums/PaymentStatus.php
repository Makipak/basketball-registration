<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';       // order dibuat, pelanggan belum memilih metode bayar
    case Pending = 'pending';     // metode dipilih (VA/QRIS/dll), menunggu pembayaran
    case Challenge = 'challenge'; // kartu kredit ditahan sistem fraud Midtrans, perlu review
    case Paid = 'paid';
    case Failed = 'failed';       // ditolak (deny/failure); Snap token masih boleh dicoba lagi
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Refunded = 'refunded';

    /** Masih menunggu kabar baru dari Midtrans. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Unpaid, self::Pending, self::Challenge], true);
    }

    /** Snap token yang sama masih bisa dibuka lagi. */
    public function canReopen(): bool
    {
        return in_array($this, [self::Unpaid, self::Pending, self::Failed], true);
    }

    /** Order sudah mati di Midtrans; harus dibuatkan order baru. */
    public function canRetry(): bool
    {
        return in_array($this, [self::Cancelled, self::Expired], true);
    }
}
