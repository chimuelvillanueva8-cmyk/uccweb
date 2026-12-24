<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table = 'activity_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['admin_user_id', 'action', 'entity_type', 'entity_id', 'details', 'ip_address', 'created_at'];
    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
}
