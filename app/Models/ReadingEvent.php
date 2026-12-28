<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadingEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['post_id', 'user_id', 'viewed_at'];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }
}
