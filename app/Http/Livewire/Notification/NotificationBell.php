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
        Auth::user()->notifications()->where('id', $id)->first()?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.notification.notification-bell', [
            'notifications' => $user->notifications()->limit(15)->get(),
            'unreadCount'   => $user->unreadNotifications()->count(),
        ]);
    }
}
