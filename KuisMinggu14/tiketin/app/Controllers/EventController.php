<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use Config\Tiketin;

/** Katalog & detail acara untuk publik/customer (FR-016, FR-017, FR-026). */
class EventController extends BaseController
{
    public function index(): string
    {
        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'category' => (string) $this->request->getGet('category'),
            'city'     => (string) $this->request->getGet('city'),
            'month'    => preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : '',
            'price'    => (string) $this->request->getGet('price'),
            'sort'     => (string) $this->request->getGet('sort'),
        ];

        $model  = model(EventModel::class);
        $events = $model->upcomingPublished()->applyFilters($filters)
            ->paginate(config(Tiketin::class)->eventsPerPage);

        return view('public/events', [
            'title'      => 'Jelajahi Event - TIKETIN',
            'events'     => $events,
            'pager'      => $model->pager,
            'filters'    => $filters,
            'categories' => model(EventCategoryModel::class)->withEventCount(),
            'cities'     => model(EventModel::class)->cities(),
        ]);
    }

    public function show(string $slug): string
    {
        $event = model(EventModel::class)->withSummary()->where('events.slug', $slug)->first();

        // Draft/review hanya boleh dilihat pengelolanya (pratinjau).
        $isManager = $this->user && in_array($this->user['role'], ['admin', 'organizer'], true)
            && ($this->user['role'] === 'admin' || (int) ($event['organizer_id'] ?? 0) === $this->user['id']);
        if (! $event || ($event['status'] !== 'published' && ! $isManager)) {
            $this->notFound('Acara tidak ditemukan atau belum dipublikasikan.');
        }

        $tickets = model(TicketCategoryModel::class)->forEvent((int) $event['id'], true);

        return view('public/event_detail', [
            'title'     => $event['event_name'] . ' - TIKETIN',
            'event'     => $event,
            'tickets'   => $tickets,
            'isPast'    => $event['event_date'] < date('Y-m-d'),
            'preview'   => $event['status'] !== 'published',
            'related'   => model(EventModel::class)->upcomingPublished()
                ->where('events.category_id', $event['category_id'])->where('events.id !=', $event['id'])->findAll(3),
        ]);
    }
}
