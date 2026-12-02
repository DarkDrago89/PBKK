<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Services\ReportService;

/** Dashboard Admin & Organizer (PRD §9.4, FR-068). Data otomatis dibatasi untuk organizer. */
class DashboardController extends BaseController
{
    public function index(): string
    {
        return view('manage/dashboard', [
            'title'   => 'Dashboard',
            'stats'   => (new ReportService($this->user))->dashboard(),
            'recent'  => model(BookingModel::class)->withDetail()->visibleTo($this->user)
                ->orderBy('bookings.id', 'DESC')->findAll(6),
            'popular' => model(EventModel::class)->withSummary()->ownedBy($this->user)
                ->where('events.status', 'published')->orderBy('total_sold', 'DESC')->findAll(5),
            'review'  => $this->user['role'] === 'admin'
                ? model(EventModel::class)->withSummary()->where('events.status', 'review')->findAll(5) : [],
        ]);
    }
}
