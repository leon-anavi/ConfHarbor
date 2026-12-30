<?php

namespace App\Http\Controllers\Admin;

use App\Models\Event;
use App\Models\Slot;
use App\Services\ScheduleConflicts;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ScheduleController extends AdminController
{
    public function index(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $proposals = $event->proposals()->where('status', 'accepted')->with('speakers', 'track', 'sessionType')->orderBy('title')->get();

        return Inertia::render('Admin/Schedule', [
            'event' => $this->eventData($request, $event),
            'published' => (bool) $event->schedule_published_at,
            'isPublic' => $event->is_public,
            'days' => collect(CarbonPeriod::create($event->starts_on, $event->ends_on))->map->toDateString(),
            'rooms' => $event->rooms,
            'talks' => $proposals->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'speakers' => $p->speakers->pluck('name')->join(', '),
                'color' => $p->track?->color ?? '#64748b',
                'duration' => $p->sessionType?->duration ?? 30,
            ]),
            'slots' => $event->slots()->get()->map(fn (Slot $s) => [
                ...$s->only('id', 'room_id', 'proposal_id', 'title'),
                'starts_at' => $s->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $s->ends_at->format('Y-m-d\TH:i'),
            ]),
            'conflicts' => ScheduleConflicts::find($event),
        ]);
    }

    public function store(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $event->slots()->create($this->validated($request, $event));

        return back();
    }

    public function update(Request $request, Event $event, Slot $slot)
    {
        $this->organiser($request, $event);
        $slot->update($this->validated($request, $event, $slot));

        return back();
    }

    public function destroy(Request $request, Event $event, Slot $slot)
    {
        $this->organiser($request, $event);
        $slot->delete();

        return back();
    }

    public function publish(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $publish = $request->boolean('publish');

        if ($publish && ScheduleConflicts::find($event)) {
            return back()->with('error', __('Resolve all scheduling conflicts before publishing.'));
        }
        $event->schedule_published_at = $publish ? now() : null;
        if ($publish) {
            $event->is_public = true;
        }
        $event->save();

        return back()->with('success', $publish ? __('Schedule published.') : __('Schedule unpublished.'));
    }

    private function validated(Request $request, Event $event, ?Slot $slot = null): array
    {
        $data = $request->validate([
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('event_id', $event->id)],
            'proposal_id' => ['nullable', Rule::exists('proposals', 'id')->where('event_id', $event->id)->where('status', 'accepted'), Rule::unique('slots')->ignore($slot)],
            'title' => 'nullable|required_without:proposal_id|string|max:191',
            'starts_at' => 'required|date_format:Y-m-d\TH:i',
            'ends_at' => 'required|date_format:Y-m-d\TH:i|after:starts_at',
        ]);

        $start = CarbonImmutable::parse($data['starts_at']);
        $end = CarbonImmutable::parse($data['ends_at']);
        if ($start->toDateString() < $event->starts_on->toDateString() || $start->toDateString() > $event->ends_on->toDateString() || ! $start->isSameDay($end)) {
            throw ValidationException::withMessages(['starts_at' => __('The slot must be within a single day of the event.')]);
        }

        return $data;
    }
}
