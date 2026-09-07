<?php

namespace App\Notifications;

use App\Models\Picklist;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the Sales Admin role whenever DPC creates a picklist.
 */
class PicklistCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Picklist $picklist) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'category' => 'picklist_created',
            'title'    => 'Picklist created',
            'message'  => "Picklist {$this->picklist->picklist_number} (DO# {$this->picklist->do_number}) was created.",
            'url'      => route('picklists.show', $this->picklist->id),
            'picklist_id' => $this->picklist->id,
        ];
    }
}
