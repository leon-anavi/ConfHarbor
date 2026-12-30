<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slot extends Model
{
    protected $fillable = ['room_id', 'proposal_id', 'title', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime:Y-m-d\TH:i', 'ends_at' => 'datetime:Y-m-d\TH:i'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }
}
