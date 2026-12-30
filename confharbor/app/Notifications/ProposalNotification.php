<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProposalNotification extends Notification
{
    /** @param  string  $kind  received, speaker, accepted, waitlisted or rejected */
    public function __construct(public Proposal $proposal, public string $kind, public ?string $message = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = ['title' => $this->proposal->title, 'event' => $this->proposal->event->name];
        [$subject, $line] = match ($this->kind) {
            'received' => ['Proposal received: :title', 'We have received your proposal ":title" for :event.'],
            'speaker' => ['You were added as a speaker: :title', 'You have been added as a speaker of the proposal ":title" for :event.'],
            'accepted' => ['Proposal accepted: :title', 'Congratulations! Your proposal ":title" has been accepted for :event. You can now upload your slides.'],
            'waitlisted' => ['Proposal on the waiting list: :title', 'Your proposal ":title" for :event has been placed on the waiting list. We will let you know if a slot becomes available.'],
            'rejected' => ['Proposal not accepted: :title', 'Unfortunately your proposal ":title" for :event has not been accepted. Thank you for submitting it.'],
        };

        $mail = (new MailMessage)
            ->subject(__($subject, $data))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__($line, $data));

        if ($this->message) {
            $mail->line($this->message);
        }

        return $mail->action(__('View your proposals'), route('cfp.proposals'))->salutation($data['event']);
    }
}
