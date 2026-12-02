<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\BusinessException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Tiketin;

/** Alur pemesanan customer: pilih tiket -> isi data -> booking (FR-026 s.d. FR-035). */
class BookingController extends BaseController
{
    /** GET /checkout/{slug}?qty[id]=n : ringkasan + form data pemesan & peserta. */
    public function checkout(string $slug): string|RedirectResponse
    {
        $event = model(EventModel::class)->withSummary()->where('events.slug', $slug)->where('events.status', 'published')->first()
            ?? $this->notFound('Acara tidak ditemukan.');

        $quantities = array_map('intval', (array) $this->request->getGet('qty'));
        $tickets    = model(TicketCategoryModel::class)->forEvent((int) $event['id']);

        try {
            $quote = (new BookingService())->quote($tickets, $quantities);
        } catch (BusinessException $e) {
            return redirect()->to('/events/' . $slug . '#tiket')->with('error', $e->getMessage());
        }

        return view('customer/checkout', [
            'title'      => 'Checkout - ' . $event['event_name'],
            'event'      => $event,
            'quote'      => $quote,
            'quantities' => $quantities,
            'timeout'    => config(Tiketin::class)->bookingTimeoutMinutes,
            'me'         => model(\App\Models\UserModel::class)->find($this->user['id']),
        ]);
    }

    /** POST /customer/bookings */
    public function store(): RedirectResponse
    {
        $event = model(EventModel::class)->find((int) $this->request->getPost('event_id'))
            ?? $this->notFound('Acara tidak ditemukan.');

        $rules = [
            'contact_name'  => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[100]'],
            'contact_email' => ['label' => 'Email pemesan', 'rules' => 'required|valid_email|max_length[150]'],
            'contact_phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|0)8[0-9]{7,12}$/]'],
            'attendees.*.*.name'  => 'permit_empty|max_length[100]',
            'attendees.*.*.email' => 'permit_empty|valid_email|max_length[150]',
            'agree'         => ['label' => 'Persetujuan', 'rules' => 'required'],
        ];
        $messages = [
            'contact_phone' => ['regex_match' => 'Nomor HP tidak valid (contoh: 081234567890).'],
            'agree'         => ['required' => 'Anda harus menyetujui syarat & ketentuan.'],
            'attendees.*.*.email' => ['valid_email' => 'Email peserta tidak valid.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $booking = (new BookingService())->create(
                $this->user,
                $event,
                array_map('intval', (array) $this->request->getPost('qty')),
                [
                    'name'  => trim((string) $this->request->getPost('contact_name')),
                    'email' => trim((string) $this->request->getPost('contact_email')),
                    'phone' => (string) $this->request->getPost('contact_phone'),
                ],
                (array) $this->request->getPost('attendees'),
            );
        } catch (BusinessException $e) {
            return redirect()->to('/events/' . $event['slug'] . '#tiket')->with('error', $e->getMessage());
        }

        if ((int) $booking['total_amount'] === 0) {
            (new \App\Services\PaymentService())->settleFree($booking);

            return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                ->with('success', 'Pendaftaran acara gratis berhasil. E-ticket Anda sudah terbit!');
        }

        return redirect()->to('/customer/bookings/' . $booking['booking_code'])
            ->with('success', 'Booking berhasil dibuat. Tiket Anda sudah direservasi, selesaikan pembayaran sebelum batas waktu.');
    }

    /** GET /customer/bookings : riwayat pemesanan (FR-035). */
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $model  = model(BookingModel::class)->withDetail()->visibleTo($this->user);
        if (array_key_exists($status, BookingModel::STATUS_LABELS)) {
            $model->where('bookings.status', $status);
        }

        return view('customer/bookings', [
            'title'    => 'Pesanan Saya - TIKETIN',
            'bookings' => $model->orderBy('bookings.id', 'DESC')->paginate(10),
            'pager'    => model(BookingModel::class)->pager,
            'status'   => $status,
        ]);
    }

    /** GET /customer/bookings/{code} : detail + pilih metode bayar (FR-036). */
    public function show(string $code): string
    {
        $booking = $this->ownedBooking($code);

        $tickets = [];
        if (in_array($booking['status'], ['paid', 'refunded'], true)) {
            $tickets = model(ETicketModel::class)->withDetail()->where('bookings.id', $booking['id'])->findAll();
        }

        return view('customer/booking_detail', [
            'title'    => 'Booking ' . $booking['booking_code'],
            'booking'  => $booking,
            'items'    => model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll(),
            'payments' => model(PaymentModel::class)->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
            'tickets'  => $tickets,
            'methods'  => config(Tiketin::class)->paymentMethods,
        ]);
    }

    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->ownedBooking($code);

        try {
            (new BookingService())->cancel($booking, $this->user);
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/customer/bookings/' . $code)->with('success', 'Booking dibatalkan dan tiket dikembalikan ke stok.');
    }

    /** Customer hanya boleh membuka booking miliknya (cegah IDOR -> 404). */
    private function ownedBooking(string $code): array
    {
        $booking = model(BookingModel::class)->findByCode($code);
        if (! $booking || (int) $booking['user_id'] !== $this->user['id']) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $booking;
    }
}
