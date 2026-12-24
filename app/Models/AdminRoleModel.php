<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminRoleModel extends Model
{
    protected $table = 'admin_roles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'slug', 'description', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
