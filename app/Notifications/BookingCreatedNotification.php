<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the DPC role whenever a new Sales Order / booking is created.
 */
class BookingCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Booking $booking) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'category' => 'booking_created',
            'title'    => 'New booking created',
            'message'  => "SO# {$this->booking->so_number} was booked and is ready for picklist processing.",
            'url'      => route('bookings.show', $this->booking->id),
            'booking_id' => $this->booking->id,
            'so_number'  => $this->booking->so_number,
        ];
    }
}
