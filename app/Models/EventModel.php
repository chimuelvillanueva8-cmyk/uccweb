<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table = 'events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['location_id', 'title', 'slug', 'description', 'starts_at', 'ends_at', 'venue', 'image_path', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
