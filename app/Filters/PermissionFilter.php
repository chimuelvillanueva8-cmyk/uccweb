<?php

namespace App\Filters;

use App\Models\AdminUserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $uid = (int) session()->get('admin_id');
        if (! $uid) return redirect()->to(church_path('admin/login'));
        try {
            $user = (new AdminUserModel())->find($uid);
            if (! $user || $user['status'] !== 'active') return redirect()->to(church_path('admin/login'))->with('error', 'This account is not active.');
            $db = db_connect();
            $role = $db->table('admin_roles')->where('id', $user['role_id'])->get()->getRowArray();
            if ($role && $role['slug'] === 'super-admin') return null;
            $segments = $request->getUri()->getSegments();
            $required = $arguments[0] ?? '';
            if ($required === '' && ($segments[0] ?? '') === 'admin') {
                if (($segments[1] ?? '') === 'content') {
                    $module = $segments[2] ?? '';
                    $routeAction = $segments[3] ?? '';
                    $verb = match ($routeAction) {
                        '' => 'read', 'new', 'save' => 'create', 'edit', 'update' => 'edit', 'delete' => 'delete', default => '',
                    };
                    if ($request->getMethod() === 'POST' && $routeAction === 'save') $verb = 'create';
                    if (in_array($module, ['announcements','events','pastors','officers','locations','gallery'], true) && $verb !== '') $required = $module . '.' . $verb;
                } elseif (($segments[1] ?? '') === 'settings') $required = 'settings.manage';
                elseif (($segments[1] ?? '') === 'logs') $required = 'logs.view';
                elseif (($segments[1] ?? '') === 'access') $required = ($segments[2] ?? '') === 'roles' ? 'roles.manage' : 'admins.manage';
            }
            if ($required === '') return null;
            $allowed = $db->table('role_permissions rp')->join('admin_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $user['role_id'])->where('p.permission_key', $required)->countAllResults() > 0;
            if ($allowed) return null;
        } catch (\Throwable $e) {
            log_message('error', 'Authorization check failed: {message}', ['message' => $e->getMessage()]);
        }
        return service('response')->setStatusCode(403)->setBody('You do not have permission to perform this action.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void {}
}
