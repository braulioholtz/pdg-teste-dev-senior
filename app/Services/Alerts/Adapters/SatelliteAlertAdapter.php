<?php

namespace App\Services\Alerts\Adapters;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\AlertEvent;
use Illuminate\Support\Facades\Log;

class SatelliteAlertAdapter implements AlertChannelAdapter
{
    public function handle(AlertChannel $channel, AlertEvent $event): array
    {
        $payload = [
            'uplink' => $channel->endpoint,
            'frames' => [
                base64_encode(json_encode($event->payload)),
                base64_encode($event->triggered_at->toIso8601String()),
            ],
            'checksum' => substr(md5($channel->endpoint . $event->event_type), 0, 8),
        ];

        $result = [
            'channel' => 'satellite',
            'status' => 'transmitted',
            'transport' => 'inmarsat',
            'payload' => $payload,
            'adapter' => class_basename(static::class),
        ];

        Log::info('Alert dispatched via adapter', $result);

        return $result;
    }
}
