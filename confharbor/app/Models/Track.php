<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Track extends Model
{
    public $timestamps = false;

    protected $table = 'tracks';

    protected $fillable = ['name', 'color'];
}
