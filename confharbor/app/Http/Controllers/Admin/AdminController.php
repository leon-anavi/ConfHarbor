<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

abstract class AdminController extends Controller
{
    /** Returns the user's role, refusing access to people outside the event. */
    protected function role(Request $request, Event $event): string
    {
        $role = $request->user()->roleFor($event);
        abort_unless($role !== null, 403);

        return $role;
    }

    protected function organiser(Request $request, Event $event): void
    {
        abort_unless($this->role($request, $event) === 'organiser', 403);
    }

    protected function eventData(Request $request, Event $event): array
    {
        return [...$event->only('slug', 'name'), 'role' => $this->role($request, $event)];
    }
}
