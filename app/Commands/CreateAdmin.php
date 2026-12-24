<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\AdminRoleModel;
use App\Models\AdminUserModel;

class CreateAdmin extends BaseCommand
{
    protected $group = 'Church';
    protected $name = 'church:admin:create';
    protected $description = 'Create the first administrator from BOOTSTRAP_ADMIN_* environment secrets.';
    protected $usage = 'church:admin:create';

    public function run(array $params)
    {
        $email = trim((string) env('BOOTSTRAP_ADMIN_EMAIL', ''));
        $name = trim((string) env('BOOTSTRAP_ADMIN_NAME', ''));
        $username = trim((string) env('BOOTSTRAP_ADMIN_USERNAME', ''));
        $password = (string) env('BOOTSTRAP_ADMIN_PASSWORD', '');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || $username === '' || strlen($password) < 14) {
            CLI::error('Set BOOTSTRAP_ADMIN_NAME, BOOTSTRAP_ADMIN_USERNAME, BOOTSTRAP_ADMIN_EMAIL and a unique BOOTSTRAP_ADMIN_PASSWORD (14+ characters) as runtime environment secrets.');
            return EXIT_ERROR;
        }
        $users = new AdminUserModel();
        if ($users->where('email', $email)->orWhere('username', $username)->first()) {
            CLI::error('An administrator with that email or username already exists.');
            return EXIT_ERROR;
        }
        $role = (new AdminRoleModel())->where('slug', 'super-admin')->first();
        if (! $role) { CLI::error('Run `php spark db:seed InitialSetup` first.'); return EXIT_ERROR; }
        $users->insert(['role_id' => $role['id'], 'name' => $name, 'username' => $username, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'status' => 'active']);
        CLI::write('Administrator account created. Remove the BOOTSTRAP_ADMIN_* runtime secrets now.', 'green');
        return EXIT_SUCCESS;
    }
}
