<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\ETicketModel;

/**
 * Penerbitan e-ticket (FR-045 s.d. FR-047).
 * Satu tiket = satu peserta = satu QR token acak (PRD §11.4).
 */
class TicketService
{
    /** Alfabet tanpa karakter yang mirip (0/O, 1/I/L) agar mudah dibaca petugas. */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Terbitkan tiket untuk seluruh item booking. Idempoten: item yang
     * sudah punya tiket dilewati, sehingga callback ganda tidak menggandakan tiket.
     *
     * @return int jumlah tiket baru
     */
    public function issueForBooking(int $bookingId): int
    {
        $tickets = model(ETicketModel::class);
        $items   = model(BookingItemModel::class)->where('booking_id', $bookingId)->findAll();
        $now     = date('Y-m-d H:i:s');
        $issued  = 0;

        foreach ($items as $item) {
            if ($tickets->where('booking_item_id', $item['id'])->countAllResults() > 0) {
                continue;
            }
            $attendees = json_decode($item['attendees'], true) ?: [];

            for ($i = 0; $i < (int) $item['quantity']; $i++) {
                $tickets->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $this->newTicketCode(),
                    'attendee_name'   => $attendees[$i]['name'] ?? '-',
                    'attendee_email'  => $attendees[$i]['email'] ?? '-',
                    'qr_token'        => bin2hex(random_bytes(20)), // 160-bit, tidak dapat ditebak
                    'status'          => 'valid',
                    'issued_at'       => $now,
                ]);
                $issued++;
            }
        }

        return $issued;
    }

    private function newTicketCode(): string
    {
        $model = model(ETicketModel::class);
        do {
            $code = 'TX-';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while ($model->where('ticket_code', $code)->countAllResults() > 0);

        return $code;
    }
}
