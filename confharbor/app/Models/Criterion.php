<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Criterion extends Model
{
    public $timestamps = false;

    protected $table = 'criteria';

    protected $fillable = ['name', 'description', 'max_score', 'weight'];
}
