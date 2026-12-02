<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\BusinessException;
use App\Services\PaymentService;
use CodeIgniter\HTTP\RedirectResponse;

/** Data pemesanan & pembayaran untuk admin/organizer + verifikasi manual & refund (admin). */
class BookingController extends BaseController
{
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $model  = model(BookingModel::class)->withDetail()->visibleTo($this->user);

        if (array_key_exists($status, BookingModel::STATUS_LABELS)) {
            $model->where('bookings.status', $status);
        }
        if ($q !== '') {
            $model->groupStart()->like('bookings.booking_code', $q)->orLike('users.name', $q)
                ->orLike('events.event_name', $q)->groupEnd();
        }

        return view('manage/bookings/index', [
            'title'    => 'Data Pemesanan',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->paginate(15),
            'pager'    => model(BookingModel::class)->pager,
            'status'   => $status,
            'q'        => $q,
        ]);
    }

    public function show(string $code): string
    {
        $booking  = $this->visibleBooking($code);
        $payments = model(PaymentModel::class)->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll();

        return view('manage/bookings/show', [
            'title'    => 'Booking ' . $code,
            'booking'  => $booking,
            'items'    => model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll(),
            'payments' => $payments,
            'logs'     => $payments ? model(PaymentLogModel::class)->whereIn('payment_id', array_column($payments, 'id'))->orderBy('id', 'DESC')->findAll() : [],
            'tickets'  => model(ETicketModel::class)->withDetail()->where('bookings.id', $booking['id'])->findAll(),
        ]);
    }

    /** Konfirmasi manual transfer bank oleh admin (PRD §4.5 opsional). */
    public function verify(string $code): RedirectResponse
    {
        $booking = $this->visibleBooking($code);
        $payment = model(PaymentModel::class)->where(['booking_id' => $booking['id'], 'payment_status' => 'pending'])
            ->orderBy('id', 'DESC')->first();
        if (! $payment) {
            return redirect()->back()->with('error', 'Tidak ada pembayaran pending untuk diverifikasi.');
        }

        $result = (new PaymentService())->markPaid($payment, $this->user['id']);
        ActivityLogModel::record('payment.verify', "Verifikasi manual {$payment['payment_reference']} ({$code}): {$result}");

        return redirect()->back()->with('success', 'Pembayaran diverifikasi: ' . $result . '.');
    }

    public function refund(string $code): RedirectResponse
    {
        try {
            (new BookingService())->refund($this->visibleBooking($code), $this->user);
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Booking direfund, tiket dibatalkan, dan kuota dikembalikan.');
    }

    public function payments(): string
    {
        $status = (string) $this->request->getGet('status');
        $model  = model(PaymentModel::class)->withBooking();
        if ($this->user['role'] === 'organizer') {
            $model->where('events.organizer_id', $this->user['id']);
        }
        if (array_key_exists($status, PaymentModel::STATUS_LABELS)) {
            $model->where('payments.payment_status', $status);
        }

        return view('manage/bookings/payments', [
            'title'    => 'Data Pembayaran',
            'payments' => $model->orderBy('payments.id', 'DESC')->paginate(15),
            'pager'    => model(PaymentModel::class)->pager,
            'status'   => $status,
        ]);
    }

    private function visibleBooking(string $code): array
    {
        $booking = model(BookingModel::class)->withDetail()->visibleTo($this->user)
            ->where('bookings.booking_code', $code)->first();

        return $booking ?? $this->notFound('Booking tidak ditemukan.');
    }
}
