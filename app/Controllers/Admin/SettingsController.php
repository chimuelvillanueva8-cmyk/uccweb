<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;

class SettingsController extends BaseController
{
    private const FIELDS = ['site_title'=>'Church name','tagline'=>'Tagline','intro'=>'Homepage introduction','service_times'=>'Service information','contact_email'=>'Contact email','contact_phone'=>'Contact phone','address'=>'Public address','footer_text'=>'Footer text'];

    public function index(): string
    {
        $values = array_fill_keys(array_keys(self::FIELDS),'');
        try { foreach (db_connect()->table('website_settings')->whereIn('setting_key',array_keys(self::FIELDS))->get()->getResultArray() as $row) $values[$row['setting_key']] = $row['setting_value']; }
        catch (\Throwable $e) { log_message('warning','Website settings table is unavailable.'); }
        return view('admin/settings',['pageTitle'=>'Website settings','fields'=>self::FIELDS,'values'=>$values]);
    }

    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        $post = $this->request->getPost();
        if (! $this->validateData($post,['site_title'=>'required|max_length[180]','tagline'=>'permit_empty|max_length[250]','contact_email'=>'permit_empty|valid_email|max_length[190]','contact_phone'=>'permit_empty|max_length[60]','intro'=>'permit_empty|max_length[5000]','service_times'=>'permit_empty|max_length[3000]','address'=>'permit_empty|max_length[1000]','footer_text'=>'permit_empty|max_length[500]'])) return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $db = db_connect(); $db->transStart();
        foreach (self::FIELDS as $key=>$label) {
            $existing = $db->table('website_settings')->where('setting_key',$key)->get()->getRowArray();
            $data = ['setting_key'=>$key,'setting_value'=>trim((string)($post[$key] ?? '')),'is_public'=>1,'updated_at'=>date('Y-m-d H:i:s')];
            if ($existing) $db->table('website_settings')->where('id',$existing['id'])->update($data);
            else $db->table('website_settings')->insert($data+['created_at'=>date('Y-m-d H:i:s')]);
        }
        $db->transComplete();
        if (! $db->transStatus()) return redirect()->back()->with('error','Settings could not be saved.');
        ActivityLogger::record('settings.updated','website_settings');
        return redirect()->to(church_path('admin/settings'))->with('success','Website settings saved.');
    }
}
