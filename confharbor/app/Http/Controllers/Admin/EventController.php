<?php

namespace App\Http\Controllers\Admin;

use App\Models\Event;
use App\Models\Proposal;
use App\Models\User;
use App\Services\Invitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class EventController extends AdminController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $events = ($user->is_admin ? Event::query() : $user->events())
            ->withCount('proposals')->orderByDesc('starts_on')->get()
            ->map(fn (Event $e) => [
                ...$e->only('slug', 'name', 'proposals_count'),
                'starts_on' => $e->starts_on->toDateString(),
                'ends_on' => $e->ends_on->toDateString(),
                'role' => $user->roleFor($e),
            ]);

        return Inertia::render('Admin/Events', ['events' => $events, 'timezones' => timezone_identifiers_list()]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        $event = Event::create($this->validated($request));
        $event->criteria()->create(['name' => __('Overall quality'), 'max_score' => 5]);

        return redirect('cfp/admin/events/'.$event->slug.'/settings')->with('success', __('Event created.'));
    }

    public function edit(Request $request, Event $event)
    {
        $this->organiser($request, $event);

        return Inertia::render('Admin/Settings', [
            'event' => $this->eventData($request, $event),
            'settings' => $event->toArray(),
            'timezones' => timezone_identifiers_list(),
            'tracks' => $event->tracks,
            'session_types' => $event->sessionTypes,
            'rooms' => $event->rooms,
            'criteria' => $event->criteria,
            'members' => $event->members()->orderBy('name')->get()->map(fn (User $u) => [...$u->only('id', 'name', 'email'), 'role' => $u->pivot->role]),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $event->update($this->validated($request, $event));

        return redirect('cfp/admin/events/'.$event->slug.'/settings')->with('success', __('Settings saved.'));
    }

    public function destroy(Request $request, Event $event)
    {
        abort_unless($request->user()->is_admin, 403);
        $request->validate(['confirm' => ['required', Rule::in([$event->slug])]]);
        foreach ($event->proposals()->pluck('id') as $id) {
            Storage::deleteDirectory('slides/'.$id);
        }
        $event->delete();

        return redirect('cfp/admin/events')->with('success', __('Event deleted.'));
    }

    public function storeItem(Request $request, Event $event, string $kind)
    {
        $this->organiser($request, $event);
        [$relation, $rules] = $this->kind($kind);
        $event->{$relation}()->create($request->validate($rules));

        return back();
    }

    public function updateItem(Request $request, Event $event, string $kind, int $id)
    {
        $this->organiser($request, $event);
        [$relation, $rules] = $this->kind($kind);
        $event->{$relation}()->findOrFail($id)->update($request->validate($rules));

        return back()->with('success', __('Settings saved.'));
    }

    public function destroyItem(Request $request, Event $event, string $kind, int $id)
    {
        $this->organiser($request, $event);
        [$relation] = $this->kind($kind);
        $event->{$relation}()->findOrFail($id)->delete();

        return back();
    }

    public function addMember(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:191',
            'role' => ['required', Rule::in(['organiser', 'reviewer'])],
        ]);
        $user = Invitations::user($data['email'], $data['name']);
        $event->members()->syncWithoutDetaching([$user->id => ['role' => $data['role']]]);
        $event->members()->updateExistingPivot($user->id, ['role' => $data['role']]);
        Invitations::send($user);
        Invitations::confirmAddress($user);

        return back()->with('success', __('Team member saved.'));
    }

    public function removeMember(Request $request, Event $event, User $user)
    {
        $this->organiser($request, $event);
        $event->members()->detach($user);
        $user->belongsToMany(Proposal::class, 'review_assignments')
            ->detach($event->proposals()->pluck('id'));

        return back();
    }

    private function kind(string $kind): array
    {
        return match ($kind) {
            'tracks' => ['tracks', ['name' => 'required|string|max:191', 'color' => 'required|hex_color|size:7']],
            'session-types' => ['sessionTypes', ['name' => 'required|string|max:191', 'duration' => 'required|integer|between:5,600']],
            'rooms' => ['rooms', ['name' => 'required|string|max:191', 'capacity' => 'nullable|integer|between:1,1000000', 'position' => 'required|integer|between:0,1000']],
            'criteria' => ['criteria', ['name' => 'required|string|max:191', 'description' => 'nullable|string|max:500', 'max_score' => 'required|integer|between:2,100', 'weight' => 'required|integer|between:1,10']],
            default => abort(404),
        };
    }

    private function validated(Request $request, ?Event $event = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'slug' => ['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:60', Rule::unique('events')->ignore($event)],
            'description' => 'nullable|string|max:5000',
            'venue' => 'nullable|string|max:191',
            'timezone' => 'required|timezone:all',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'cfp_opens_at' => 'nullable|date|required_with:cfp_closes_at',
            'cfp_closes_at' => 'nullable|date|required_with:cfp_opens_at|after:cfp_opens_at',
            'is_public' => 'boolean',
        ]);
    }
}
