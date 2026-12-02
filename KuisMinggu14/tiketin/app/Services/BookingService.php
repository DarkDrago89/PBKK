<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use Throwable;

/**
 * Logika pemesanan (FR-026 s.d. FR-035) + reservasi stok anti-overselling (PRD §8.4).
 *
 *   Available = quota - reserved_qty - sold_qty
 *   booking dibuat   : reserved += qty   (atomik: UPDATE ... WHERE available >= qty)
 *   pembayaran sukses: reserved -= qty, sold += qty   (lihat PaymentService)
 *   expired / batal  : reserved -= qty
 */
class BookingService
{
    private BaseConnection $db;
    private Tiketin $config;

    public function __construct()
    {
        $this->db     = db_connect();
        $this->config = config(Tiketin::class);
    }

    /**
     * Total = (Harga × Qty) + Admin Fee − Discount  (PRD §11.1)
     *
     * @param array<int,int> $quantities [ticket_category_id => qty]
     * @param list<array>    $tickets    baris ticket_categories milik event
     *
     * @return array{items: list<array>, subtotal: int, admin_fee: int, discount: int, total: int, qty: int}
     */
    public function quote(array $tickets, array $quantities): array
    {
        $byId  = array_column($tickets, null, 'id');
        $items = [];
        $sub   = 0;
        $qty   = 0;

        foreach ($quantities as $ticketId => $q) {
            $q = (int) $q;
            if ($q <= 0) {
                continue;
            }
            $t = $byId[(int) $ticketId] ?? throw new BusinessException('Kategori tiket tidak valid untuk acara ini.');

            [$canBuy, $label] = TicketCategoryModel::saleState($t);
            if (! $canBuy) {
                throw new BusinessException("Tiket {$t['ticket_name']}: {$label}.");
            }
            if ($q > (int) $t['max_per_order']) {
                throw new BusinessException("Maksimal {$t['max_per_order']} tiket {$t['ticket_name']} per pemesanan.");
            }
            if ($q > TicketCategoryModel::available($t)) {
                throw new BusinessException("Sisa tiket {$t['ticket_name']} tinggal " . TicketCategoryModel::available($t) . '.');
            }

            $items[] = ['ticket' => $t, 'qty' => $q, 'subtotal' => $q * (int) $t['price']];
            $sub += $q * (int) $t['price'];
            $qty += $q;
        }

        if ($qty === 0) {
            throw new BusinessException('Pilih minimal satu tiket.');
        }
        if ($qty > $this->config->maxTicketsPerBooking) {
            throw new BusinessException("Maksimal {$this->config->maxTicketsPerBooking} tiket dalam satu pemesanan.");
        }

        $fee      = $this->adminFee($sub, $qty);
        $discount = 0; // voucher = future development (PRD §15.2)

        return [
            'items'     => $items,
            'subtotal'  => $sub,
            'admin_fee' => $fee,
            'discount'  => $discount,
            'total'     => $sub + $fee - $discount,
            'qty'       => $qty,
        ];
    }

    /**
     * Biaya layanan per transaksi.
     *
     * @param int $subtotal total harga tiket (sudah dikali qty)
     * @param int $qty      jumlah tiket dalam booking
     */
    public function adminFee(int $subtotal, int $qty): int
    {
        // Acara gratis tidak dikenai biaya layanan.
        if ($subtotal === 0) {
            return 0;
        }

        // TODO(human): tentukan kebijakan biaya layanan TIKETIN.
        // Saat ini: flat Rp5.000 per transaksi (PRD §11.1), berapa pun jumlah & harga tiketnya.
        return $this->config->adminFee;
    }

    /**
     * Membuat booking + reservasi stok dalam satu transaksi database (NFR-007).
     *
     * @param array<int,int>                         $quantities [ticket_category_id => qty]
     * @param array<int, list<array{name:string,email:string}>> $attendees  [ticket_category_id => peserta]
     * @param array{name:string,email:string,phone:string}      $contact
     */
    public function create(array $user, array $event, array $quantities, array $contact, array $attendees): array
    {
        if ($event['status'] !== 'published' || $event['event_date'] < date('Y-m-d')) {
            throw new BusinessException('Acara ini tidak lagi menerima pemesanan.');
        }

        $tickets = model(TicketCategoryModel::class)->forEvent((int) $event['id']);
        $quote   = $this->quote($tickets, $quantities);
        $now     = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            // 1) Reservasi stok secara atomik. Jika dua customer berebut tiket terakhir,
            //    hanya satu UPDATE yang memenuhi syarat WHERE (affectedRows = 1).
            foreach ($quote['items'] as $it) {
                $this->db->query(
                    "UPDATE ticket_categories SET reserved_qty = reserved_qty + ?, updated_at = ?
                     WHERE id = ? AND status = 'active' AND (quota - reserved_qty - sold_qty) >= ?",
                    [$it['qty'], $now, $it['ticket']['id'], $it['qty']],
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new BusinessException("Maaf, tiket {$it['ticket']['ticket_name']} baru saja habis.");
                }
            }

            // 2) Header booking (FR-031, FR-033)
            $bookingId = model(BookingModel::class)->insert([
                'booking_code'  => $this->newBookingCode(),
                'user_id'       => $user['id'],
                'event_id'      => $event['id'],
                'contact_name'  => $contact['name'],
                'contact_email' => strtolower($contact['email']),
                'contact_phone' => $contact['phone'],
                'booking_date'  => $now,
                'subtotal'      => $quote['subtotal'],
                'admin_fee'     => $quote['admin_fee'],
                'discount'      => $quote['discount'],
                'total_amount'  => $quote['total'],
                'status'        => 'pending',
                'expired_at'    => date('Y-m-d H:i:s', strtotime("+{$this->config->bookingTimeoutMinutes} minutes")),
            ]);

            // 3) Detail + snapshot harga (PRD §8.3) + data peserta per tiket
            foreach ($quote['items'] as $it) {
                $tid  = (int) $it['ticket']['id'];
                $list = [];
                for ($i = 0; $i < $it['qty']; $i++) {
                    $a      = $attendees[$tid][$i] ?? [];
                    $list[] = [
                        'name'  => trim($a['name'] ?? '') ?: $contact['name'],
                        'email' => strtolower(trim($a['email'] ?? '') ?: $contact['email']),
                    ];
                }
                model(BookingItemModel::class)->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $tid,
                    'ticket_name'        => $it['ticket']['ticket_name'],
                    'quantity'           => $it['qty'],
                    'unit_price'         => $it['ticket']['price'],
                    'subtotal'           => $it['subtotal'],
                    'attendees'          => json_encode($list, JSON_UNESCAPED_UNICODE),
                ]);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $booking = model(BookingModel::class)->find($bookingId);
        ActivityLogModel::record('booking.create', "Booking {$booking['booking_code']} ({$quote['qty']} tiket) untuk {$event['event_name']}", $user['id']);

        return $booking;
    }

    /**
     * Mengakhiri booking pending dan melepas stok yang direservasi.
     * Guard "WHERE status = 'pending'" membuat proses ini aman dipanggil berulang/bersamaan.
     */
    public function release(int $bookingId, string $newStatus): bool
    {
        if (! in_array($newStatus, ['expired', 'cancelled'], true)) {
            throw new \InvalidArgumentException('Status release tidak valid.');
        }
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $this->db->query(
                "UPDATE bookings SET status = ?, updated_at = ? WHERE id = ? AND status = 'pending'",
                [$newStatus, $now, $bookingId],
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false; // sudah dibayar / sudah dilepas proses lain
            }

            $items = model(BookingItemModel::class)->where('booking_id', $bookingId)->findAll();
            foreach ($items as $it) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, updated_at = ? WHERE id = ? AND reserved_qty >= ?',
                    [$it['quantity'], $now, $it['ticket_category_id'], $it['quantity']],
                );
            }

            $this->db->query(
                "UPDATE payments SET payment_status = 'expired', updated_at = ? WHERE booking_id = ? AND payment_status = 'pending'",
                [$now, $bookingId],
            );

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return true;
    }

    /** FR-034: batalkan semua booking yang melewati batas waktu bayar. */
    public function expireOverdue(): int
    {
        $ids = model(BookingModel::class)->select('id')
            ->where('status', 'pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))
            ->findColumn('id') ?? [];

        $n = 0;
        foreach ($ids as $id) {
            $n += $this->release((int) $id, 'expired') ? 1 : 0;
        }

        return $n;
    }

    /** Customer membatalkan booking miliknya yang belum dibayar. */
    public function cancel(array $booking, array $user): void
    {
        if ($booking['status'] !== 'pending') {
            throw new BusinessException('Hanya booking yang menunggu pembayaran yang bisa dibatalkan.');
        }
        if (! $this->release((int) $booking['id'], 'cancelled')) {
            throw new BusinessException('Booking tidak dapat dibatalkan (status sudah berubah).');
        }
        ActivityLogModel::record('booking.cancel', "Booking {$booking['booking_code']} dibatalkan", $user['id']);
    }

    /**
     * Refund oleh admin: hanya booking lunas yang belum ada tiket terpakai.
     * Tiket dibatalkan dan kuota terjual dikembalikan.
     */
    public function refund(array $booking, array $admin): void
    {
        if ($booking['status'] !== 'paid') {
            throw new BusinessException('Hanya booking lunas yang dapat direfund.');
        }
        $now = date('Y-m-d H:i:s');

        $used = $this->db->table('e_tickets')->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $booking['id'])->where('e_tickets.status', 'used')->countAllResults();
        if ($used > 0) {
            throw new BusinessException('Refund ditolak: sebagian tiket sudah dipakai check-in.');
        }

        $this->db->transBegin();

        try {
            $this->db->query("UPDATE bookings SET status = 'refunded', updated_at = ? WHERE id = ? AND status = 'paid'", [$now, $booking['id']]);
            if ($this->db->affectedRows() !== 1) {
                throw new BusinessException('Status booking sudah berubah.');
            }
            $items = model(BookingItemModel::class)->where('booking_id', $booking['id'])->findAll();
            foreach ($items as $it) {
                $this->db->query(
                    'UPDATE ticket_categories SET sold_qty = sold_qty - ?, updated_at = ? WHERE id = ? AND sold_qty >= ?',
                    [$it['quantity'], $now, $it['ticket_category_id'], $it['quantity']],
                );
                $this->db->query("UPDATE e_tickets SET status = 'cancelled' WHERE booking_item_id = ? AND status = 'valid'", [$it['id']]);
            }
            $this->db->query("UPDATE payments SET payment_status = 'refunded', updated_at = ? WHERE booking_id = ? AND payment_status = 'paid'", [$now, $booking['id']]);
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ActivityLogModel::record('booking.refund', "Refund booking {$booking['booking_code']} sebesar " . rupiah($booking['total_amount']), $admin['id']);
    }

    private function newBookingCode(): string
    {
        do {
            $code = 'TKN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (model(BookingModel::class)->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }
}
