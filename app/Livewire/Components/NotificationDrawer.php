<?php

namespace App\Livewire\Components;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class NotificationDrawer extends Component
{
    #[On('notifications-updated')]
    public function refreshNotifications(): void
    {
        unset($this->notifications, $this->unreadCount);
    }

    #[Computed]
    public function unreadCount(): int
    {
        return (int) auth()->user()->unreadNotifications()->count();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function notifications(): Collection
    {
        return auth()->user()
            ->notifications()
            ->latest()
            ->limit(15)
            ->get();
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->first();

        if ($notification && $notification->read_at === null) {
            $notification->markAsRead();
        }

        unset($this->notifications, $this->unreadCount);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->notifications, $this->unreadCount);
    }

    public function render()
    {
        return view('livewire.components.notification-drawer');
    }
}
