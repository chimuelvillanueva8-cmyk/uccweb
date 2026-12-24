<?php

namespace App\Controllers;

use App\Libraries\SiteRepository;
use CodeIgniter\Exceptions\PageNotFoundException;

class PublicSite extends BaseController
{
    private function listing(string $table, string $title, string $intro, string $order = 'created_at', string $direction = 'DESC'): string
    {
        $site = new SiteRepository();
        return view('public/listing', ['site'=>$site,'settings'=>$site->settings(),'records'=>$site->rows($table,100,$order,$direction),'table'=>$table,'pageTitle'=>$title,'intro'=>$intro]);
    }
    private function detailPage(string $table, string $column, string|int $key, string $title): string
    {
        $site = new SiteRepository();
        $record = $site->one($table,$column,$key);
        if (! $record) throw PageNotFoundException::forPageNotFound();
        return view('public/detail', ['site'=>$site,'settings'=>$site->settings(),'record'=>$record,'table'=>$table,'pageTitle'=>$title]);
    }
    public function announcements(): string { return $this->listing('announcements','Announcements','News, reflections, and updates from our church community.','published_at'); }
    public function announcement(string $slug): string { return $this->detailPage('announcements','slug',$slug,'Announcement'); }
    public function events(): string { return $this->listing('events','Events','Gather with us for worship, fellowship, and service.','starts_at','ASC'); }
    public function event(string $slug): string { return $this->detailPage('events','slug',$slug,'Event'); }
    public function pastors(): string { return $this->listing('pastors','Our Pastors','Meet the pastoral leaders who serve our congregations.','sort_order','ASC'); }
    public function pastor(int $id): string { return $this->detailPage('pastors','id',$id,'Pastor'); }
    public function officers(): string { return $this->listing('officers','Church Officers','Meet the people serving our church community.','sort_order','ASC'); }
    public function officer(int $id): string { return $this->detailPage('officers','id',$id,'Church Officer'); }
    public function locations(): string { return $this->listing('church_locations','Church Locations','Find a congregation and connect with us.','name','ASC'); }
    public function location(string $slug): string { return $this->detailPage('church_locations','slug',$slug,'Church Location'); }
    public function gallery(): string
    {
        $site = new SiteRepository();
        return view('public/gallery', ['site'=>$site,'settings'=>$site->settings(),'albums'=>$site->rows('gallery_albums',100,'created_at','DESC'),'pageTitle'=>'Gallery']);
    }
    public function album(string $slug): string
    {
        $site = new SiteRepository();
        $album = $site->one('gallery_albums','slug',$slug);
        if (! $album) throw PageNotFoundException::forPageNotFound();
        return view('public/album', ['site'=>$site,'settings'=>$site->settings(),'album'=>$album,'images'=>$site->albumImages((int)$album['id']),'pageTitle'=>$album['title']]);
    }
}
