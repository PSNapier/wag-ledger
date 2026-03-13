<?php

namespace App\Notifications;

use App\Models\Location;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class MissedPlaytimeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Location $location,
        public Collection $missedEntries,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Missed Playtime Alert - {$this->location->name}")
            ->greeting("Missed Playtime Alert")
            ->line("The following dogs at **{$this->location->name}** did not meet their required playtime today and have no skip reason:");

        foreach ($this->missedEntries as $entry) {
            $actual = $entry->totalPlaytimeMinutes();
            $required = $entry->requiredPlaytimeMinutes();
            $message->line("- **{$entry->dog_name}** (Lodging: {$entry->lodging_number}) — {$actual}m of {$required}m required");
        }

        $message->line('Please review and take appropriate action.');

        return $message;
    }
}
