<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewScore extends Model
{
    public $timestamps = false;

    protected $fillable = ['criterion_id', 'score'];

    public function criterion()
    {
        return $this->belongsTo(Criterion::class);
    }
}
