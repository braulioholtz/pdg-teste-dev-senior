<?php

namespace App\Services\Alerts\Adapters;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\AlertEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmailAlertAdapter implements AlertChannelAdapter
{
    public function handle(AlertChannel $channel, AlertEvent $event): array
    {
        $payload = [
            'to' => $channel->endpoint,
            'subject' => sprintf('Marine Alert • %s', Str::upper($event->event_type)),
            'body' => json_encode($event->payload),
            'headers' => [
                'x-lab' => $channel->marine_lab_id,
                'x-priority' => 'critical',
            ],
        ];

        $result = [
            'channel' => 'email',
            'status' => 'queued',
            'transport' => 'smtp',
            'payload' => $payload,
            'adapter' => class_basename(static::class),
        ];

        Log::info('Alert dispatched via adapter', $result);

        return $result;
    }
}
