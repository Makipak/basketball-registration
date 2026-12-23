<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Saklar utama
    |--------------------------------------------------------------------------
    | false (default) = form pendaftaran memakai alur lama (transfer manual +
    | upload bukti). Ubah ke true SETELAH akun Midtrans aktif dan key diisi.
    */
    'enabled' => (bool) env('MIDTRANS_ENABLED', false),

    // false = Sandbox (key diawali "SB-Mid-..."), true = Production.
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    // Biaya pendaftaran (Rupiah). Selalu dihitung di server; nominal dari browser tidak dipercaya.
    'registration_fee' => (int) env('MIDTRANS_REGISTRATION_FEE', 450000),

    // Batas waktu pembayaran dalam menit (Snap token sendiri berlaku maksimal 24 jam).
    'expiry_minutes' => (int) env('MIDTRANS_EXPIRY_MINUTES', 1440),

    // true  = pendaftar otomatis "approved" begitu pembayaran lunas.
    // false = pembayaran lunas, tetapi tetap menunggu approve manual dari admin.
    'auto_approve' => (bool) env('MIDTRANS_AUTO_APPROVE', false),

];
