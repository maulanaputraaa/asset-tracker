<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use App\Services\FirebasePush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPushNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, int>  $userIds
     * @param  array<string, mixed>  $data
     */
    public function __construct(public array $userIds, public string $title, public string $message, public array $data = [])
    {
    }

    public function handle(FirebasePush $push): void
    {
        $tokens = DeviceToken::whereIn('user_id', $this->userIds)->pluck('token')->all();
        $push->send($tokens, $this->title, $this->message, $this->data);
    }
}
