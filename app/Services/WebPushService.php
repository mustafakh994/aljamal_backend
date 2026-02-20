<?php

namespace App\Services;

use App\Models\PushNotification;
use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    /**
     * @return array{sent:int, failed:int}
     */
    public function sendToAll(PushNotification $notification): array
    {
        $subscriptions = PushSubscription::query()
            ->where('is_active', true)
            ->get();

        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'failed' => 0];
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => (string) config('push.vapid.subject'),
                'publicKey' => (string) config('push.vapid.public_key'),
                'privateKey' => (string) config('push.vapid.private_key'),
            ],
        ]);

        $payload = json_encode([
            'title' => $notification->title,
            'body' => $notification->body,
            'url' => $notification->url ?: '/',
        ], JSON_UNESCAPED_UNICODE);

        /** @var Collection<string, PushSubscription> $subscriptionsByEndpoint */
        $subscriptionsByEndpoint = $subscriptions->keyBy('endpoint');

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]),
                $payload
            );
        }

        $sent = 0;
        $failed = 0;

        foreach ($webPush->flush() as $report) {
            $endpoint = (string) $report->getRequest()->getUri();
            $subscription = $subscriptionsByEndpoint->get($endpoint);

            if ($report->isSuccess()) {
                $sent++;
                if ($subscription) {
                    $subscription->update([
                        'last_seen_at' => now(),
                        'is_active' => true,
                    ]);
                }
                continue;
            }

            $failed++;

            if ($subscription && $this->isGoneSubscription($report->getReason())) {
                $subscription->update(['is_active' => false]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    public function hasValidConfiguration(): bool
    {
        return filled(config('push.vapid.subject'))
            && filled(config('push.vapid.public_key'))
            && filled(config('push.vapid.private_key'));
    }

    private function isGoneSubscription(Throwable|string|null $reason): bool
    {
        $message = is_string($reason) ? $reason : ($reason?->getMessage() ?? '');

        return str_contains($message, '410')
            || str_contains($message, '404')
            || str_contains(strtolower($message), 'unsubscribe');
    }
}
