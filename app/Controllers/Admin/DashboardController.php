<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $counts = [];
        $dbReady = false;
        try {
            $db = db_connect(); $db->initialize(); $dbReady = (bool)$db->connID;
            foreach (['announcements'=>'Announcements','events'=>'Events','pastors'=>'Pastors','officers'=>'Officers','church_locations'=>'Church locations','gallery_albums'=>'Gallery albums'] as $table=>$label) $counts[$label] = $db->table($table)->countAllResults();
            $recent = $db->table('activity_logs l')->select('l.*,u.name AS admin_name')->join('admin_users u','u.id=l.admin_user_id','left')->orderBy('l.created_at','DESC')->limit(8)->get()->getResultArray();
        } catch (\Throwable $e) { $recent = []; log_message('warning','Admin dashboard database unavailable.'); }
        return view('admin/dashboard',['counts'=>$counts,'recent'=>$recent,'dbReady'=>$dbReady]);
    }
}
