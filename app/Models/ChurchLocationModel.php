<?php

namespace App\Models;

use CodeIgniter\Model;

class ChurchLocationModel extends Model
{
    protected $table = 'church_locations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'slug', 'address', 'city', 'region', 'country', 'phone', 'email', 'service_times', 'map_url', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
