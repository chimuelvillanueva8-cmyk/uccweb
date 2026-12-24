<?php

namespace App\Models;

use CodeIgniter\Model;

class PastorModel extends Model
{
    protected $table = 'pastors';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['church_location_id', 'full_name', 'position', 'bio', 'photo_path', 'email', 'sort_order', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
