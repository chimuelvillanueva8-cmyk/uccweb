<?php

namespace App\Models;

use CodeIgniter\Model;

class WebsiteSettingModel extends Model
{
    protected $table = 'website_settings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['setting_key', 'setting_value', 'is_public'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
