<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Notifications\ProposalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_from_submission_to_publication(): void
    {
        Notification::fake();
        Storage::fake();
        $admin = $this->user(admin: true);
        $speaker = $this->user(['name' => 'Sam Speaker', 'bio' => 'Sails.']);
        $reviewer = $this->user();
        $event = $this->event();
        $room = $event->rooms()->create(['name' => 'Main']);
        $criterion = $event->criteria()->create(['name' => 'Quality', 'max_score' => 5]);
        $event->members()->attach($reviewer, ['role' => 'reviewer']);

        $this->actingAs($speaker)->post('cfp/events/demo/submit', ['title' => '=Harbours', 'abstract' => 'About harbours', 'finalize' => true])->assertRedirect();
        $proposal = Proposal::sole();
        $this->assertSame('submitted', $proposal->status);
        Notification::assertSentTo($speaker, ProposalNotification::class);

        // Slides are only for accepted talks.
        $pdf = UploadedFile::fake()->createWithContent('slides.pdf', "%PDF-1.4\n%%EOF");
        $this->post("cfp/proposals/{$proposal->id}/slides", ['slides' => $pdf])->assertForbidden();

        $this->actingAs($reviewer)->get("cfp/admin/events/demo/proposals/{$proposal->id}")->assertNotFound();
        $this->actingAs($admin)->post('cfp/admin/events/demo/assign', ['per_proposal' => 1]);
        $this->actingAs($reviewer)->put("cfp/admin/events/demo/proposals/{$proposal->id}/review", ['scores' => [$criterion->id => 6]])->assertSessionHasErrors();
        $this->put("cfp/admin/events/demo/proposals/{$proposal->id}/review", ['scores' => [$criterion->id => 4], 'comment' => 'Good'])->assertSessionHasNoErrors();
        $this->assertSame(80.0, $proposal->fresh()->score());
        $this->post('cfp/admin/events/demo/decide', ['ids' => [$proposal->id], 'status' => 'accepted'])->assertForbidden();

        $this->actingAs($admin)->post('cfp/admin/events/demo/decide', ['ids' => [$proposal->id], 'status' => 'accepted']);
        // Not yet notified: the speaker must not learn the decision.
        $this->assertSame('submitted', $proposal->fresh()->statusForSpeaker());
        $this->post('cfp/admin/events/demo/notify', ['message' => 'See you']);
        $this->assertSame('accepted', $proposal->fresh()->statusForSpeaker());

        $this->actingAs($speaker)->post("cfp/proposals/{$proposal->id}/slides", ['slides' => $pdf, 'slides_public' => true])->assertSessionHasNoErrors();
        Storage::assertExists($proposal->fresh()->slides_path);

        $this->actingAs($admin)->post('cfp/admin/events/demo/slots', ['proposal_id' => $proposal->id, 'room_id' => $room->id, 'starts_at' => '2027-05-01T10:00', 'ends_at' => '2027-05-01T10:30'])->assertSessionHasNoErrors();

        // Nothing leaks before publication.
        $this->getJson('api/v1/events/demo')->assertNotFound();
        $event->update(['is_public' => true]);
        $this->getJson('api/v1/events/demo/talks')->assertOk()->assertJsonCount(0, 'data');

        $this->post('cfp/admin/events/demo/publish', ['publish' => true]);

        $this->getJson('api/v1/events/demo/schedule')->assertOk()
            ->assertJsonPath('data.0.talk.title', '=Harbours')
            ->assertJsonPath('data.0.starts_at', '2027-05-01T10:00:00+03:00')
            ->assertDontSee($speaker->email);
        $this->getJson('api/v1/events/demo/speakers')->assertJsonPath('data.0.bio', 'Sails.')->assertDontSee($speaker->email);
        $this->get('api/v1/events/demo/export.ics')->assertOk()->assertSee('DTSTART:20270501T070000Z', false);
        $this->get('api/v1/events/demo/export.csv')->assertOk()->assertSee("'=Harbours", false);
        $this->get("api/v1/events/demo/talks/{$proposal->id}/slides")->assertOk();
    }

    public function test_schedule_conflicts_block_publication(): void
    {
        $admin = $this->user(admin: true);
        $speaker = $this->user();
        $event = $this->event();
        [$a, $b] = [$event->rooms()->create(['name' => 'A']), $event->rooms()->create(['name' => 'B'])];

        foreach ([$a, $b] as $room) {
            $event->slots()->create(['proposal_id' => $this->proposal($event, $speaker, 'accepted')->id, 'room_id' => $room->id, 'starts_at' => '2027-05-01 10:00', 'ends_at' => '2027-05-01 10:30']);
        }
        // Back to back is fine; an item in all rooms overlapping a talk is not.
        $event->slots()->create(['title' => 'Coffee', 'starts_at' => '2027-05-01 10:30', 'ends_at' => '2027-05-01 11:00']);

        $this->actingAs($admin)->get('cfp/admin/events/demo/schedule')->assertInertia(fn ($page) => $page
            ->has('conflicts', 1)->where('conflicts.0.type', 'speaker'));
        $this->post('cfp/admin/events/demo/publish', ['publish' => true])->assertSessionHas('error');
        $this->assertNull($event->fresh()->schedule_published_at);

        $event->slots()->create(['title' => 'Lunch', 'starts_at' => '2027-05-01 10:15', 'ends_at' => '2027-05-01 10:30']);
        $this->get('cfp/admin/events/demo/schedule')->assertInertia(fn ($page) => $page->has('conflicts', 3));
    }

    public function test_speakers_cannot_reach_other_peoples_proposals(): void
    {
        $event = $this->event();
        $proposal = $this->proposal($event, $this->user());

        $this->actingAs($this->user());
        $this->get("cfp/proposals/{$proposal->id}")->assertNotFound();
        $this->post("cfp/proposals/{$proposal->id}/withdraw")->assertNotFound();
        $this->get("cfp/proposals/{$proposal->id}/slides")->assertNotFound();
    }

    public function test_speakers_manage_ordered_links(): void
    {
        $event = $this->event();
        $speaker = $this->user();
        $proposal = $this->proposal($event, $speaker);
        $path = "cfp/proposals/{$proposal->id}/links";
        [$a, $b] = ['https://example.org/a', 'https://example.org/b'];

        $this->actingAs($speaker)->put($path, ['links' => [$a, $b]])->assertSessionHasNoErrors();
        $this->put($path, ['links' => [$b, $a]]);
        $this->assertSame([$b, $a], $proposal->fresh()->links);

        foreach (['javascript:alert(1)', 'not a link'] as $bad) {
            $this->put($path, ['links' => [$bad]])->assertSessionHasErrors('links.0');
        }
        $this->put($path, ['links' => [$a, $a]])->assertSessionHasErrors();
        $this->put($path, ['links' => []])->assertSessionHasNoErrors();
        $this->assertSame([], $proposal->fresh()->links);

        $this->actingAs($this->user())->put($path, ['links' => [$a]])->assertNotFound();
        $event->update(['cfp_closes_at' => now()->subDay()->format('Y-m-d H:i')]);
        $this->actingAs($speaker)->put($path, ['links' => [$a]])->assertForbidden();
    }

    public function test_closed_call_refuses_submissions_and_edits(): void
    {
        $event = $this->event(['cfp_closes_at' => now()->subDay()->format('Y-m-d H:i')]);
        $speaker = $this->user();
        $proposal = $this->proposal($event, $speaker);

        $this->actingAs($speaker);
        $this->post('cfp/events/demo/submit', ['title' => 'x', 'abstract' => 'y'])->assertForbidden();
        $this->put("cfp/proposals/{$proposal->id}", ['title' => 'x', 'abstract' => 'y'])->assertForbidden();
    }

    public function test_organisers_are_limited_to_their_event(): void
    {
        $organiser = $this->user();
        $mine = $this->event();
        $other = $this->event(['slug' => 'other']);
        $mine->members()->attach($organiser, ['role' => 'organiser']);
        $foreign = $this->proposal($other, $this->user());
        $room = $other->rooms()->create(['name' => 'X']);

        $this->actingAs($organiser);
        $this->get('cfp/admin/events/other/proposals')->assertForbidden();
        $this->get("cfp/admin/events/demo/proposals/{$foreign->id}")->assertNotFound();
        $this->delete("cfp/admin/events/demo/setup/rooms/{$room->id}")->assertNotFound();
        $this->post('cfp/admin/events', [])->assertForbidden();
        $this->get('cfp/admin/users')->assertForbidden();
    }

    public function test_every_page_renders(): void
    {
        $admin = $this->user(admin: true);
        $event = $this->event();
        $proposal = $this->proposal($event, $admin);

        foreach (['cfp/login', 'cfp/register', 'cfp/forgot-password'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->actingAs($admin);
        foreach (['cfp', 'cfp/profile', 'cfp/proposals', 'cfp/events/demo/submit', "cfp/proposals/{$proposal->id}", 'cfp/admin/events', 'cfp/admin/users',
            'cfp/admin/events/demo/proposals', "cfp/admin/events/demo/proposals/{$proposal->id}", 'cfp/admin/events/demo/schedule', 'cfp/admin/events/demo/settings'] as $path) {
            $this->get($path)->assertOk();
        }
    }
}
