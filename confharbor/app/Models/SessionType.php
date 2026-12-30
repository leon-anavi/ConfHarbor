<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionType extends Model
{
    public $timestamps = false;

    protected $table = 'session_types';

    protected $fillable = ['name', 'duration'];
}
