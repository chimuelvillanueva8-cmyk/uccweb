<?php

namespace App\Models;

use CodeIgniter\Model;

class GalleryAlbumModel extends Model
{
    protected $table = 'gallery_albums';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['title', 'slug', 'description', 'cover_image', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
