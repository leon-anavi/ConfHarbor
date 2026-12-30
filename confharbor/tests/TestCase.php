<?php

namespace Tests;

use App\Models\Event;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function user(array $attributes = [], bool $admin = false, bool $verified = true): User
    {
        static $n = 0;
        $n++;
        $user = User::create([...['name' => "User {$n}", 'username' => "user{$n}", 'email' => "user{$n}@example.org", 'password' => 'password123'], ...$attributes]);
        $user->is_admin = $admin;
        $user->email_verified_at = $verified ? now() : null;
        $user->save();

        return $user;
    }

    protected function event(array $attributes = []): Event
    {
        return Event::create([...[
            'slug' => 'demo', 'name' => 'Demo Conf', 'timezone' => 'Europe/Sofia',
            'starts_on' => '2027-05-01', 'ends_on' => '2027-05-02',
            'cfp_opens_at' => now()->subWeek()->format('Y-m-d H:i'), 'cfp_closes_at' => now()->addWeek()->format('Y-m-d H:i'),
        ], ...$attributes]);
    }

    protected function proposal(Event $event, User $speaker, string $status = 'submitted', string $title = 'A talk'): Proposal
    {
        $proposal = new Proposal(['title' => $title, 'abstract' => 'Abstract']);
        $proposal->event()->associate($event);
        $proposal->submitter()->associate($speaker);
        $proposal->status = $status;
        $proposal->save();
        $proposal->speakers()->attach($speaker);

        return $proposal;
    }
}
