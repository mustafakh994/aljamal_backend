<?php

namespace App\Services;

use App\Models\PushNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PusherBeamsService
{
    public function isConfigured(): bool
    {
        $instanceId = config('push.pusher_beams.instance_id');
        $secretKey = config('push.pusher_beams.secret_key');

        return filled($instanceId) && filled($secretKey);
    }

    /**
     * Send push notification via Pusher Beams API.
     *
     * @return array{sent: int, failed: int}
     */
    public function send(PushNotification $notification, ?string $interest = null): array
    {
        $interest = $interest ?? $notification->interest ?? config('push.pusher_beams.default_interest', 'hello');
        $instanceId = config('push.pusher_beams.instance_id');
        $secretKey = config('push.pusher_beams.secret_key');

        $url = "https://{$instanceId}.pushnotifications.pusher.com/publish_api/v1/instances/{$instanceId}/publishes";

        $body = [
            'interests' => [$interest],
            'web' => [
                'notification' => [
                    'title' => $notification->title,
                    'body' => $notification->body,
                ],
            ],
        ];

        if (filled($notification->url)) {
            $body['web']['notification']['deep_link'] = $notification->url;
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $secretKey,
        ])->post($url, $body);

        if ($response->successful()) {
            return ['sent' => 1, 'failed' => 0];
        }

        Log::warning('Pusher Beams publish failed', [
            'status' => $response->status(),
            'body' => $response->body(),
            'notification_id' => $notification->id,
        ]);

        return ['sent' => 0, 'failed' => 1];
    }
}
