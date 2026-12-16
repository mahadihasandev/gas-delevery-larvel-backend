<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiErrorLog extends Model
{
    public $timestamps = false;

    protected $table = 'api_error_logs';

    protected $fillable = [
        'level',
        'status_code',
        'method',
        'path',
        'url',
        'exception_class',
        'message',
        'file',
        'line',
        'trace',
        'validation_errors',
        'request_payload',
        'user_id',
        'user_role',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'line' => 'integer',
            'validation_errors' => 'array',
            'request_payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
