<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi bisnis TIKETIN (PRD v2 §10).
 * Semua nilai dapat ditimpa lewat .env, contoh: tiketin.bookingTimeoutMinutes = 30
 */
class Tiketin extends BaseConfig
{
    /** Batas waktu pembayaran sejak booking dibuat (PRD §17: awal 15 menit, dapat dikonfigurasi). */
    public int $bookingTimeoutMinutes = 15;

    /** Biaya layanan per transaksi (PRD §11.1 contoh Rp5.000). */
    public int $adminFee = 5000;

    /** Batas maksimal total tiket dalam satu booking (di luar batas per kategori). */
    public int $maxTicketsPerBooking = 10;

    /** Event yang diajukan organizer harus disetujui admin sebelum tampil (PRD §5.1). */
    public bool $requireApproval = true;

    /**
     * Kunci rahasia bersama dengan payment gateway untuk signature HMAC-SHA256 webhook.
     * WAJIB diganti di .env produksi: tiketin.webhookSecret = '...'
     */
    public string $webhookSecret = 'tiketin-sandbox-secret-ganti-di-env';

    /** Metode pembayaran yang ditampilkan (PRD §4.5). */
    public array $paymentMethods = [
        'va_bca'   => ['label' => 'Virtual Account BCA', 'icon' => 'bi-bank', 'group' => 'Virtual Account'],
        'va_bni'   => ['label' => 'Virtual Account BNI', 'icon' => 'bi-bank', 'group' => 'Virtual Account'],
        'qris'     => ['label' => 'QRIS', 'icon' => 'bi-qr-code-scan', 'group' => 'QRIS'],
        'gopay'    => ['label' => 'GoPay', 'icon' => 'bi-wallet2', 'group' => 'E-Wallet'],
        'ovo'      => ['label' => 'OVO', 'icon' => 'bi-wallet2', 'group' => 'E-Wallet'],
        'transfer' => ['label' => 'Transfer Bank (konfirmasi manual)', 'icon' => 'bi-arrow-left-right', 'group' => 'Transfer Bank'],
    ];

    /** Jumlah event per halaman katalog. */
    public int $eventsPerPage = 9;
}
