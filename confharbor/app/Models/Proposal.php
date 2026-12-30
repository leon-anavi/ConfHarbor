<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proposal extends Model
{
    public const DECISIONS = ['accepted', 'waitlisted', 'rejected'];

    protected $fillable = ['title', 'abstract', 'description', 'track_id', 'session_type_id', 'language', 'notes', 'links'];

    protected function casts(): array
    {
        return ['decision_notified_at' => 'datetime', 'slides_public' => 'boolean', 'links' => 'array'];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function speakers()
    {
        return $this->belongsToMany(User::class, 'proposal_speakers');
    }

    public function reviewers()
    {
        return $this->belongsToMany(User::class, 'review_assignments');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }

    public function sessionType()
    {
        return $this->belongsTo(SessionType::class);
    }

    public function slot()
    {
        return $this->hasOne(Slot::class);
    }

    public function hasSpeaker(User $user): bool
    {
        return $this->speakers()->whereKey($user->id)->exists();
    }

    /** Decisions stay hidden from speakers until they have been notified. */
    public function statusForSpeaker(): string
    {
        return in_array($this->status, self::DECISIONS, true) && ! $this->decision_notified_at ? 'submitted' : $this->status;
    }

    public function isEditable(): bool
    {
        return in_array($this->statusForSpeaker(), ['draft', 'submitted'], true)
            && ! in_array($this->status, self::DECISIONS, true)
            && $this->event->isCfpOpen();
    }

    /** Weighted average of all review scores, as a percentage. */
    public function score(): ?float
    {
        $sum = $max = 0;
        foreach ($this->reviews as $review) {
            foreach ($review->scores as $score) {
                $sum += $score->score * $score->criterion->weight;
                $max += $score->criterion->max_score * $score->criterion->weight;
            }
        }

        return $max ? round(100 * $sum / $max, 1) : null;
    }
}
