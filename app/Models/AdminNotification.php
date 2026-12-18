<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdminNotification extends Model
{
    protected $fillable = [
        'type',
        'title',
        'message',
        'url',
        'entity_type',
        'entity_id',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * Safely record an admin notification without ever interrupting the caller's transaction/flow.
     */
    public static function notify(
        string $type,
        string $title,
        string $message,
        ?string $url = null,
        ?string $entityType = null,
        ?int $entityId = null
    ): ?self {
        try {
            if (! Schema::hasTable('admin_notifications')) {
                return null;
            }

            $cleanTitle = mb_substr(trim(strip_tags($title)), 0, 250);
            $cleanMessage = mb_substr(trim(strip_tags($message)), 0, 500);

            if ($entityType !== null && $entityId !== null) {
                return static::firstOrCreate(
                    [
                        'type' => $type,
                        'entity_type' => $entityType,
                        'entity_id' => $entityId,
                    ],
                    [
                        'title' => $cleanTitle,
                        'message' => $cleanMessage,
                        'url' => $url,
                        'is_read' => false,
                    ]
                );
            }

            return static::create([
                'title' => $cleanTitle,
                'message' => $cleanMessage,
                'url' => $url,
                'is_read' => false,
                'type' => $type,
            ]);
        } catch (\Throwable $e) {
            Log::warning('AdminNotification::notify failed: '.$e->getMessage());

            return null;
        }
    }
}
