<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'venue', 'timezone', 'starts_on', 'ends_on', 'cfp_opens_at', 'cfp_closes_at', 'is_public'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'cfp_opens_at' => 'datetime:Y-m-d\TH:i',
            'cfp_closes_at' => 'datetime:Y-m-d\TH:i',
            'schedule_published_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Interpret a stored wall-clock value in the event time zone. */
    public function localTime(\DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value->format('Y-m-d H:i:s'), $this->timezone);
    }

    public function isCfpOpen(): bool
    {
        return $this->cfp_opens_at && $this->cfp_closes_at
            && now()->between($this->localTime($this->cfp_opens_at), $this->localTime($this->cfp_closes_at));
    }

    public function tracks()
    {
        return $this->hasMany(Track::class)->orderBy('name');
    }

    public function sessionTypes()
    {
        return $this->hasMany(SessionType::class)->orderBy('duration')->orderBy('name');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class)->orderBy('position')->orderBy('name');
    }

    public function criteria()
    {
        return $this->hasMany(Criterion::class)->orderBy('id');
    }

    public function proposals()
    {
        return $this->hasMany(Proposal::class);
    }

    public function slots()
    {
        return $this->hasMany(Slot::class)->orderBy('starts_at');
    }

    public function members()
    {
        return $this->belongsToMany(User::class)->withPivot('role');
    }
}
