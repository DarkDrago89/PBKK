<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Tiketin;

/**
 * "TiketPay Sandbox": simulator payment gateway (PRD v2 §6.3).
 *
 * Gateway sungguhan (Midtrans/Xendit) menampilkan halaman bayar di domain mereka,
 * lalu mengirim webhook ke server kita. Simulator ini meniru kedua bagian itu:
 * halaman bayar + notifikasi bertanda tangan HMAC yang diproses oleh
 * PaymentService::handleNotification(), yaitu fungsi yang SAMA dengan endpoint /webhooks/payment.
 * (Server bawaan `php spark serve` single-thread sehingga tidak bisa memanggil dirinya via HTTP.)
 */
class SandboxGatewayController extends BaseController
{
    public function show(string $reference): string
    {
        [$payment, $booking] = $this->load($reference);

        return view('sandbox/pay', [
            'title'   => 'TiketPay Sandbox - ' . $reference,
            'payment' => $payment,
            'booking' => $booking,
            'method'  => config(Tiketin::class)->paymentMethods[$payment['payment_method']] ?? ['label' => $payment['payment_method']],
        ]);
    }

    public function process(string $reference): RedirectResponse
    {
        [$payment, $booking] = $this->load($reference);
        $action = $this->request->getPost('action');
        $back   = '/customer/bookings/' . $booking['booking_code'];

        if ($payment['payment_status'] !== 'pending') {
            return redirect()->to($back)->with('error', 'Transaksi ini sudah tidak aktif.');
        }

        // Transfer manual tidak diproses gateway: menunggu verifikasi admin.
        if ($payment['payment_method'] === 'transfer') {
            return redirect()->to($back)->with('success', 'Bukti transfer dicatat. Pembayaran akan diverifikasi admin sebelum batas waktu.');
        }

        $service = new PaymentService();
        [$payload, $signature] = $service->sandboxPayload($payment, $action === 'pay' ? 'paid' : 'failed');
        $result = $service->handleNotification($payload, $signature);

        if ($action === 'pay' && str_contains($result['result'], 'lunas')) {
            return redirect()->to($back)->with('success', 'Pembayaran berhasil! E-ticket Anda sudah terbit.');
        }

        return redirect()->to($back)->with('error', 'Pembayaran tidak berhasil (' . $result['result'] . '). Silakan coba metode lain.');
    }

    private function load(string $reference): array
    {
        $payment = model(PaymentModel::class)->where('payment_reference', $reference)->first();
        $booking = $payment
            ? model(BookingModel::class)->withDetail()->where('bookings.id', $payment['booking_id'])->first()
            : null;

        if (! $booking || (int) $booking['user_id'] !== $this->user['id']) {
            $this->notFound('Transaksi tidak ditemukan.');
        }

        return [$payment, $booking];
    }
}
