<?php

namespace App\Models;

use CodeIgniter\Model;

/** Audit trail aktivitas penting (NFR-015). */
class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'activity', 'description', 'ip_address', 'created_at'];

    /** Catat aktivitas user yang sedang login (atau $userId eksplisit, mis. saat login). */
    public static function record(string $activity, string $description, ?int $userId = null): void
    {
        $ip = is_cli() ? '127.0.0.1' : service('request')->getIPAddress();

        model(self::class)->insert([
            'user_id'     => $userId ?? (session()->get('user_id') ?: null),
            'activity'    => $activity,
            'description' => mb_substr($description, 0, 255),
            'ip_address'  => $ip,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
