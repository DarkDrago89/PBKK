<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_id', 'payment_reference', 'payment_method', 'va_number', 'amount',
        'payment_status', 'verified_by', 'paid_at',
    ];

    public const STATUS_LABELS = [
        'pending'  => ['Pending', 'warning'],
        'paid'     => ['Paid', 'success'],
        'failed'   => ['Failed', 'danger'],
        'expired'  => ['Expired', 'secondary'],
        'refunded' => ['Refunded', 'info'],
    ];

    public function withBooking(): self
    {
        return $this->select('payments.*, bookings.booking_code, bookings.status AS booking_status,
                bookings.expired_at, events.event_name, events.organizer_id, users.name AS customer_name')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id');
    }
}
