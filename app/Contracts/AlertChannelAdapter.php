<?php

namespace App\Contracts;

use App\Models\AlertChannel;
use App\Models\AlertEvent;

interface AlertChannelAdapter
{
    /**
     * Handle a dispatch for the given channel and event.
     * Must return a standardized array payload that can be serialized directly.
     * Required keys: channel, status, transport, payload, adapter
     */
    public function handle(AlertChannel $channel, AlertEvent $event): array;
}
