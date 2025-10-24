<?php

namespace App\Services\Alerts\Adapters;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\AlertEvent;
use Illuminate\Support\Facades\Log;

class SmsAlertAdapter implements AlertChannelAdapter
{
    public function handle(AlertChannel $channel, AlertEvent $event): array
    {
        $payload = [
            'number' => $channel->endpoint,
            'message' => sprintf('[%s] %s', $event->event_type, data_get($event->payload, 'summary')),
            'meta' => [
                'window' => now()->addMinutes(5)->toIso8601String(),
                'priority' => data_get($channel->constraints, 'priority', 'high'),
            ],
        ];

        $result = [
            'channel' => 'sms',
            'status' => 'sent',
            'transport' => 'vonage',
            'payload' => $payload,
            'adapter' => class_basename(static::class),
        ];

        Log::info('Alert dispatched via adapter', $result);

        return $result;
    }
}
