<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->has('admin_id')) return redirect()->to(church_path('admin/login'))->with('error', 'Sign in to access the administration portal.');
        if ((int) session()->get('admin_last_seen') < time() - (int) env('ADMIN_IDLE_MINUTES', 30) * 60) {
            session()->destroy();
            return redirect()->to(church_path('admin/login'))->with('error', 'Your session expired. Please sign in again.');
        }
        session()->set('admin_last_seen', time());
        return null;
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
