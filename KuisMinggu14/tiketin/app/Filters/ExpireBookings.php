<?php

namespace App\Filters;

use App\Services\BookingService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * FR-034 "lazy expiry": sebelum request diproses, booking pending yang lewat batas
 * waktu dibatalkan dan stoknya dilepas, sehingga sisa tiket yang tampil selalu akurat
 * walaupun cron belum berjalan. Di produksi juga dijadwalkan: php spark tiketin:expire
 */
class ExpireBookings implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Cek murah: hanya bekerja jika memang ada booking yang lewat batas.
        $overdue = db_connect()->table('bookings')
            ->where('status', 'pending')->where('expired_at <', date('Y-m-d H:i:s'))
            ->countAllResults();

        if ($overdue > 0) {
            (new BookingService())->expireOverdue();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
