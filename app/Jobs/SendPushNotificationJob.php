<?php

namespace App\Jobs;

use App\Models\PushNotification;
use App\Services\PusherBeamsService;
use App\Services\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $pushNotificationId)
    {
    }

    public function handle(PusherBeamsService $beamsService, WebPushService $webPushService): void
    {
        $notification = PushNotification::query()->find($this->pushNotificationId);
        if (!$notification) {
            return;
        }

        if ($beamsService->isConfigured()) {
            $this->sendViaBeams($notification, $beamsService);
            return;
        }

        if (!$webPushService->hasValidConfiguration()) {
            $notification->update(['status' => 'failed']);
            return;
        }

        $notification->update(['status' => 'sending']);
        $result = $webPushService->sendToAll($notification);
        $notification->update([
            'status' => $result['sent'] > 0 ? 'sent' : 'failed',
            'sent_count' => $result['sent'],
            'failed_count' => $result['failed'],
            'sent_at' => now(),
        ]);
    }

    private function sendViaBeams(PushNotification $notification, PusherBeamsService $beamsService): void
    {
        $notification->update(['status' => 'sending']);
        $result = $beamsService->send($notification);
        $notification->update([
            'status' => $result['sent'] > 0 ? 'sent' : 'failed',
            'sent_count' => $result['sent'],
            'failed_count' => $result['failed'],
            'sent_at' => now(),
        ]);
    }
}
