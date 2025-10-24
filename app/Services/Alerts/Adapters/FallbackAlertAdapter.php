<?php

namespace App\Services\Alerts\Adapters;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\AlertEvent;
use Illuminate\Support\Facades\Log;

class FallbackAlertAdapter implements AlertChannelAdapter
{
    public function handle(AlertChannel $channel, AlertEvent $event): array
    {
        $result = [
            'channel' => $channel->channel,
            'status' => 'discarded',
            'transport' => 'none',
            'payload' => [
                'endpoint' => $channel->endpoint,
                'event' => $event->event_type,
            ],
            'adapter' => class_basename(static::class),
        ];

        Log::warning('No adapter registered for channel. Using fallback.', $result);

        return $result;
    }
}
