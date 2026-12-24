<?php

namespace App\Models;

use CodeIgniter\Model;

class AnnouncementModel extends Model
{
    protected $table = 'announcements';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['author_id', 'title', 'slug', 'excerpt', 'body', 'image_path', 'status', 'published_at'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
