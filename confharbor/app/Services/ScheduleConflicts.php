<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Services;

use App\Models\Event;

class ScheduleConflicts
{
    /**
     * @return list<array{type: string, slots: array{int, int}, detail: string}>
     */
    public static function find(Event $event): array
    {
        $slots = $event->slots()->with('proposal.speakers', 'room')->get()->values();
        $conflicts = [];

        foreach ($slots as $i => $a) {
            foreach ($slots->slice($i + 1) as $b) {
                if ($a->starts_at >= $b->ends_at || $b->starts_at >= $a->ends_at) {
                    continue;
                }
                if (! $a->room_id || ! $b->room_id || $a->room_id === $b->room_id) {
                    $conflicts[] = ['type' => 'room', 'slots' => [$a->id, $b->id], 'detail' => $a->room?->name ?? $b->room?->name ?? ''];
                }
                if ($a->proposal && $b->proposal) {
                    foreach ($a->proposal->speakers->intersect($b->proposal->speakers) as $speaker) {
                        $conflicts[] = ['type' => 'speaker', 'slots' => [$a->id, $b->id], 'detail' => $speaker->name];
                    }
                }
            }
        }

        return $conflicts;
    }
}
