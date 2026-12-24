<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public string $baseURL = 'http://localhost:8080/';
    public array $allowedHostnames = [];
    public string $indexPage = '';
    public string $uriProtocol = 'REQUEST_URI';
    public string $permittedURIChars = 'a-z 0-9~%.:_\-';
    public string $defaultLocale = 'en';
    public bool $negotiateLocale = false;
    public array $supportedLocales = ['en'];
    public string $appTimezone = 'Asia/Manila';
    public string $charset = 'UTF-8';
    public bool $forceGlobalSecureRequests = false;
    public array $proxyIPs = [];
    public bool $CSPEnabled = false;

    public function __construct()
    {
        parent::__construct();
        $this->baseURL = (string) env('app.baseURL', 'http://localhost:8080/');
        $this->forceGlobalSecureRequests = filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN);
        $trustedProxyIPs = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXY_IPS', '127.0.0.1,::1'))));
        $this->proxyIPs = array_fill_keys($trustedProxyIPs, 'X-Forwarded-For');
    }
}
