<?php

namespace App\Controllers;

use App\Libraries\SiteRepository;

class Home extends BaseController
{
    public function index(): string
    {
        $site = new SiteRepository();
        return view('public/home', [
            'site' => $site,
            'settings' => $site->settings(),
            'announcements' => $site->rows('announcements', 3, 'published_at', 'DESC'),
            'events' => $site->rows('events', 3, 'starts_at', 'ASC'),
            'pastors' => $site->rows('pastors', 4, 'sort_order', 'ASC'),
            'locations' => $site->rows('church_locations', 1, 'name', 'ASC'),
            'pageTitle' => 'Home',
        ]);
    }
}
