<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the CMCU role when invoices newly cross from "not yet due"
 * into an overdue bucket (i.e. the customer's payment-terms window,
 * e.g. 30 days, has elapsed and aging has started).
 */
class AgingOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected int $count,
        protected float $totalAmount
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    // public function toDatabase($notifiable): array
    // {
    //     return [
    //         'category' => 'aging_overdue',
    //         'title'    => 'Invoices now overdue',
    //         'message'  => "{$this->count} invoice(s) totaling ₱" . number_format($this->totalAmount, 2) . " have moved into an overdue aging bucket.",
    //         'url'      => route('aging.index'),
    //     ];
    // }
}
