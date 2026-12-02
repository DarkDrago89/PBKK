<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'contact_name', 'contact_email', 'contact_phone',
        'booking_date', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at',
    ];

    public const STATUS_LABELS = [
        'pending'   => ['Menunggu Pembayaran', 'warning'],
        'paid'      => ['Lunas', 'success'],
        'expired'   => ['Kedaluwarsa', 'secondary'],
        'cancelled' => ['Dibatalkan', 'danger'],
        'refunded'  => ['Refund', 'info'],
    ];

    /** Booking + info event + customer + jumlah tiket. */
    public function withDetail(): self
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date,
                events.start_time, events.venue, events.city, events.poster, events.organizer_id,
                event_categories.color AS category_color, event_categories.icon AS category_icon,
                users.name AS customer_name, users.email AS customer_email,
                (SELECT COALESCE(SUM(quantity), 0) FROM booking_items bi WHERE bi.booking_id = bookings.id) AS ticket_qty')
            ->join('events', 'events.id = bookings.event_id')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = bookings.user_id');
    }

    /** Scope booking sesuai hak akses: organizer hanya event miliknya (PRD §3 catatan *). */
    public function visibleTo(array $user): self
    {
        if ($user['role'] === 'organizer') {
            $this->where('events.organizer_id', $user['id']);
        } elseif ($user['role'] === 'customer') {
            $this->where('bookings.user_id', $user['id']);
        }

        return $this;
    }

    public function findByCode(string $code): ?array
    {
        return $this->withDetail()->where('bookings.booking_code', $code)->first();
    }
}
