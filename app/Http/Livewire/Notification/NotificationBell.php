<?php

namespace App\Http\Livewire\Notification;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $open = false;

    protected $listeners = ['notification-received' => '$refresh'];

    public function toggle(): void
    {
        $this->open = !$this->open;
    }

    public function markAsRead(string $id): void
    {
        Auth::user()->notifications()
            ->where('id', $id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.notification.notification-bell', [
            // The list is hidden most of the time. Avoid fetching and
            // hydrating 15 JSON notification models on every global poll.
            'notifications' => $this->open
                ? $user->notifications()->limit(15)->get()
                : collect(),
            'unreadCount'   => $user->unreadNotifications()->count(),
        ]);
    }
}
