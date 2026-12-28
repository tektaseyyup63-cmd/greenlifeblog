<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoricalEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['month', 'day', 'year', 'title', 'description', 'source_url'];
}
