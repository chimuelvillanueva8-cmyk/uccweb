<?php

namespace App\Models;

use CodeIgniter\Model;

class GalleryImageModel extends Model
{
    protected $table = 'gallery_images';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['album_id', 'title', 'caption', 'image_path', 'sort_order', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
