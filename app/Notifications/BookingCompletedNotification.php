<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Broadcast to ALL active users once a booking's documents are fully
 * generated and the booking status flips to "completed".
 */
class BookingCompletedNotification extends Notification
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
            'category' => 'booking_completed',
            'title'    => 'Booking completed',
            'message'  => "SO# {$this->booking->so_number} is complete — documents have been generated.",
            'url'      => route('bookings.show', $this->booking->id),
            'booking_id' => $this->booking->id,
        ];
    }
}
