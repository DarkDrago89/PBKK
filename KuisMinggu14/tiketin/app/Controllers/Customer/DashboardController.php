<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $uid = $this->user['id'];

        $count = fn (string $status) => model(BookingModel::class)->where(['user_id' => $uid, 'status' => $status])->countAllResults();

        return view('customer/dashboard', [
            'title'    => 'Dashboard - TIKETIN',
            'stats'    => [
                'pending' => $count('pending'),
                'paid'    => $count('paid'),
                'tickets' => model(ETicketModel::class)->withDetail()->where('bookings.user_id', $uid)
                    ->where('e_tickets.status', 'valid')->where('events.event_date >=', date('Y-m-d'))->countAllResults(),
                'spent'   => (int) (model(BookingModel::class)->selectSum('total_amount')->where(['user_id' => $uid, 'status' => 'paid'])->first()['total_amount'] ?? 0),
            ],
            'pendingBookings' => model(BookingModel::class)->withDetail()->where('bookings.user_id', $uid)
                ->where('bookings.status', 'pending')->orderBy('bookings.expired_at')->findAll(3),
            'nextTickets' => model(ETicketModel::class)->withDetail()->where('bookings.user_id', $uid)
                ->where('e_tickets.status', 'valid')->where('events.event_date >=', date('Y-m-d'))
                ->orderBy('events.event_date')->findAll(4),
            'recommended' => model(EventModel::class)->upcomingPublished()->orderBy('total_sold', 'DESC')->findAll(3),
        ]);
    }
}
