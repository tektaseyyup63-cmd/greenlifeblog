<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExceptionLog extends Model
{
    protected $fillable = ['exception_class', 'message', 'route_name', 'method', 'path', 'ip_address', 'trace', 'is_resolved', 'resolved_by', 'resolved_at'];

    protected function casts(): array
    {
        return ['is_resolved' => 'boolean', 'resolved_at' => 'datetime'];
    }
}
