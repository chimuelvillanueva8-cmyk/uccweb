<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ActivityLogController extends BaseController
{
    public function index(): string
    {
        try {
            $logs=db_connect()->table('activity_logs l')->select('l.*,u.name AS admin_name')->join('admin_users u','u.id=l.admin_user_id','left')->orderBy('l.created_at','DESC')->limit(250)->get()->getResultArray();
        } catch (\Throwable $e) {
            $logs=[];
            log_message('warning','Activity logs are unavailable.');
        }
        return view('admin/logs',['pageTitle'=>'Activity log','logs'=>$logs]);
    }
}
