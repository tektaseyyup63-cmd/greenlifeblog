<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackReport extends Model
{
    protected $fillable = ['user_id', 'post_id', 'type', 'subject', 'message', 'status'];
}
