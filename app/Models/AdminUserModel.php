<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminUserModel extends Model
{
    protected $table = 'admin_users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['role_id', 'name', 'username', 'email', 'password_hash', 'status', 'last_login_at'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
