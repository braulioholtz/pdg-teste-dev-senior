<?php

namespace App\Services;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\AlertEvent;
use App\Models\MarineLab;
use App\Services\Alerts\AlertChannelRegistry;
use Illuminate\Support\Collection;

class AlertDispatchService
{
    public function __construct(private AlertChannelRegistry $registry) {}

    public function dispatch(MarineLab $lab, AlertEvent $event): Collection
    {
        return $lab->alertChannels->map(fn(AlertChannel $channel) => $this->dispatchViaAdapter($channel, $event));
    }

    private function dispatchViaAdapter(AlertChannel $channel, AlertEvent $event): array
    {
        $adapter = $this->resolveAdapter($channel->channel);
        $result = $adapter->handle($channel, $event);
        if (!isset($result['adapter'])) {
            $result['adapter'] = class_basename($adapter::class);
        }
        return $result;
    }

    private function resolveAdapter(string $channel): AlertChannelAdapter
    {
        return $this->registry->resolve($channel);
    }
}
