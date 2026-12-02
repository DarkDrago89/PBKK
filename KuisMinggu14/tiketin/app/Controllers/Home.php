<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class Home extends BaseController
{
    public function index(): string
    {
        $events = model(EventModel::class);

        return view('public/home', [
            'title'      => 'TIKETIN - Temukan, Pesan, dan Nikmati Event Favoritmu',
            'categories' => model(EventCategoryModel::class)->withEventCount(),
            'popular'    => $events->upcomingPublished()->orderBy('total_sold', 'DESC')->findAll(4),
            'latest'     => model(EventModel::class)->upcomingPublished()->orderBy('events.created_at', 'DESC')->findAll(4),
            'cities'     => $events->cities(),
        ]);
    }
}
