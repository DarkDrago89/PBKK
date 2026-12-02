<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;

/**
 * php spark tiketin:expire
 * Dijadwalkan tiap menit lewat cron / Task Scheduler (FR-034).
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'tiketin:expire';
    protected $description = 'Membatalkan booking yang melewati batas waktu pembayaran dan melepas stok tiket.';

    public function run(array $params)
    {
        $n = (new BookingService())->expireOverdue();
        \CodeIgniter\CLI\CLI::write("{$n} booking ditandai expired, stok dikembalikan.", $n > 0 ? 'yellow' : 'green');
    }
}
