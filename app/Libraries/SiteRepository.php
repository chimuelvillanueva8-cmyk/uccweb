<?php

namespace App\Libraries;

class SiteRepository
{
    private $db = null;
    public bool $ready = false;

    private const TABLES = ['announcements','events','pastors','officers','church_locations','gallery_albums','gallery_images'];

    public function __construct()
    {
        if (trim((string) env('TIDB_HOST', '')) === '' || trim((string) env('TIDB_DATABASE', 'universal_church')) === '') return;
        try {
            $this->db = db_connect();
            $this->db->initialize();
            $this->ready = (bool) $this->db->connID;
        } catch (\Throwable $e) {
            log_message('warning', 'Public content database is not ready: {message}', ['message' => $e->getMessage()]);
            $this->ready = false;
        }
    }

    public function settings(): array
    {
        $defaults = ['site_title'=>'Universal Church of Christ','tagline'=>'A community of faith, hope, and service.','intro'=>'Welcome. Join our community in worship, fellowship, and service.','service_times'=>'','contact_email'=>'','contact_phone'=>'','address'=>'','footer_text'=>'Growing together in faith and service.'];
        if (! $this->ready) return $defaults;
        try {
            $rows = $this->db->table('website_settings')->where('is_public', 1)->get()->getResultArray();
            foreach ($rows ?: [] as $row) $defaults[$row['setting_key']] = $row['setting_value'];
        } catch (\Throwable $e) { log_message('warning', 'Website settings could not be read.'); }
        return $defaults;
    }

    public function rows(string $table, int $limit = 100, string $order = 'created_at', string $direction = 'DESC'): array
    {
        if (! $this->ready || ! in_array($table, self::TABLES, true)) return [];
        $allowedOrder = ['created_at','published_at','starts_at','sort_order','title','full_name','name'];
        if (! in_array($order, $allowedOrder, true)) $order = 'created_at';
        try {
            $builder = $this->db->table($table)->where('status', 'published');
            if ($table === 'announcements') $builder->groupStart()->where('published_at <=', date('Y-m-d H:i:s'))->orWhere('published_at', null)->groupEnd();
            if ($table === 'events') $builder->where('starts_at >=', date('Y-m-d H:i:s'))->orderBy('starts_at', 'ASC');
            else $builder->orderBy($order, $direction === 'ASC' ? 'ASC' : 'DESC');
            $query = $builder->limit(max(1, min(200, $limit)))->get();
            return $query ? ($query->getResultArray() ?: []) : [];
        } catch (\Throwable $e) { log_message('warning', 'Content query failed for {table}.', ['table' => $table]); return []; }
    }

    public function one(string $table, string $column, string|int $value): ?array
    {
        if (! $this->ready || ! in_array($table, self::TABLES, true) || ! in_array($column, ['slug','id'], true)) return null;
        try {
            $query = $this->db->table($table)->where($column, $value)->where('status', 'published')->get(1);
            return $query ? ($query->getRowArray() ?: null) : null;
        } catch (\Throwable $e) { log_message('warning', 'Content detail query failed for {table}.', ['table' => $table]); return null; }
    }

    public function albumImages(int $albumId): array
    {
        if (! $this->ready) return [];
        try { return $this->db->table('gallery_images')->where('album_id', $albumId)->where('status','published')->orderBy('sort_order','ASC')->get()->getResultArray() ?: []; }
        catch (\Throwable $e) { return []; }
    }
}
