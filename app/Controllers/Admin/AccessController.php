<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use CodeIgniter\Exceptions\PageNotFoundException;

class AccessController extends BaseController
{
    public function roles(): string
    {
        $db=db_connect(); $roles=$db->table('admin_roles r')->select('r.*')->orderBy('r.name')->get()->getResultArray();
        foreach($roles as &$role) $role['permission_count']=$db->table('role_permissions')->where('role_id',$role['id'])->countAllResults();
        return view('admin/access/roles',['pageTitle'=>'Roles & permissions','roles'=>$roles]);
    }

    public function roleForm(?int $id=null): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $db=db_connect(); $role=$id?$db->table('admin_roles')->where('id',$id)->get()->getRowArray():null;
        if($id&&!$role) throw PageNotFoundException::forPageNotFound();
        if($role&&$role['slug']==='super-admin') return redirect()->to(church_path('admin/access/roles'))->with('error','The protected Super Admin role cannot be edited.');
        $selected=[]; if($role) $selected=array_map('intval',array_column($db->table('role_permissions')->select('permission_id')->where('role_id',$id)->get()->getResultArray(),'permission_id'));
        $permissions=[]; foreach($db->table('admin_permissions')->orderBy('module')->orderBy('permission_key')->get()->getResultArray() as $permission) $permissions[$permission['module']][]=$permission;
        return view('admin/access/role_form',['pageTitle'=>$role?'Edit role':'Create role','role'=>$role,'selected'=>$selected,'permissions'=>$permissions]);
    }

    public function saveRole(): \CodeIgniter\HTTP\RedirectResponse
    {
        $post=$this->request->getPost();
        if(!$this->validateData($post,['name'=>'required|max_length[80]','description'=>'permit_empty|max_length[255]'])) return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $id=(int)($post['id']??0); $db=db_connect(); $existing=$id?$db->table('admin_roles')->where('id',$id)->get()->getRowArray():null;
        if($id&&!$existing) throw PageNotFoundException::forPageNotFound();
        if($existing&&$existing['slug']==='super-admin') return redirect()->to(church_path('admin/access/roles'))->with('error','The protected Super Admin role cannot be edited.');
        $name=trim((string)$post['name']); $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$name),'-'));
        if($slug==='') $slug='role'; $base=$slug; $suffix=2;
        while(true){$q=$db->table('admin_roles')->where('slug',$slug); if($id)$q->where('id !=',$id); if($q->countAllResults()===0)break; $slug=$base.'-'.$suffix++;}
        $ids=array_values(array_unique(array_filter(array_map('intval',(array)($post['permission_ids']??[])),static fn($v)=>$v>0)));
        if($ids&&$db->table('admin_permissions')->whereIn('id',$ids)->countAllResults()!==count($ids)) return redirect()->back()->withInput()->with('error','One or more selected permissions are invalid.');
        $db->transStart();
        $data=['name'=>$name,'slug'=>$slug,'description'=>trim((string)($post['description']??'')),'status'=>'active','updated_at'=>date('Y-m-d H:i:s')];
        if($id){$db->table('admin_roles')->where('id',$id)->update($data);$roleId=$id;$db->table('role_permissions')->where('role_id',$id)->delete();}
        else{$db->table('admin_roles')->insert($data+['created_at'=>date('Y-m-d H:i:s')]);$roleId=(int)$db->insertID();}
        foreach($ids as $permissionId)$db->table('role_permissions')->insert(['role_id'=>$roleId,'permission_id'=>$permissionId,'created_at'=>date('Y-m-d H:i:s')]);
        $db->transComplete(); if(!$db->transStatus())return redirect()->back()->withInput()->with('error','The role could not be saved.');
        ActivityLogger::record($id?'role.updated':'role.created','admin_roles',$roleId);
        return redirect()->to(church_path('admin/access/roles'))->with('success','Role and permissions saved.');
    }

    public function users(): string
    {
        $db=db_connect(); $q=trim((string)$this->request->getGet('q')); $builder=$db->table('admin_users u')->select('u.*,r.name AS role_name')->join('admin_roles r','r.id=u.role_id','left');
        if($q!=='')$builder->groupStart()->like('u.name',$q)->orLike('u.email',$q)->orLike('u.username',$q)->groupEnd();
        $users=$builder->orderBy('u.name')->get()->getResultArray();
        return view('admin/access/users',['pageTitle'=>'Admin accounts','users'=>$users,'q'=>$q]);
    }

    public function userForm(?int $id=null): string
    {
        $db=db_connect(); $user=$id?$db->table('admin_users')->where('id',$id)->get()->getRowArray():null;
        if($id&&!$user)throw PageNotFoundException::forPageNotFound();
        $roles=$db->table('admin_roles')->where('status','active')->orderBy('name')->get()->getResultArray();
        return view('admin/access/user_form',['pageTitle'=>$user?'Edit administrator':'Add administrator','user'=>$user,'roles'=>$roles]);
    }

    public function saveUser(?int $id=null): \CodeIgniter\HTTP\RedirectResponse
    {
        $post=$this->request->getPost(); $password=(string)($post['password']??'');
        $rules=['name'=>'required|max_length[120]','username'=>'required|max_length[80]','email'=>'required|valid_email|max_length[190]','role_id'=>'required|is_natural_no_zero'];
        if(!$id||$password!==''){$rules['password']='required|min_length[14]|max_length[128]';$rules['password_confirm']='required|matches[password]';}
        else {$rules['password_confirm']='permit_empty|matches[password]';}
        if($id)$rules['status']='required|in_list[active,inactive]';
        if(!$this->validateData($post,$rules))return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        if(!preg_match('/\\A[A-Za-z0-9._-]{3,80}\\z/',trim((string)$post['username'])))return redirect()->back()->withInput()->with('error','Use 3–80 letters, numbers, periods, underscores or hyphens for the username.');
        $db=db_connect(); $existing=$id?$db->table('admin_users')->where('id',$id)->get()->getRowArray():null;
        if($id&&!$existing)throw PageNotFoundException::forPageNotFound();
        $duplicate=$db->table('admin_users')->groupStart()->where('email',trim((string)$post['email']))->orWhere('username',trim((string)$post['username']))->groupEnd(); if($id)$duplicate->where('id !=',$id);
        if($duplicate->countAllResults()>0)return redirect()->back()->withInput()->with('error','That email address or username is already assigned to another administrator.');
        $role=$db->table('admin_roles')->where('id',(int)$post['role_id'])->where('status','active')->get()->getRowArray();
        if(!$role)return redirect()->back()->withInput()->with('error','Choose an active role.');
        $data=['role_id'=>(int)$role['id'],'name'=>trim((string)$post['name']),'username'=>trim((string)$post['username']),'email'=>trim((string)$post['email']),'status'=>$id?($post['status']??'active'):'active','updated_at'=>date('Y-m-d H:i:s')];
        if($password!=='')$data['password_hash']=password_hash($password,PASSWORD_DEFAULT);
        $db->transStart(); if($id)$db->table('admin_users')->where('id',$id)->update($data);else{$data['created_at']=date('Y-m-d H:i:s');$db->table('admin_users')->insert($data);}
        $db->transComplete(); if(!$db->transStatus())return redirect()->back()->withInput()->with('error','Administrator account could not be saved.');
        $userId=$id?: (int)$db->insertID(); ActivityLogger::record($id?'admin.updated':'admin.created','admin_users',$userId);
        return redirect()->to(church_path('admin/access/users'))->with('success','Administrator account saved.');
    }

    public function toggleUser(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if($id===(int)session()->get('admin_id'))return redirect()->back()->with('error','You cannot deactivate the account you are currently using.');
        $db=db_connect();$user=$db->table('admin_users')->where('id',$id)->get()->getRowArray();if(!$user)throw PageNotFoundException::forPageNotFound();
        $next=$user['status']==='active'?'inactive':'active';$db->table('admin_users')->where('id',$id)->update(['status'=>$next,'updated_at'=>date('Y-m-d H:i:s')]);
        ActivityLogger::record('admin.status_changed','admin_users',$id,'Status set to '.$next);
        return redirect()->to(church_path('admin/access/users'))->with('success','Administrator account is now '.$next.'.');
    }
}
