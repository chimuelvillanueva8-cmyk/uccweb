<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminPermissionModel extends Model
{
    protected $table = 'admin_permissions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['permission_key', 'label', 'module'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
