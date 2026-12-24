<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use CodeIgniter\Exceptions\PageNotFoundException;

class ContentController extends BaseController
{
    private function modules(): array
    {
        $statuses = ['draft'=>'Draft','published'=>'Published','archived'=>'Archived'];
        $locationChoices = ['church_location_id'=>['label'=>'Church location','type'=>'location','nullable'=>true]];
        return [
            'announcements'=>['table'=>'announcements','title'=>'Announcements','search'=>'title','image'=>'image_path','upload'=>'announcements','fields'=>[
                'title'=>['label'=>'Title','type'=>'text','required'=>true,'max'=>220], 'slug'=>['label'=>'URL slug','type'=>'text','max'=>240,'hint'=>'Leave blank to generate from the title.'],
                'excerpt'=>['label'=>'Short summary','type'=>'textarea','max'=>1500], 'body'=>['label'=>'Announcement','type'=>'textarea','required'=>true,'max'=>12000],
                'published_at'=>['label'=>'Publish date and time','type'=>'datetime-local','nullable'=>true], 'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
            'events'=>['table'=>'events','title'=>'Events','search'=>'title','image'=>'image_path','upload'=>'events','fields'=>[
                'title'=>['label'=>'Event title','type'=>'text','required'=>true,'max'=>220], 'slug'=>['label'=>'URL slug','type'=>'text','max'=>240],
                'description'=>['label'=>'Description','type'=>'textarea','max'=>12000], 'starts_at'=>['label'=>'Starts at','type'=>'datetime-local','required'=>true],
                'ends_at'=>['label'=>'Ends at','type'=>'datetime-local','nullable'=>true], 'venue'=>['label'=>'Venue','type'=>'text','max'=>220],
                'location_id'=>['label'=>'Church location','type'=>'location-id','nullable'=>true], 'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
            'pastors'=>['table'=>'pastors','title'=>'Pastors','search'=>'full_name','image'=>'photo_path','upload'=>'pastors','fields'=>[
                'full_name'=>['label'=>'Full name','type'=>'text','required'=>true,'max'=>160], 'position'=>['label'=>'Role / title','type'=>'text','max'=>120],
                'bio'=>['label'=>'Biography','type'=>'textarea','max'=>10000], 'email'=>['label'=>'Email','type'=>'email','max'=>190],
                'church_location_id'=>['label'=>'Church location','type'=>'location','nullable'=>true], 'sort_order'=>['label'=>'Display order','type'=>'number'],
                'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
            'officers'=>['table'=>'officers','title'=>'Church officers','search'=>'full_name','image'=>'photo_path','upload'=>'officers','fields'=>[
                'full_name'=>['label'=>'Full name','type'=>'text','required'=>true,'max'=>160], 'position'=>['label'=>'Office / title','type'=>'text','required'=>true,'max'=>120],
                'bio'=>['label'=>'Biography','type'=>'textarea','max'=>5000], 'church_location_id'=>['label'=>'Church location','type'=>'location','nullable'=>true],
                'sort_order'=>['label'=>'Display order','type'=>'number'], 'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
            'locations'=>['table'=>'church_locations','title'=>'Church locations','search'=>'name','fields'=>[
                'name'=>['label'=>'Congregation name','type'=>'text','required'=>true,'max'=>180], 'slug'=>['label'=>'URL slug','type'=>'text','max'=>190],
                'address'=>['label'=>'Street address','type'=>'textarea','max'=>1500], 'city'=>['label'=>'City','type'=>'text','max'=>100],
                'region'=>['label'=>'Region / province','type'=>'text','max'=>100], 'country'=>['label'=>'Country','type'=>'text','max'=>100],
                'phone'=>['label'=>'Phone','type'=>'text','max'=>60], 'email'=>['label'=>'Email','type'=>'email','max'=>190],
                'service_times'=>['label'=>'Service times','type'=>'textarea','max'=>2000], 'map_url'=>['label'=>'Map link (HTTPS)','type'=>'url','max'=>500],
                'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
            'gallery'=>['table'=>'gallery_albums','title'=>'Gallery albums','search'=>'title','image'=>'cover_image','upload'=>'gallery','fields'=>[
                'title'=>['label'=>'Album title','type'=>'text','required'=>true,'max'=>180], 'slug'=>['label'=>'URL slug','type'=>'text','max'=>200],
                'description'=>['label'=>'Description','type'=>'textarea','max'=>3000], 'status'=>['label'=>'Status','type'=>'select','choices'=>$statuses,'required'=>true],
            ]],
        ];
    }

    private function config(string $module): array
    {
        $modules = $this->modules();
        if (! isset($modules[$module])) throw PageNotFoundException::forPageNotFound();
        return $modules[$module];
    }

    public function index(string $module): string
    {
        $cfg=$this->config($module); $db=db_connect();
        $search=trim((string)$this->request->getGet('q')); $status=trim((string)$this->request->getGet('status'));
        $base=function() use($db,$cfg,$search,$status) {
            $q=$db->table($cfg['table']);
            if ($search!=='') $q->like($cfg['search'],$search);
            if ($status!=='' && in_array($status,['draft','published','archived'],true)) $q->where('status',$status);
            return $q;
        };
        $total=$base()->countAllResults(); $perPage=15; $page=max(1,(int)$this->request->getGet('page'));
        $rows=$base()->orderBy('updated_at','DESC')->limit($perPage,($page-1)*$perPage)->get()->getResultArray();
        $pages=max(1,(int)ceil($total/$perPage));
        return view('admin/content/index',['pageTitle'=>$cfg['title'],'headingAction'=>church_path('admin/content/'.$module.'/new'),'headingActionLabel'=>'Add '.rtrim($cfg['title'],'s'),'module'=>$module,'config'=>$cfg,'rows'=>$rows,'q'=>$search,'statusFilter'=>$status,'page'=>$page,'pages'=>$pages,'total'=>$total]);
    }

    public function form(string $module, ?int $id = null): string
    {
        $cfg=$this->config($module); $record=null;
        if ($id) { $record=db_connect()->table($cfg['table'])->where('id',$id)->get()->getRowArray(); if (!$record) throw PageNotFoundException::forPageNotFound(); }
        $locations=[];
        if (in_array($module,['events','pastors','officers'],true)) { try {$locations=db_connect()->table('church_locations')->select('id,name')->orderBy('name')->get()->getResultArray();} catch(\Throwable $e) {} }
        return view('admin/content/form',['pageTitle'=>($record?'Edit ':'Add ').$cfg['title'],'module'=>$module,'config'=>$cfg,'record'=>$record,'locations'=>$locations,'errors'=>session()->getFlashdata('errors') ?: []]);
    }

    public function save(string $module, ?int $id = null): \CodeIgniter\HTTP\RedirectResponse
    {
        $cfg=$this->config($module); $post=$this->request->getPost();
        $current=$id ? db_connect()->table($cfg['table'])->where('id',$id)->get()->getRowArray() : null;
        if ($id && ! $current) throw PageNotFoundException::forPageNotFound();
        $rules=[];
        foreach ($cfg['fields'] as $name=>$field) {
            if (!empty($field['required'])) $rules[$name]='required';
            if (($field['type']??'')==='email') $rules[$name]='permit_empty|valid_email|max_length['.$field['max'].']';
            elseif (($field['type']??'')==='url') $rules[$name]='permit_empty|valid_url|max_length['.$field['max'].']';
            elseif (isset($field['max'])) $rules[$name]=(!empty($field['required'])?'required':'permit_empty').'|max_length['.$field['max'].']';
        }
        if ($rules && ! $this->validateData($post,$rules)) return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $data=[];
        foreach ($cfg['fields'] as $name=>$field) {
            $value=$post[$name] ?? null;
            if ($name==='slug') continue;
            if (($field['type']??'')==='datetime-local') $value=$value ? str_replace('T',' ',(string)$value).(strlen((string)$value)===16?':00':'') : null;
            if (($field['type']??'')==='number') $value=(int)$value;
            if (($field['type']??'')==='location-id') $value=$value !== '' && $value !== null ? (int)$value : null;
            if (isset($field['choices']) && !array_key_exists((string)$value,$field['choices'])) return redirect()->back()->withInput()->with('error','Choose a valid status.');
            if ($value===null && empty($field['nullable']) && !empty($field['required'])) $value='';
            $data[$name]=is_string($value)?trim($value):$value;
        }
        if (isset($cfg['fields']['slug'])) {
            $source=trim((string)($post['slug'] ?? ''));
            if ($source==='') $source=(string)($post['title'] ?? $post['name'] ?? '');
            $data['slug']=$this->uniqueSlug($cfg['table'],$this->slugify($source),$id);
        }
        if ($module==='announcements') {
            $data['author_id']=(int)session()->get('admin_id');
            if (($data['status']??'')==='published' && empty($data['published_at'])) $data['published_at']=$current['published_at'] ?? date('Y-m-d H:i:s');
        }
        $newPath=null;
        if (isset($cfg['image'])) {
            try { $newPath=$this->uploadImage($cfg['upload']); }
            catch (\RuntimeException $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); }
            if ($newPath) $data[$cfg['image']]=$newPath;
        }
        $db=db_connect(); $db->transStart();
        if ($id) $db->table($cfg['table'])->where('id',$id)->update($data+['updated_at'=>date('Y-m-d H:i:s')]);
        else $db->table($cfg['table'])->insert($data+['created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
        $db->transComplete();
        if (! $db->transStatus()) return redirect()->back()->withInput()->with('error','The record could not be saved. Check that each required slug is unique.');
        $recordId=$id ?: (int)$db->insertID();
        if ($newPath && !empty($current[$cfg['image']])) $this->removeUploaded($current[$cfg['image']]);
        ActivityLogger::record($id?'content.updated':'content.created',$cfg['table'],$recordId);
        return redirect()->to(church_path('admin/content/'.$module))->with('success',$cfg['title'].($id?' updated.':' created.'));
    }

    public function delete(string $module, int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $cfg=$this->config($module); $db=db_connect(); $row=$db->table($cfg['table'])->where('id',$id)->get()->getRowArray();
        if (! $row) throw PageNotFoundException::forPageNotFound();
        $db->transStart(); $db->table($cfg['table'])->where('id',$id)->delete(); $db->transComplete();
        if (! $db->transStatus()) return redirect()->back()->with('error','The record could not be deleted.');
        if (isset($cfg['image']) && !empty($row[$cfg['image']])) $this->removeUploaded($row[$cfg['image']]);
        ActivityLogger::record('content.deleted',$cfg['table'],$id);
        return redirect()->to(church_path('admin/content/'.$module))->with('success',$cfg['title'].' item deleted.');
    }

    private function slugify(string $value): string
    {
        $value=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value) ?: $value;
        $value=strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-', $value),'-'));
        return mb_substr($value ?: 'item',0,220);
    }

    private function uniqueSlug(string $table, string $slug, ?int $id): string
    {
        $base=$slug; $n=2; $db=db_connect();
        while (true) {
            $q=$db->table($table)->where('slug',$slug);
            if ($id) $q->where('id !=',$id);
            if ($q->countAllResults()===0) return $slug;
            $suffix='-'.$n++; $slug=mb_substr($base,0,220-mb_strlen($suffix)).$suffix;
        }
    }

    private function uploadImage(string $folder): ?string
    {
        $file=$this->request->getFile('image');
        if (! $file || $file->getError()===UPLOAD_ERR_NO_FILE) return null;
        if (! $file->isValid() || $file->hasMoved()) throw new \RuntimeException('The selected image could not be uploaded.');
        if ($file->getSizeByUnit('kb')>3072) throw new \RuntimeException('Images must be 3 MB or smaller.');
        $mime=$file->getMimeType(); $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (! isset($extensions[$mime])) throw new \RuntimeException('Upload a valid JPEG, PNG, or WebP image.');
        $dimensions=@getimagesize($file->getTempName());
        if (! $dimensions || $dimensions[0]>8000 || $dimensions[1]>8000) throw new \RuntimeException('The image dimensions could not be verified or exceed 8000 pixels.');
        $directory=FCPATH.'uploads/'.$folder.'/';
        if (! is_dir($directory) && ! mkdir($directory,0750,true) && ! is_dir($directory)) throw new \RuntimeException('The image storage folder is not writable.');
        $name=bin2hex(random_bytes(18)).'.'.$extensions[$mime];
        if (! $file->move($directory,$name)) throw new \RuntimeException('The image could not be saved.');
        return 'uploads/'.$folder.'/'.$name;
    }

    private function removeUploaded(string $path): void
    {
        if (! preg_match('~\Auploads/[a-z]+/[a-f0-9]{36}\.(jpg|png|webp)\z~',$path)) return;
        $file=FCPATH.$path; if (is_file($file)) @unlink($file);
    }
}
