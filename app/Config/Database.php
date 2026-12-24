<?php

namespace Config;

use CodeIgniter\Database\Config;

class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;
    public string $defaultGroup = 'default';

    /** TiDB Cloud MySQL-compatible connection. Credentials are injected at runtime. */
    public array $default = [
        'DSN'          => '',
        'hostname'     => '',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => false,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => ['ssl_ca' => '/etc/ssl/certs/ca-certificates.crt', 'ssl_verify' => true],
        'compress'     => false,
        'strictOn'     => true,
        'failover'     => [],
        'port'         => 4000,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => ['date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'time' => 'H:i:s'],
    ];

    public array $tests = [
        'DSN' => '', 'hostname' => '127.0.0.1', 'username' => '', 'password' => '', 'database' => ':memory:',
        'DBDriver' => 'SQLite3', 'DBPrefix' => 'db_', 'pConnect' => false, 'DBDebug' => true,
        'charset' => 'utf8', 'DBCollat' => '', 'swapPre' => '', 'encrypt' => false, 'compress' => false,
        'strictOn' => true, 'failover' => [], 'port' => 3306, 'foreignKeys' => true, 'busyTimeout' => 1000,
        'dateFormat' => ['date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'time' => 'H:i:s'],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->default['hostname'] = (string) env('TIDB_HOST', '');
        $this->default['port'] = (int) env('TIDB_PORT', 4000);
        $this->default['database'] = (string) env('TIDB_DATABASE', 'universal_church');
        $this->default['username'] = (string) env('TIDB_USERNAME', '');
        $this->default['password'] = (string) env('TIDB_PASSWORD', '');
        $this->default['encrypt'] = [
            'ssl_ca' => (string) env('TIDB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt'),
            'ssl_verify' => true,
        ];
        if (ENVIRONMENT === 'testing') $this->defaultGroup = 'tests';
    }
}
