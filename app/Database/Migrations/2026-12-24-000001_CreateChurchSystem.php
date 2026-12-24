<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChurchSystem extends Migration
{
    private function stamps(): array
    {
        return [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }

    private function table(string $name, array $fields, array $unique = [], array $foreign = []): void
    {
        $this->forge->addField(array_merge(['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]], $fields, $this->stamps()));
        $this->forge->addKey('id', true);
        foreach ($unique as $key) $this->forge->addUniqueKey($key);
        foreach ($foreign as [$column, $table, $ref, $onDelete]) $this->forge->addForeignKey($column, $table, $ref, 'CASCADE', $onDelete);
        $this->forge->createTable($name, true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function up(): void
    {
        $this->table('admin_roles', ['name' => ['type' => 'VARCHAR', 'constraint' => 80], 'slug' => ['type' => 'VARCHAR', 'constraint' => 80], 'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active']], [['slug']]);
        $this->table('admin_permissions', ['permission_key' => ['type' => 'VARCHAR', 'constraint' => 100], 'label' => ['type' => 'VARCHAR', 'constraint' => 120], 'module' => ['type' => 'VARCHAR', 'constraint' => 60]], [['permission_key']]);
        $this->table('role_permissions', ['role_id' => ['type' => 'INT', 'unsigned' => true], 'permission_id' => ['type' => 'INT', 'unsigned' => true]], [['role_id', 'permission_id']], [['role_id','admin_roles','id','CASCADE'], ['permission_id','admin_permissions','id','CASCADE']]);
        $this->table('admin_users', ['role_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'name' => ['type' => 'VARCHAR', 'constraint' => 120], 'username' => ['type' => 'VARCHAR', 'constraint' => 80], 'email' => ['type' => 'VARCHAR', 'constraint' => 190], 'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'], 'last_login_at' => ['type' => 'DATETIME', 'null' => true]], [['username'], ['email']], [['role_id','admin_roles','id','SET NULL']]);
        $this->table('church_locations', ['name' => ['type' => 'VARCHAR', 'constraint' => 180], 'slug' => ['type' => 'VARCHAR', 'constraint' => 190], 'address' => ['type' => 'TEXT', 'null' => true], 'city' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], 'region' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], 'country' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], 'phone' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true], 'email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true], 'service_times' => ['type' => 'TEXT', 'null' => true], 'map_url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published']], [['slug']]);
        $this->table('announcements', ['author_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'title' => ['type' => 'VARCHAR', 'constraint' => 220], 'slug' => ['type' => 'VARCHAR', 'constraint' => 240], 'excerpt' => ['type' => 'TEXT', 'null' => true], 'body' => ['type' => 'LONGTEXT'], 'image_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'], 'published_at' => ['type' => 'DATETIME', 'null' => true]], [['slug'], ['status','published_at']], [['author_id','admin_users','id','SET NULL']]);
        $this->table('events', ['location_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'title' => ['type' => 'VARCHAR', 'constraint' => 220], 'slug' => ['type' => 'VARCHAR', 'constraint' => 240], 'description' => ['type' => 'LONGTEXT', 'null' => true], 'starts_at' => ['type' => 'DATETIME'], 'ends_at' => ['type' => 'DATETIME', 'null' => true], 'venue' => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true], 'image_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft']], [['slug'], ['status','starts_at']], [['location_id','church_locations','id','SET NULL']]);
        $this->table('pastors', ['church_location_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'full_name' => ['type' => 'VARCHAR', 'constraint' => 160], 'position' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true], 'bio' => ['type' => 'LONGTEXT', 'null' => true], 'photo_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true], 'sort_order' => ['type' => 'INT', 'default' => 0], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft']], [], [['church_location_id','church_locations','id','SET NULL']]);
        $this->table('officers', ['church_location_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'full_name' => ['type' => 'VARCHAR', 'constraint' => 160], 'position' => ['type' => 'VARCHAR', 'constraint' => 120], 'bio' => ['type' => 'TEXT', 'null' => true], 'photo_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'sort_order' => ['type' => 'INT', 'default' => 0], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published']], [], [['church_location_id','church_locations','id','SET NULL']]);
        $this->table('gallery_albums', ['title' => ['type' => 'VARCHAR', 'constraint' => 180], 'slug' => ['type' => 'VARCHAR', 'constraint' => 200], 'description' => ['type' => 'TEXT', 'null' => true], 'cover_image' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft']], [['slug']]);
        $this->table('gallery_images', ['album_id' => ['type' => 'INT', 'unsigned' => true], 'title' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true], 'caption' => ['type' => 'TEXT', 'null' => true], 'image_path' => ['type' => 'VARCHAR', 'constraint' => 500], 'sort_order' => ['type' => 'INT', 'default' => 0], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published']], [], [['album_id','gallery_albums','id','CASCADE']]);
        $this->table('website_settings', ['setting_key' => ['type' => 'VARCHAR', 'constraint' => 120], 'setting_value' => ['type' => 'LONGTEXT', 'null' => true], 'is_public' => ['type' => 'TINYINT', 'default' => 0]], [['setting_key']]);
        $this->table('activity_logs', ['admin_user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'action' => ['type' => 'VARCHAR', 'constraint' => 100], 'entity_type' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true], 'entity_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'details' => ['type' => 'TEXT', 'null' => true], 'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true], 'created_at' => ['type' => 'DATETIME', 'null' => true]], [], [['admin_user_id','admin_users','id','SET NULL']]);
        $this->table('password_resets', ['admin_user_id' => ['type' => 'INT', 'unsigned' => true], 'token_hash' => ['type' => 'VARCHAR', 'constraint' => 64], 'expires_at' => ['type' => 'DATETIME'], 'used_at' => ['type' => 'DATETIME', 'null' => true]], [['token_hash']], [['admin_user_id','admin_users','id','CASCADE']]);
        $this->forge->addField(['id' => ['type' => 'VARCHAR', 'constraint' => 128], 'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45], 'timestamp' => ['type' => 'INT', 'unsigned' => true, 'default' => 0], 'data' => ['type' => 'BLOB']]);
        $this->forge->addKey('id', true); $this->forge->addKey('timestamp'); $this->forge->createTable('ci_sessions', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        foreach (['ci_sessions','password_resets','activity_logs','website_settings','gallery_images','gallery_albums','officers','pastors','events','announcements','church_locations','admin_users','role_permissions','admin_permissions','admin_roles'] as $table) $this->forge->dropTable($table, true);
    }
}
