<?php

namespace App\Controllers;

use App\Libraries\ActivityLogger;
use CodeIgniter\Exceptions\PageNotFoundException;

class Auth extends BaseController
{
    public function login(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (session()->has('admin_id')) return redirect()->to(church_path('admin'));
        return view('admin/auth/login');
    }

    public function attempt(): \CodeIgniter\HTTP\RedirectResponse
    {
        $input = $this->request->getPost();
        $rules = ['identity'=>'required|min_length[3]|max_length[190]', 'password'=>'required|max_length[256]'];
        if (! $this->validateData($input, $rules)) return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $ip = $this->request->getIPAddress();
        if (! service('throttler')->check('admin-login-' . hash('sha256', $ip), 5, 900)) return redirect()->back()->withInput()->with('error','Too many sign-in attempts. Try again in a few minutes.');
        $identity = trim((string)$input['identity']);
        $user = null;
        try {
            $user = db_connect()->table('admin_users')->groupStart()->where('email',$identity)->orWhere('username',$identity)->groupEnd()->get()->getRowArray();
        } catch (\Throwable $e) {
            log_message('warning','Admin login attempted before database setup.');
        }
        if (! $user || $user['status'] !== 'active' || ! password_verify((string)$input['password'], $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error','The username/email or password could not be verified.');
        }
        if (password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)) db_connect()->table('admin_users')->where('id',$user['id'])->update(['password_hash'=>password_hash((string)$input['password'],PASSWORD_DEFAULT)]);
        $db = db_connect();
        $role = $db->table('admin_roles')->where('id',$user['role_id'])->get()->getRowArray();
        $permissionRows = $role && $role['slug'] !== 'super-admin' ? $db->table('role_permissions rp')->select('p.permission_key')->join('admin_permissions p','p.id=rp.permission_id')->where('rp.role_id',$user['role_id'])->get()->getResultArray() : [];
        $permissionKeys = array_column($permissionRows ?: [],'permission_key');
        session()->regenerate(true);
        session()->set(['admin_id'=>(int)$user['id'],'admin_name'=>$user['name'],'admin_username'=>$user['username'],'admin_role_slug'=>$role['slug']??'','admin_permissions'=>$permissionKeys,'admin_last_seen'=>time()]);
        $db->table('admin_users')->where('id',$user['id'])->update(['last_login_at'=>date('Y-m-d H:i:s')]);
        ActivityLogger::record('admin.login','admin_users',(int)$user['id']);
        return redirect()->to(church_path('admin'))->with('success','Welcome back, '.$user['name'].'.');
    }

    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (session()->has('admin_id')) ActivityLogger::record('admin.logout','admin_users',(int)session()->get('admin_id'));
        session()->destroy();
        return redirect()->to(church_path('admin/login'))->with('success','You have been signed out.');
    }

    public function forgot(): string { return view('admin/auth/forgot'); }

    public function sendReset(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email = trim((string)$this->request->getPost('email'));
        if (! filter_var($email,FILTER_VALIDATE_EMAIL)) return redirect()->back()->withInput()->with('error','Enter a valid email address.');
        if (! service('throttler')->check('admin-reset-' . hash('sha256',$this->request->getIPAddress()), 3, 3600)) return redirect()->to(church_path('admin/forgot-password'))->with('success','If an active account exists for that address, a password-reset link will be sent.');
        try {
            $user = db_connect()->table('admin_users')->where('email',$email)->where('status','active')->get()->getRowArray();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $db = db_connect();
                $db->table('password_resets')->where('admin_user_id',$user['id'])->where('used_at',null)->update(['used_at'=>date('Y-m-d H:i:s')]);
                $db->table('password_resets')->insert(['admin_user_id'=>$user['id'],'token_hash'=>hash('sha256',$token),'expires_at'=>date('Y-m-d H:i:s',time()+3600),'created_at'=>date('Y-m-d H:i:s')]);
                $link = site_url('admin/reset-password/'.$token);
                $mailer = service('email');
                $mailer->setTo($user['email']);
                $mailer->setSubject('Reset your church admin password');
                $mailer->setMessage(view('emails/reset_password',['name'=>$user['name'],'link'=>$link]));
                if (! $mailer->send()) log_message('error','Password reset email delivery failed for account id {id}.',['id'=>$user['id']]);
            }
        } catch (\Throwable $e) { log_message('warning','Password reset could not be processed.'); }
        return redirect()->to(church_path('admin/forgot-password'))->with('success','If an active account exists for that address, a password-reset link will be sent.');
    }

    public function reset(string $token): string
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/',$token)) throw PageNotFoundException::forPageNotFound();
        $reset = $this->validReset($token);
        if (! $reset) throw PageNotFoundException::forPageNotFound();
        return view('admin/auth/reset',['token'=>$token]);
    }

    public function updatePassword(string $token): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/',$token)) throw PageNotFoundException::forPageNotFound();
        $reset = $this->validReset($token);
        if (! $reset) throw PageNotFoundException::forPageNotFound();
        $post = $this->request->getPost();
        if (! $this->validateData($post,['password'=>'required|min_length[12]|max_length[128]','password_confirm'=>'required|matches[password]'])) return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $db = db_connect();
        $db->transBegin();
        $db->table('password_resets')->where('id',$reset['id'])->where('used_at',null)->where('expires_at >',date('Y-m-d H:i:s'))->update(['used_at'=>date('Y-m-d H:i:s')]);
        if ($db->affectedRows() !== 1) { $db->transRollback(); return redirect()->to(church_path('admin/forgot-password'))->with('error','That reset link has expired or has already been used.'); }
        $db->table('admin_users')->where('id',$reset['admin_user_id'])->update(['password_hash'=>password_hash((string)$post['password'],PASSWORD_DEFAULT),'updated_at'=>date('Y-m-d H:i:s')]);
        if (! $db->transStatus()) { $db->transRollback(); return redirect()->back()->with('error','The password could not be updated. Please try again.'); }
        $db->transCommit();
        return redirect()->to(church_path('admin/login'))->with('success','Your password has been reset. You can now sign in.');
    }

    private function validReset(string $token): ?array
    {
        try { return db_connect()->table('password_resets')->where('token_hash',hash('sha256',$token))->where('used_at',null)->where('expires_at >',date('Y-m-d H:i:s'))->get()->getRowArray() ?: null; }
        catch (\Throwable $e) { return null; }
    }
}
