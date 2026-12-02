<?php

namespace App\Services;

use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventOfficerModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Validasi QR Code & check-in (FR-052 s.d. FR-060, PRD §11.4).
 */
class CheckInService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Apakah user boleh melakukan check-in di event ini? */
    public function canScan(array $user, array $event): bool
    {
        return match ($user['role']) {
            'admin'     => true,
            'organizer' => (int) $event['organizer_id'] === $user['id'],
            'officer'   => model(EventOfficerModel::class)
                ->where(['event_id' => $event['id'], 'officer_id' => $user['id']])->countAllResults() > 0,
            default     => false,
        };
    }

    /**
     * Validasi satu kode hasil scan (QR token) atau kode tiket yang diketik manual.
     *
     * @return array{status:string, message:string, ticket:?array}
     */
    public function validate(string $code, array $event, array $officer): array
    {
        $code   = trim($code);
        $ticket = null;

        if ($code !== '') {
            $ticket = model(ETicketModel::class)->withDetail()
                ->groupStart()
                ->where('e_tickets.qr_token', strtolower($code))
                ->orWhere('e_tickets.ticket_code', strtoupper($code))
                ->groupEnd()
                ->first();
        }

        $reject = fn (string $msg) => $this->record($event, $officer, $code, $ticket, 'rejected', $msg);

        // Urutan pemeriksaan: keaslian -> acara -> pembayaran -> status tiket -> waktu
        if (! $ticket) {
            return $reject('QR Code tidak dikenal. Tiket tidak terdaftar di TIKETIN.');
        }
        if ((int) $ticket['event_id'] !== (int) $event['id']) {
            return $reject("Tiket ini untuk acara lain: {$ticket['event_name']}.");
        }
        if ($ticket['booking_status'] !== 'paid') {
            return $reject('Pembayaran tiket belum lunas / booking tidak aktif.');
        }
        if ($ticket['status'] === 'cancelled') {
            return $reject('Tiket telah dibatalkan (refund).');
        }
        if ($ticket['status'] === 'used') {
            return $reject('Tiket SUDAH DIGUNAKAN pada ' . tgl($ticket['used_at'], false, true) . '.');
        }
        if ($event['event_date'] !== date('Y-m-d')) {
            return $reject('Check-in hanya dibuka pada hari acara (' . tgl($event['event_date']) . ').');
        }

        // Check-in atomik: bila dua petugas memindai tiket yang sama bersamaan,
        // hanya satu UPDATE yang mengubah 'valid' -> 'used'.
        $now = date('Y-m-d H:i:s');
        $this->db->query("UPDATE e_tickets SET status = 'used', used_at = ? WHERE id = ? AND status = 'valid'", [$now, $ticket['id']]);
        if ($this->db->affectedRows() !== 1) {
            return $reject('Tiket baru saja digunakan (dipindai bersamaan oleh petugas lain).');
        }

        $ticket['status']  = 'used';
        $ticket['used_at'] = $now;

        return $this->record($event, $officer, $code, $ticket, 'success', 'Check-in berhasil. Selamat datang!');
    }

    private function record(array $event, array $officer, string $code, ?array $ticket, string $status, string $msg): array
    {
        model(CheckInModel::class)->insert([
            'e_ticket_id'  => $ticket['id'] ?? null,
            'event_id'     => $event['id'],
            'officer_id'   => $officer['id'],
            'scanned_code' => mb_substr($code !== '' ? $code : '(kosong)', 0, 60),
            'checkin_time' => date('Y-m-d H:i:s'),
            'status'       => $status,
            'note'         => mb_substr($msg, 0, 150),
        ]);

        return ['status' => $status, 'message' => $msg, 'ticket' => $ticket];
    }

    /** Rekap kehadiran satu event (FR-060). */
    public function summary(int $eventId): array
    {
        $row = $this->db->table('e_tickets')
            ->select("COUNT(*) AS issued, SUM(CASE WHEN e_tickets.status = 'used' THEN 1 ELSE 0 END) AS checked_in")
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->where('bookings.event_id', $eventId)
            ->where('e_tickets.status !=', 'cancelled')
            ->get()->getRowArray();

        $issued  = (int) ($row['issued'] ?? 0);
        $checked = (int) ($row['checked_in'] ?? 0);

        return [
            'issued'     => $issued,
            'checked_in' => $checked,
            'remaining'  => $issued - $checked,
            'rate'       => $issued > 0 ? round($checked / $issued * 100, 1) : 0,
            'rejected'   => model(CheckInModel::class)->where(['event_id' => $eventId, 'status' => 'rejected'])->countAllResults(),
        ];
    }

    public function history(int $eventId, int $limit = 15): array
    {
        return $this->db->table('check_ins')
            ->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, booking_items.ticket_name, users.name AS officer_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id', 'left')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
            ->join('users', 'users.id = check_ins.officer_id')
            ->where('check_ins.event_id', $eventId)
            ->orderBy('check_ins.id', 'DESC')
            ->limit($limit)->get()->getResultArray();
    }
}
