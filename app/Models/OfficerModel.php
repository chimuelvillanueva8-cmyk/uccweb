<?php

namespace App\Models;

use CodeIgniter\Model;

class OfficerModel extends Model
{
    protected $table = 'officers';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['church_location_id', 'full_name', 'position', 'bio', 'photo_path', 'sort_order', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
