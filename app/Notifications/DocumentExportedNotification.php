<?php

namespace App\Notifications;

use App\Models\DeliveryDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the Sales Admin role every time a delivery document is exported.
 */
class DocumentExportedNotification extends Notification
{
    use Queueable;

    public function __construct(protected DeliveryDocument $document) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'category' => 'document_exported',
            'title'    => 'Document exported',
            'message'  => "{$this->document->document_number} ({$this->document->type}) for SO# {$this->document->so_number} was exported.",
            'url'      => route('documents.index'),
            'document_id' => $this->document->id,
        ];
    }
}
