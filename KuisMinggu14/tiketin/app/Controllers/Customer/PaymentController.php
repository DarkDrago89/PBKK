<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Services\BusinessException;
use App\Services\PaymentService;
use CodeIgniter\HTTP\RedirectResponse;

/** POST /customer/bookings/{code}/pay : membuat transaksi lalu diarahkan ke halaman gateway (FR-037). */
class PaymentController extends BaseController
{
    public function create(string $code): RedirectResponse
    {
        $booking = model(BookingModel::class)->findByCode($code);
        if (! $booking || (int) $booking['user_id'] !== $this->user['id']) {
            $this->notFound('Booking tidak ditemukan.');
        }

        if (! $this->validate(['method' => 'required'])) {
            return redirect()->back()->with('error', 'Pilih metode pembayaran terlebih dahulu.');
        }

        try {
            $payment = (new PaymentService())->create($booking, (string) $this->request->getPost('method'));
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/sandbox/pay/' . $payment['payment_reference']);
    }
}
