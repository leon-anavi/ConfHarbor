<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Proposal;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Read-only public API. Only public events are visible, and talks, speakers and
 * times only once the organisers have published the schedule.
 * Every field returned here is public: add new ones deliberately.
 */
class PublicController extends Controller
{
    public function events()
    {
        return ['data' => Event::where('is_public', true)->orderByDesc('starts_on')->get()->map($this->eventData(...))];
    }

    public function event(Event $event)
    {
        $this->ensurePublic($event);

        return ['data' => [
            ...$this->eventData($event),
            'tracks' => $event->tracks()->get(['id', 'name', 'color']),
            'rooms' => $event->rooms()->get(['id', 'name', 'capacity']),
            'session_types' => $event->sessionTypes()->get(['id', 'name', 'duration']),
        ]];
    }

    public function schedule(Event $event)
    {
        $this->ensurePublic($event);

        return ['data' => $this->slots($event)];
    }

    public function talks(Event $event)
    {
        $this->ensurePublic($event);

        return ['data' => $this->published($event)->map($this->talkData(...))->values()];
    }

    public function talk(Event $event, int $talk)
    {
        $this->ensurePublic($event);
        $proposal = $this->published($event)->firstWhere('id', $talk) ?? abort(404);

        return ['data' => $this->talkData($proposal)];
    }

    public function speakers(Event $event)
    {
        $this->ensurePublic($event);

        return ['data' => $this->speakerList($event)];
    }

    public function speaker(Event $event, int $speaker)
    {
        $this->ensurePublic($event);

        return ['data' => $this->speakerList($event)->firstWhere('id', $speaker) ?? abort(404)];
    }

    public function slides(Event $event, int $talk)
    {
        $this->ensurePublic($event);
        $proposal = $this->published($event)->firstWhere('id', $talk);
        abort_unless($proposal?->slides_public && $proposal->slides_path && Storage::exists($proposal->slides_path), 404);

        return Storage::download($proposal->slides_path, $proposal->slides_name);
    }

    public function export(Event $event, string $format)
    {
        $this->ensurePublic($event);
        $slots = $this->slots($event);
        $name = "{$event->slug}.{$format}";

        return match ($format) {
            'json' => response()->json(['event' => $this->eventData($event), 'schedule' => $slots], 200, ['Content-Disposition' => "attachment; filename={$name}"]),
            'csv' => response($this->csv($slots), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename={$name}"]),
            'ics' => response($this->ics($event, $slots), 200, ['Content-Type' => 'text/calendar; charset=UTF-8', 'Content-Disposition' => "attachment; filename={$name}"]),
        };
    }

    private function ensurePublic(Event $event): void
    {
        abort_unless($event->is_public, 404);
    }

    private function eventData(Event $e): array
    {
        return [
            ...$e->only('slug', 'name', 'description', 'venue', 'timezone'),
            'starts_on' => $e->starts_on->toDateString(),
            'ends_on' => $e->ends_on->toDateString(),
            'schedule_published' => (bool) $e->schedule_published_at,
            'cfp_open' => $e->isCfpOpen(),
        ];
    }

    /** @return Collection<int, Proposal> */
    private function published(Event $event): Collection
    {
        if (! $event->schedule_published_at) {
            return collect();
        }

        return $event->proposals()->where('status', 'accepted')->with('speakers', 'track', 'sessionType', 'slot.room')->orderBy('title')->get()
            ->each->setRelation('event', $event);
    }

    private function talkData(Proposal $p): array
    {
        return [
            ...$p->only('id', 'title', 'abstract', 'description', 'language'),
            'track' => $p->track?->only('id', 'name', 'color'),
            'type' => $p->sessionType?->only('id', 'name', 'duration'),
            'speakers' => $p->speakers->map->only('id', 'name'),
            'room' => $p->slot?->room?->only('id', 'name'),
            'starts_at' => $p->slot ? $p->event->localTime($p->slot->starts_at)->toIso8601String() : null,
            'ends_at' => $p->slot ? $p->event->localTime($p->slot->ends_at)->toIso8601String() : null,
            'slides' => $p->slides_public && $p->slides_path,
        ];
    }

    private function speakerList(Event $event): Collection
    {
        $talks = $this->published($event);

        return $talks->flatMap->speakers->unique('id')->sortBy('name')->values()->map(fn (User $s) => [
            ...$s->only('id', 'name', 'affiliation', 'website', 'bio'),
            'talks' => $talks->filter(fn ($p) => $p->speakers->contains('id', $s->id))->map->only('id', 'title')->values(),
        ]);
    }

    private function slots(Event $event): Collection
    {
        $talks = $this->published($event)->keyBy('id');
        if (! $event->schedule_published_at) {
            return collect();
        }

        return $event->slots()->with('room')->get()
            ->filter(fn (Slot $s) => ! $s->proposal_id || $talks->has($s->proposal_id))
            ->map(fn (Slot $s) => [
                'id' => $s->id,
                'title' => $s->proposal_id ? $talks[$s->proposal_id]->title : $s->title,
                'starts_at' => $event->localTime($s->starts_at)->toIso8601String(),
                'ends_at' => $event->localTime($s->ends_at)->toIso8601String(),
                'room' => $s->room?->only('id', 'name'),
                'talk' => $s->proposal_id ? $this->talkData($talks[$s->proposal_id]) : null,
            ])->values();
    }

    private function csv(Collection $slots): string
    {
        $out = fopen('php://temp', 'r+');
        // Prefix cells which spreadsheets would evaluate as formulas.
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        fputcsv($out, ['start', 'end', 'room', 'title', 'speakers', 'track'], escape: '');
        foreach ($slots as $s) {
            fputcsv($out, array_map($safe, [
                $s['starts_at'], $s['ends_at'], $s['room']['name'] ?? '', $s['title'],
                collect($s['talk']['speakers'] ?? [])->pluck('name')->join(', '), $s['talk']['track']['name'] ?? '',
            ]), escape: '');
        }
        rewind($out);

        return stream_get_contents($out);
    }

    private function ics(Event $event, Collection $slots): string
    {
        $text = fn (?string $v) => str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], (string) $v);
        $utc = fn (string $iso) => gmdate('Ymd\THis\Z', strtotime($iso));
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'confharbor';

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ConfHarbor//EN', 'X-WR-CALNAME:'.$text($event->name)];
        foreach ($slots as $s) {
            array_push($lines,
                'BEGIN:VEVENT',
                "UID:slot-{$s['id']}@{$host}",
                'DTSTAMP:'.$event->schedule_published_at->utc()->format('Ymd\THis\Z'),
                'DTSTART:'.$utc($s['starts_at']),
                'DTEND:'.$utc($s['ends_at']),
                'SUMMARY:'.$text($s['title']),
                'LOCATION:'.$text($s['room']['name'] ?? $event->venue),
                'DESCRIPTION:'.$text($s['talk']['abstract'] ?? ''),
                'END:VEVENT',
            );
        }
        $lines[] = 'END:VCALENDAR';

        // RFC 5545 limits lines to 75 octets; continuation lines start with a space.
        $folded = array_map(function (string $line) {
            $parts = [];
            while (strlen($line) > 74) {
                $part = mb_strcut($line, 0, 74);
                $parts[] = $part;
                $line = substr($line, strlen($part));
            }
            $parts[] = $line;

            return implode("\r\n ", $parts);
        }, $lines);

        return implode("\r\n", $folded)."\r\n";
    }
}
