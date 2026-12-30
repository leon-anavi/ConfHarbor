<?php

namespace App\Http\Controllers\Cfp;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\ProposalNotification;
use App\Services\Invitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProposalController extends Controller
{
    private const LINK_RULE = 'bail|required|string|url:http,https|max:500|distinct';

    public function home()
    {
        $events = Event::orderBy('starts_on')->where('ends_on', '>=', now()->subDay()->toDateString())->get()
            ->filter(fn (Event $e) => $e->is_public || $e->isCfpOpen())
            ->map(fn (Event $e) => [
                ...$e->only('slug', 'name', 'description', 'venue', 'timezone'),
                'starts_on' => $e->starts_on->toDateString(),
                'ends_on' => $e->ends_on->toDateString(),
                'cfp_opens_at' => $e->cfp_opens_at?->format('Y-m-d H:i'),
                'cfp_closes_at' => $e->cfp_closes_at?->format('Y-m-d H:i'),
                'open' => $e->isCfpOpen(),
            ])->values();

        return Inertia::render('Cfp/Home', ['events' => $events]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $proposals = Proposal::whereHas('speakers', fn ($q) => $q->whereKey($user->id))
            ->with('event')->latest()->get()
            ->map(fn (Proposal $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'event' => $p->event->name,
                'status' => $p->statusForSpeaker(),
            ]);

        return Inertia::render('Cfp/Proposals', ['proposals' => $proposals]);
    }

    public function create(Event $event)
    {
        abort_unless($event->isCfpOpen(), 403, __('The call for papers is closed.'));

        return Inertia::render('Cfp/ProposalForm', ['event' => $this->eventData($event), 'proposal' => null]);
    }

    public function store(Request $request, Event $event)
    {
        abort_unless($event->isCfpOpen(), 403, __('The call for papers is closed.'));
        $user = $request->user();

        $proposal = new Proposal($this->validated($request, $event));
        $proposal->event()->associate($event);
        $proposal->submitter()->associate($user);
        $proposal->status = $request->boolean('finalize') ? 'submitted' : 'draft';
        $proposal->save();
        $proposal->speakers()->attach($user);
        $this->confirmReceipt($proposal);

        return redirect('cfp/proposals/'.$proposal->id)->with('success', __('Proposal saved.'));
    }

    public function edit(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        $status = $proposal->statusForSpeaker();

        return Inertia::render('Cfp/ProposalForm', [
            'event' => $this->eventData($proposal->event),
            'proposal' => [
                ...$proposal->only('id', 'title', 'abstract', 'description', 'track_id', 'session_type_id', 'language', 'notes', 'links', 'slides_name', 'slides_public'),
                'status' => $status,
                'editable' => $proposal->isEditable(),
                'can_upload' => $status === 'accepted',
                'is_submitter' => $proposal->user_id === $request->user()->id,
                'speakers' => $proposal->speakers->map->only('id', 'name'),
            ],
            'maxSlidesMb' => config('confharbor.max_slides_mb'),
        ]);
    }

    public function update(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_unless($proposal->isEditable(), 403);

        $proposal->fill($this->validated($request, $proposal->event));
        $submitting = $proposal->status === 'draft' && $request->boolean('finalize');
        if ($submitting) {
            $proposal->status = 'submitted';
        }
        $proposal->save();
        if ($submitting) {
            $this->confirmReceipt($proposal);
        }

        return back()->with('success', __('Proposal saved.'));
    }

    public function links(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_unless($proposal->isEditable(), 403);

        $proposal->links = $request->validate(['links' => 'present|array|max:20', 'links.*' => self::LINK_RULE], ['links.*.distinct' => __('This link has already been added.')])['links'];
        $proposal->save();

        return back();
    }

    public function destroy(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_unless($proposal->status === 'draft' && $proposal->user_id === $request->user()->id, 403);
        $proposal->delete();
        Storage::deleteDirectory('slides/'.$proposal->id);

        return redirect('cfp/proposals')->with('success', __('Proposal deleted.'));
    }

    public function withdraw(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_if(in_array($proposal->statusForSpeaker(), ['draft', 'withdrawn', 'rejected'], true), 403);

        $proposal->status = 'withdrawn';
        $proposal->decision_notified_at = null;
        $proposal->save();
        $proposal->slot()->delete();

        return back()->with('success', __('Proposal withdrawn.'));
    }

    public function addSpeaker(Request $request, Proposal $proposal)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_unless($proposal->isEditable(), 403);
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:191']);

        $speaker = Invitations::user($data['email'], $data['name']);
        if (! $proposal->hasSpeaker($speaker)) {
            $proposal->speakers()->attach($speaker);
            rescue(fn () => $speaker->notify(new ProposalNotification($proposal, 'speaker')));
            Invitations::send($speaker);
        }

        return back()->with('success', __('Speaker added.'));
    }

    public function removeSpeaker(Request $request, Proposal $proposal, User $user)
    {
        $this->authorizeSpeaker($request, $proposal);
        abort_unless($proposal->isEditable() && $user->id !== $proposal->user_id, 403);
        $proposal->speakers()->detach($user);

        return $user->is($request->user()) ? redirect('cfp/proposals') : back();
    }

    private function authorizeSpeaker(Request $request, Proposal $proposal): void
    {
        abort_unless($proposal->hasSpeaker($request->user()), 404);
    }

    private function confirmReceipt(Proposal $proposal): void
    {
        if ($proposal->status === 'submitted') {
            rescue(fn () => $proposal->submitter->notify(new ProposalNotification($proposal, 'received')));
        }
    }

    private function validated(Request $request, Event $event): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'abstract' => 'required|string|max:3000',
            'description' => 'nullable|string|max:20000',
            'track_id' => ['nullable', Rule::exists('tracks', 'id')->where('event_id', $event->id)],
            'session_type_id' => [$event->sessionTypes()->exists() ? 'required' : 'nullable', Rule::exists('session_types', 'id')->where('event_id', $event->id)],
            'language' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:5000',
            'links' => 'sometimes|array|max:20',
            'links.*' => self::LINK_RULE,
        ]);
    }

    private function eventData(Event $event): array
    {
        return [
            ...$event->only('slug', 'name'),
            'tracks' => $event->tracks()->get(['id', 'name']),
            'session_types' => $event->sessionTypes()->get(['id', 'name', 'duration']),
        ];
    }
}
