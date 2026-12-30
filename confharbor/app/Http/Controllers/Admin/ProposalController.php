<?php

// AI-Generated: Uses OpenCode (Claude)

namespace App\Http\Controllers\Admin;

use App\Models\Event;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\ProposalNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProposalController extends AdminController
{
    public function index(Request $request, Event $event)
    {
        $user = $request->user();
        $organiser = $this->role($request, $event) === 'organiser';

        $proposals = $this->visible($request, $event)
            ->with('speakers', 'track', 'sessionType', 'reviews.scores.criterion', 'reviewers')
            ->orderBy('id')->get()
            ->map(fn (Proposal $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'speakers' => $p->speakers->pluck('name')->join(', '),
                'track' => $p->track?->name,
                'type' => $p->sessionType?->name,
                'status' => $p->status,
                'notified' => (bool) $p->decision_notified_at,
                // Reviewers do not see other people's scores until they have reviewed.
                'score' => $organiser || $p->reviews->contains('user_id', $user->id) ? $p->score() : null,
                'reviews' => $p->reviews->count(),
                'assigned' => $p->reviewers->count(),
                'reviewed' => $p->reviews->contains('user_id', $user->id),
            ]);

        return Inertia::render('Admin/Proposals', [
            'event' => $this->eventData($request, $event),
            'proposals' => $proposals,
        ]);
    }

    public function show(Request $request, Event $event, Proposal $proposal)
    {
        $user = $request->user();
        $organiser = $this->role($request, $event) === 'organiser';
        $this->ensureVisible($request, $event, $proposal);

        $proposal->load('speakers', 'track', 'sessionType', 'reviews.user', 'reviews.scores.criterion', 'reviewers');
        $own = $proposal->reviews->firstWhere('user_id', $user->id);

        return Inertia::render('Admin/Proposal', [
            'event' => $this->eventData($request, $event),
            'proposal' => [
                ...$proposal->only('id', 'title', 'abstract', 'description', 'language', 'status', 'slides_name'),
                'notes' => $proposal->notes,
                'links' => $proposal->links ?? [],
                'track' => $proposal->track?->name,
                'type' => $proposal->sessionType?->name,
                'speakers' => $proposal->speakers->map(fn (User $s) => [
                    ...$s->only('id', 'name', 'affiliation', 'bio', 'website'),
                    'email' => $organiser ? $s->email : null,
                ]),
                'score' => $organiser || $own ? $proposal->score() : null,
                'reviewers' => $organiser ? $proposal->reviewers->pluck('id') : [],
            ],
            'criteria' => $event->criteria,
            'own' => [
                'comment' => $own?->comment ?? '',
                'scores' => (object) ($own?->scores->pluck('score', 'criterion_id')->all() ?? []),
            ],
            'reviews' => $organiser || $own ? $proposal->reviews->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->user->name,
                'comment' => $r->comment,
                'scores' => $r->scores->map(fn ($s) => ['name' => $s->criterion->name, 'score' => $s->score, 'max' => $s->criterion->max_score]),
            ]) : [],
            'team' => $organiser ? $event->members()->orderBy('name')->get()->map->only('id', 'name') : [],
        ]);
    }

    public function review(Request $request, Event $event, Proposal $proposal)
    {
        $this->ensureVisible($request, $event, $proposal);
        abort_if($proposal->hasSpeaker($request->user()), 403, __('You cannot review your own proposal.'));

        $rules = ['comment' => 'nullable|string|max:5000', 'scores' => 'array'];
        foreach ($event->criteria as $criterion) {
            $rules["scores.{$criterion->id}"] = "required|integer|between:0,{$criterion->max_score}";
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($request, $event, $proposal, $data) {
            $review = $proposal->reviews()->updateOrCreate(['user_id' => $request->user()->id], ['comment' => $data['comment'] ?? null]);
            foreach ($event->criteria as $criterion) {
                $review->scores()->updateOrCreate(['criterion_id' => $criterion->id], ['score' => $data['scores'][$criterion->id]]);
            }
        });

        return back()->with('success', __('Review saved.'));
    }

    public function assign(Request $request, Event $event, Proposal $proposal)
    {
        $this->organiser($request, $event);
        $data = $request->validate([
            'reviewers' => 'present|array',
            'reviewers.*' => [Rule::exists('event_user', 'user_id')->where('event_id', $event->id)],
        ]);
        $speakers = $proposal->speakers->pluck('id');
        $proposal->reviewers()->sync(collect($data['reviewers'])->diff($speakers));

        return back()->with('success', __('Reviewers assigned.'));
    }

    /** Give every submitted proposal the requested number of reviewers, balancing the load. */
    public function autoAssign(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $data = $request->validate(['per_proposal' => 'required|integer|between:1,20']);

        $reviewers = $event->members()->wherePivot('role', 'reviewer')->pluck('users.id');
        $proposals = $event->proposals()->where('status', 'submitted')->with('reviewers', 'speakers')->get();
        $load = $reviewers->mapWithKeys(fn ($id) => [$id => $proposals->filter(fn ($p) => $p->reviewers->contains('id', $id))->count()])->all();

        foreach ($proposals as $proposal) {
            $missing = $data['per_proposal'] - $proposal->reviewers->count();
            if ($missing <= 0) {
                continue;
            }
            $excluded = $proposal->reviewers->pluck('id')->merge($proposal->speakers->pluck('id'));
            asort($load);
            foreach (collect(array_keys($load))->diff($excluded)->take($missing) as $id) {
                $proposal->reviewers()->attach($id);
                $load[$id]++;
            }
        }

        return back()->with('success', __('Reviewers assigned.'));
    }

    public function decide(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $data = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'status' => ['required', Rule::in([...Proposal::DECISIONS, 'submitted'])],
        ]);

        $proposals = $event->proposals()->whereIn('id', $data['ids'])->whereNotIn('status', ['draft', 'withdrawn'])->get();
        foreach ($proposals as $proposal) {
            if ($proposal->status === $data['status']) {
                continue;
            }
            $proposal->status = $data['status'];
            $proposal->decision_notified_at = null;
            $proposal->save();
            if ($data['status'] !== 'accepted') {
                $proposal->slot()->delete();
            }
        }

        return back()->with('success', __('Decision saved. Speakers are not informed until you send the notifications.'));
    }

    public function notify(Request $request, Event $event)
    {
        $this->organiser($request, $event);
        $data = $request->validate(['message' => 'nullable|string|max:2000']);

        $sent = $failed = 0;
        $pending = $event->proposals()->whereIn('status', Proposal::DECISIONS)->whereNull('decision_notified_at')->with('speakers', 'event')->get();
        // Shared hosting limits execution time; the rest is sent on the next click.
        foreach ($pending->take(50) as $proposal) {
            try {
                foreach ($proposal->speakers as $speaker) {
                    $speaker->notify(new ProposalNotification($proposal, $proposal->status, $data['message'] ?? null));
                }
                $proposal->decision_notified_at = now();
                $proposal->save();
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        return back()->with($failed ? 'error' : 'success', __('Notified: :sent, failed: :failed, remaining: :remaining.', [
            'sent' => $sent, 'failed' => $failed, 'remaining' => $pending->count() - $sent,
        ]));
    }

    private function visible(Request $request, Event $event)
    {
        $query = $event->proposals()->where('status', '!=', 'draft');
        if ($this->role($request, $event) !== 'organiser') {
            $userId = $request->user()->id;
            $query->whereHas('reviewers', fn ($q) => $q->whereKey($userId))
                ->whereDoesntHave('speakers', fn ($q) => $q->whereKey($userId));
        }

        return $query;
    }

    private function ensureVisible(Request $request, Event $event, Proposal $proposal): void
    {
        abort_unless($this->visible($request, $event)->whereKey($proposal->id)->exists(), 404);
    }
}
