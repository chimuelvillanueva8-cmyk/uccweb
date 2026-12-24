<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSetup extends Seeder
{
    public function run(): void
    {
        $db = db_connect();
        $roleDefinitions = [
            'super-admin' => ['Super Admin', 'Full system access.'],
            'content-admin' => ['Content Admin', 'Manage all public content modules.'],
            'editor' => ['Editor', 'Read, create and edit permitted content.'],
        ];
        $roles = [];
        foreach ($roleDefinitions as $slug => [$name, $description]) {
            $existing = $db->table('admin_roles')->where('slug', $slug)->get()->getRowArray();
            if (! $existing) {
                $db->table('admin_roles')->insert(['name' => $name, 'slug' => $slug, 'description' => $description, 'status' => 'active', 'created_at' => date('Y-m-d H:i:s')]);
                $existing = ['id' => $db->insertID()];
            }
            $roles[$slug] = (int) $existing['id'];
        }
        $contentModules = ['announcements', 'events', 'pastors', 'officers', 'locations', 'gallery'];
        $contentPermissions = [];
        foreach ($contentModules as $module) {
            foreach (['read', 'create', 'edit', 'delete'] as $verb) {
                $key = $module . '.' . $verb;
                $contentPermissions[] = $key;
                $row = $db->table('admin_permissions')->where('permission_key', $key)->get()->getRowArray();
                if (! $row) $db->table('admin_permissions')->insert(['permission_key' => $key, 'label' => ucfirst($verb) . ' ' . $module, 'module' => $module, 'created_at' => date('Y-m-d H:i:s')]);
            }
        }
        $special = ['settings.manage' => ['Manage website settings', 'settings'], 'roles.manage' => ['Manage roles and permissions', 'roles'], 'admins.manage' => ['Manage admin accounts', 'admins'], 'logs.view' => ['View activity logs', 'logs']];
        foreach ($special as $key => [$label, $module]) {
            $row = $db->table('admin_permissions')->where('permission_key', $key)->get()->getRowArray();
            if (! $row) $db->table('admin_permissions')->insert(['permission_key' => $key, 'label' => $label, 'module' => $module, 'created_at' => date('Y-m-d H:i:s')]);
        }
        $permissionRows = $db->table('admin_permissions')->get()->getResultArray();
        $permissionIds = [];
        foreach ($permissionRows as $row) $permissionIds[$row['permission_key']] = (int) $row['id'];
        foreach (['content-admin' => $contentPermissions, 'editor' => array_values(array_filter($contentPermissions, static fn ($key) => ! str_ends_with($key, '.delete')))] as $slug => $keys) {
            foreach ($keys as $key) {
                $exists = $db->table('role_permissions')->where(['role_id' => $roles[$slug], 'permission_id' => $permissionIds[$key]])->countAllResults() > 0;
                if (! $exists) $db->table('role_permissions')->insert(['role_id' => $roles[$slug], 'permission_id' => $permissionIds[$key], 'created_at' => date('Y-m-d H:i:s')]);
            }
        }
        $defaults = [
            'site_title' => 'Universal Church of Christ',
            'tagline' => 'A community of faith, hope, and service.',
            'intro' => 'Welcome. We are glad you are here. Join our community in worship, fellowship, and service.',
            'service_times' => '', 'contact_email' => '', 'contact_phone' => '', 'address' => '', 'footer_text' => 'Growing together in faith and service.',
        ];
        foreach ($defaults as $key => $value) {
            if ($db->table('website_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $db->table('website_settings')->insert(['setting_key' => $key, 'setting_value' => $value, 'is_public' => 1, 'created_at' => date('Y-m-d H:i:s')]);
            }
        }
    }
}
