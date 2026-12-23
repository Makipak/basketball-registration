# Integrasi Midtrans (Snap)

Pembayaran biaya pendaftaran lewat Midtrans Snap. Selama `MIDTRANS_ENABLED=false` (default), form tetap memakai alur lama (transfer manual + upload bukti), jadi situs aman dipakai sambil menunggu konfirmasi Midtrans.

## Aktifkan setelah Midtrans terkonfirmasi

1. **Ambil key** di dashboard Midtrans: *Settings → Access Keys*. Mulai dari environment **Sandbox** dulu.
2. **Isi `.env`** (di server juga):

   | Variabel | Isi |
   |---|---|
   | `MIDTRANS_SERVER_KEY` | Server Key (rahasia, jangan di-commit) |
   | `MIDTRANS_CLIENT_KEY` | Client Key |
   | `MIDTRANS_IS_PRODUCTION` | `false` untuk Sandbox, `true` untuk Production |
   | `MIDTRANS_ENABLED` | `true` |
   | `MIDTRANS_REGISTRATION_FEE` | default `450000` |
   | `MIDTRANS_EXPIRY_MINUTES` | default `1440` (24 jam), minimum `1` |
   | `MIDTRANS_AUTO_APPROVE` | `false` = lunas tetap menunggu approve admin; `true` = otomatis approved |

3. **Jalankan migrasi**: `php artisan migrate`
4. **Daftarkan webhook** di dashboard Midtrans: *Settings → Configuration → Payment Notification URL*

   ```
   https://DOMAIN-KAMU/midtrans/notification
   ```

   Wajib **HTTPS** dan bisa diakses publik. (Redirect http→https mengubah POST menjadi GET dan membuat notifikasi gagal.)
5. Bila memakai `php artisan config:cache`, jalankan ulang setelah mengubah `.env`.

Ke Production: ganti kedua key dengan key Production, set `MIDTRANS_IS_PRODUCTION=true`, dan daftarkan Notification URL di environment Production (URL Sandbox dan Production diatur terpisah).

## Cara kerja

```
Form  ->  POST /program/member  ->  simpan pendaftaran + buat order & Snap token
      ->  /program/member/pay/{order_id}  (popup Snap)
Midtrans  ->  POST /midtrans/notification  (webhook, signature SHA-512 diverifikasi)  ->  status berubah
```

- **Status hanya dipercaya dari server** (webhook atau Status API). Callback popup di browser hanya memicu pengecekan ulang.
- Nominal selalu dari `MIDTRANS_REGISTRATION_FEE`, dan dicocokkan lagi saat notifikasi masuk.
- Masa berlaku order diatur dalam menit lewat `MIDTRANS_EXPIRY_MINUTES` (maksimum `1440` menit/24 jam). Nilai `1` berarti satu menit; gunakan hanya untuk pengujian karena order Production dapat kedaluwarsa sebelum pembayaran selesai.
- Saat halaman bayar dibuka, status disinkronkan lewat Status API. Jadi tetap benar walau webhook terlambat atau belum terjangkau (mis. di localhost).
- Daftar admin (*Manage Member*) hanya menampilkan transfer manual dan order Midtrans yang **sudah lunas**. Tombol Approve ditolak untuk order yang belum lunas.
- Order `cancel`/`expire` bisa dibuatkan order baru dari halaman bayar. Order `deny` bisa dicoba lagi dengan token yang sama.

| `payment_status` | Arti |
|---|---|
| `unpaid` | Order dibuat, belum memilih metode |
| `pending` | Menunggu pembayaran (VA, QRIS, dll) |
| `challenge` | Kartu kredit ditahan sistem fraud, putuskan di dashboard Midtrans |
| `paid` | Lunas |
| `failed` / `cancelled` / `expired` | Gagal / dibatalkan / kedaluwarsa |
| `refunded` | Refund penuh atau chargeback |

Refund parsial (`partial_refund`) tidak mengubah status di sistem ini; tangani di dashboard Midtrans.

## Uji di Sandbox

- Kartu uji lunas: `4811 1111 1111 1114`, CVV `123`, exp bebas di masa depan, OTP `112233`. Kartu uji ditolak bank: `4911 1111 1111 1113`. Simulator metode lain ada di <https://simulator.sandbox.midtrans.com>.
- Webhook tidak bisa menjangkau `localhost`. Pakai `npm run dev:ngrok` lalu daftarkan URL ngrok sebagai Notification URL Sandbox. Tanpa itu pun status tetap ter-update saat halaman bayar dibuka/di-refresh.
- Test otomatis: `php artisan test --filter=MidtransPaymentTest`

## Berkas

`config/midtrans.php` · `app/Services/MidtransService.php` · `app/Enums/PaymentStatus.php` · `app/Http/Controllers/{PaymentController,MidtransNotificationController}.php` · `resources/js/pages/program/Payment.tsx` · migrasi `2026_12_09_...add_midtrans_columns_to_registrations_table.php`
