<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'locale', 'affiliation', 'website', 'bio'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_admin' => 'boolean'];
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function events()
    {
        return $this->belongsToMany(Event::class)->withPivot('role');
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function isStaff(): bool
    {
        return $this->is_admin || $this->events()->exists();
    }

    public function roleFor(Event $event): ?string
    {
        if ($this->is_admin) {
            return 'organiser';
        }

        return $this->events()->whereKey($event->id)->first()?->pivot->role;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }
}
