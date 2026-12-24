<?php

namespace App\Libraries;

class ActivityLogger
{
    public static function record(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
    {
        try {
            db_connect()->table('activity_logs')->insert([
                'admin_user_id' => session()->get('admin_id') ?: null,
                'action' => mb_substr($action, 0, 100),
                'entity_type' => $entity ? mb_substr($entity, 0, 80) : null,
                'entity_id' => $entityId,
                'details' => $details ? mb_substr($details, 0, 1800) : null,
                'ip_address' => service('request')->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', 'Activity log insert unavailable: {message}', ['message' => $e->getMessage()]);
        }
    }
}
