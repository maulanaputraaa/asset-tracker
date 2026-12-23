<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// ponytail: sinkron (ShouldBroadcastNow) supaya tak perlu queue worker; ganti ShouldBroadcast kalau request melambat.
class TenantNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $tenantId, public string $title, public string $message)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('tenant.' . $this->tenantId)];
    }

    public function broadcastAs(): string
    {
        return 'tenant.notification';
    }

    public function broadcastWith(): array
    {
        return ['title' => $this->title, 'message' => $this->message];
    }
}
