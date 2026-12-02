<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

/**
 * Laporan FR-061 s.d. FR-067. Setiap laporan mengembalikan struktur seragam
 * sehingga satu view/eksportir (Web, PDF, Excel) bisa dipakai untuk semuanya.
 * Organizer otomatis hanya melihat data event miliknya.
 */
class ReportService
{
    public const TYPES = [
        'sales'        => ['Penjualan & Pendapatan per Acara', 'FR-062, FR-064', 'bi-graph-up-arrow'],
        'categories'   => ['Penjualan per Kategori Tiket', 'FR-065', 'bi-tags'],
        'payments'     => ['Transaksi Pembayaran', 'FR-063', 'bi-credit-card'],
        'events'       => ['Daftar Acara', 'FR-061', 'bi-calendar-event'],
        'participants' => ['Daftar Peserta', 'FR-066', 'bi-people'],
        'attendance'   => ['Kehadiran Peserta', 'FR-067', 'bi-person-check'],
    ];

    private BaseConnection $db;

    public function __construct(private array $user)
    {
        $this->db = db_connect();
    }

    /**
     * @param array{from?:string,to?:string,event_id?:int|string} $f
     *
     * @return array{type:string,title:string,columns:array<string,string>,rows:list<array>,totals:array,money:list<string>}
     */
    public function build(string $type, array $f): array
    {
        // Tanggal wajib berformat YYYY-MM-DD yang valid (input disisipkan ke subquery laporan).
        $isDate = static fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $from   = $isDate($f['from'] ?? null) ? $f['from'] : date('Y-01-01');
        $to     = $isDate($f['to'] ?? null) ? $f['to'] : date('Y-12-31');

        [$columns, $rows, $money] = match ($type) {
            'sales'        => $this->sales($from, $to, $f),
            'categories'   => $this->categories($from, $to, $f),
            'payments'     => $this->payments($from, $to, $f),
            'events'       => $this->events($from, $to),
            'participants' => $this->participants($f),
            'attendance'   => $this->attendance($f),
            default        => throw new BusinessException('Jenis laporan tidak dikenal.'),
        };

        $totals = [];
        foreach ($columns as $key => $_) {
            if (in_array($key, $money, true) || in_array($key, ['tickets', 'quota', 'sold', 'bookings', 'issued', 'checked_in'], true)) {
                $totals[$key] = array_sum(array_column($rows, $key));
            }
        }

        return [
            'type'    => $type,
            'title'   => self::TYPES[$type][0],
            'period'  => in_array($type, ['participants', 'attendance'], true) ? null : [$from, $to],
            'columns' => $columns,
            'rows'    => $rows,
            'totals'  => $totals,
            'money'   => $money,
        ];
    }

    /** Batasi ke event milik organizer. */
    private function scope(BaseBuilder $b, array $f = []): BaseBuilder
    {
        if ($this->user['role'] === 'organizer') {
            $b->where('events.organizer_id', $this->user['id']);
        }
        if (! empty($f['event_id'])) {
            $b->where('events.id', (int) $f['event_id']);
        }

        return $b;
    }

    private function sales(string $from, string $to, array $f): array
    {
        $b = $this->db->table('bookings')
            ->select("events.event_name AS event, events.event_date AS date, COUNT(DISTINCT bookings.id) AS bookings,
                SUM(bookings.subtotal) AS ticket_revenue, SUM(bookings.admin_fee) AS admin_fee, SUM(bookings.total_amount) AS total,
                (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b2 ON b2.id = bi.booking_id
                  WHERE b2.event_id = events.id AND b2.status = 'paid' AND b2.paid_at BETWEEN '{$from} 00:00:00' AND '{$to} 23:59:59') AS tickets")
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.status', 'paid')
            ->where('bookings.paid_at >=', $from . ' 00:00:00')
            ->where('bookings.paid_at <=', $to . ' 23:59:59')
            ->groupBy('events.id')->orderBy('total', 'DESC');

        return [
            ['event' => 'Acara', 'date' => 'Tanggal', 'bookings' => 'Transaksi', 'tickets' => 'Tiket Terjual',
                'ticket_revenue' => 'Pendapatan Tiket', 'admin_fee' => 'Biaya Layanan', 'total' => 'Total Diterima'],
            $this->scope($b, $f)->get()->getResultArray(),
            ['ticket_revenue', 'admin_fee', 'total'],
        ];
    }

    private function categories(string $from, string $to, array $f): array
    {
        $b = $this->db->table('booking_items')
            ->select('events.event_name AS event, booking_items.ticket_name AS category, booking_items.unit_price AS price,
                SUM(booking_items.quantity) AS tickets, SUM(booking_items.subtotal) AS revenue')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.status', 'paid')
            ->where('bookings.paid_at >=', $from . ' 00:00:00')
            ->where('bookings.paid_at <=', $to . ' 23:59:59')
            ->groupBy('events.id, booking_items.ticket_category_id, booking_items.ticket_name, booking_items.unit_price')
            ->orderBy('events.event_name')->orderBy('revenue', 'DESC');

        return [
            ['event' => 'Acara', 'category' => 'Kategori Tiket', 'price' => 'Harga', 'tickets' => 'Terjual', 'revenue' => 'Pendapatan'],
            $this->scope($b, $f)->get()->getResultArray(),
            ['price', 'revenue'],
        ];
    }

    private function payments(string $from, string $to, array $f): array
    {
        $b = $this->db->table('payments')
            ->select('payments.payment_reference AS reference, bookings.booking_code AS booking, users.name AS customer,
                events.event_name AS event, payments.payment_method AS method, payments.payment_status AS status,
                payments.amount, payments.created_at AS created, payments.paid_at')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->where('payments.created_at >=', $from . ' 00:00:00')
            ->where('payments.created_at <=', $to . ' 23:59:59')
            ->orderBy('payments.id', 'DESC');
        $rows = $this->scope($b, $f)->get()->getResultArray();

        return [
            ['reference' => 'Referensi', 'booking' => 'Booking', 'customer' => 'Customer', 'event' => 'Acara',
                'method' => 'Metode', 'status' => 'Status', 'amount' => 'Nominal', 'created' => 'Dibuat', 'paid_at' => 'Dibayar'],
            $rows,
            ['amount'],
        ];
    }

    private function events(string $from, string $to): array
    {
        $b = $this->db->table('events')
            ->select("events.event_name AS event, event_categories.category_name AS category, events.event_date AS date,
                events.venue, events.city, users.name AS organizer, events.status,
                COALESCE(SUM(ticket_categories.quota),0) AS quota, COALESCE(SUM(ticket_categories.sold_qty),0) AS sold")
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->join('ticket_categories', 'ticket_categories.event_id = events.id', 'left')
            ->where('events.deleted_at', null)
            ->where('events.event_date >=', $from)->where('events.event_date <=', $to)
            ->groupBy('events.id')->orderBy('events.event_date');

        return [
            ['event' => 'Acara', 'category' => 'Kategori', 'date' => 'Tanggal', 'venue' => 'Venue', 'city' => 'Kota',
                'organizer' => 'Organizer', 'status' => 'Status', 'quota' => 'Kuota', 'sold' => 'Terjual'],
            $this->scope($b)->get()->getResultArray(),
            [],
        ];
    }

    private function participants(array $f): array
    {
        $b = $this->db->table('e_tickets')
            ->select('e_tickets.ticket_code AS ticket, e_tickets.attendee_name AS name, e_tickets.attendee_email AS email,
                booking_items.ticket_name AS category, events.event_name AS event, bookings.booking_code AS booking,
                e_tickets.status, e_tickets.used_at')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('events.event_date')->orderBy('e_tickets.attendee_name');

        return [
            ['ticket' => 'Kode Tiket', 'name' => 'Nama Peserta', 'email' => 'Email', 'category' => 'Kategori',
                'event' => 'Acara', 'booking' => 'Booking', 'status' => 'Status', 'used_at' => 'Waktu Check-in'],
            $this->scope($b, $f)->get()->getResultArray(),
            [],
        ];
    }

    private function attendance(array $f): array
    {
        $b = $this->db->table('events')
            ->select("events.event_name AS event, events.event_date AS date, events.venue,
                SUM(CASE WHEN e_tickets.status != 'cancelled' THEN 1 ELSE 0 END) AS issued,
                SUM(CASE WHEN e_tickets.status = 'used' THEN 1 ELSE 0 END) AS checked_in")
            ->join('bookings', "bookings.event_id = events.id AND bookings.status = 'paid'")
            ->join('booking_items', 'booking_items.booking_id = bookings.id')
            ->join('e_tickets', 'e_tickets.booking_item_id = booking_items.id')
            ->where('events.deleted_at', null)
            ->groupBy('events.id')->orderBy('events.event_date');
        $rows = $this->scope($b, $f)->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['rate'] = $r['issued'] > 0 ? round($r['checked_in'] / $r['issued'] * 100, 1) . '%' : '0%';
        }

        return [
            ['event' => 'Acara', 'date' => 'Tanggal', 'venue' => 'Venue', 'issued' => 'Tiket Terbit', 'checked_in' => 'Hadir', 'rate' => 'Tingkat Kehadiran'],
            $rows,
            [],
        ];
    }

    /* ------------------------------------------------------------------
     * Statistik dashboard (FR-068)
     * ---------------------------------------------------------------- */

    public function dashboard(): array
    {
        $paid = fn () => $this->scope($this->db->table('bookings')->join('events', 'events.id = bookings.event_id'))
            ->where('bookings.status', 'paid');

        $ticketsSold = $this->scope($this->db->table('booking_items')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id'))
            ->where('bookings.status', 'paid')->selectSum('booking_items.quantity', 'n')->get()->getRow()->n ?? 0;

        $events = $this->scope($this->db->table('events'))->where('events.deleted_at', null);

        // Penjualan 14 hari terakhir
        $since = date('Y-m-d', strtotime('-13 days'));
        $daily = $paid()->select('DATE(bookings.paid_at) AS d, SUM(bookings.total_amount) AS total, COUNT(*) AS n')
            ->where('bookings.paid_at >=', $since . ' 00:00:00')
            ->groupBy('DATE(bookings.paid_at)')->get()->getResultArray();
        $byDay = array_column($daily, null, 'd');
        $chart = ['labels' => [], 'revenue' => [], 'bookings' => []];
        for ($i = 13; $i >= 0; $i--) {
            $d                   = date('Y-m-d', strtotime("-{$i} days"));
            $chart['labels'][]   = date('d/m', strtotime($d));
            $chart['revenue'][]  = (int) ($byDay[$d]['total'] ?? 0);
            $chart['bookings'][] = (int) ($byDay[$d]['n'] ?? 0);
        }

        $byCategory = $this->scope($this->db->table('booking_items')
            ->select('event_categories.category_name AS label, event_categories.color, SUM(booking_items.quantity) AS n')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('event_categories', 'event_categories.id = events.category_id'))
            ->where('bookings.status', 'paid')->groupBy('event_categories.id')->get()->getResultArray();

        $checkins = $this->scope($this->db->table('e_tickets')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id'))
            ->select("SUM(CASE WHEN e_tickets.status = 'used' THEN 1 ELSE 0 END) AS used, SUM(CASE WHEN e_tickets.status != 'cancelled' THEN 1 ELSE 0 END) AS issued")
            ->get()->getRowArray();

        return [
            'events_total'     => (clone $events)->countAllResults(),
            'events_published' => (clone $events)->where('events.status', 'published')->countAllResults(),
            'events_review'    => (clone $events)->where('events.status', 'review')->countAllResults(),
            'tickets_sold'     => (int) $ticketsSold,
            'transactions'     => $paid()->countAllResults(),
            'revenue'          => (int) ($paid()->selectSum('bookings.total_amount', 'n')->get()->getRow()->n ?? 0),
            'pending'          => $this->scope($this->db->table('bookings')->join('events', 'events.id = bookings.event_id'))
                ->where('bookings.status', 'pending')->countAllResults(),
            'checked_in'       => (int) ($checkins['used'] ?? 0),
            'issued'           => (int) ($checkins['issued'] ?? 0),
            'chart'            => $chart,
            'by_category'      => $byCategory,
        ];
    }
}
