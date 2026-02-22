<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'client_id', 'user_id', 'action', 'entity_type',
        'entity_id', 'details', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'details'    => 'array',
        'created_at' => 'datetime',
    ];

    public static function log(string $action, string $entityType = null, int $entityId = null, array $details = []): void
    {
        static::create([
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'details'     => $details,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
            'user_id'     => auth()->id(),
        ]);
    }
}
