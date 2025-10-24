<?php

namespace App\Services\Alerts;

use App\Contracts\AlertChannelAdapter;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class AlertChannelRegistry
{
    /** @var array<string, class-string<AlertChannelAdapter>> */
    private array $map = [];

    public function __construct(private Container $container)
    {
    }

    /**
     * Register an adapter class for a given channel name (lowercase).
     */
    public function register(string $channel, string $adapterClass): self
    {
        if (! is_subclass_of($adapterClass, AlertChannelAdapter::class)) {
            throw new InvalidArgumentException(sprintf('%s must implement %s', $adapterClass, AlertChannelAdapter::class));
        }
        $this->map[strtolower($channel)] = $adapterClass;
        return $this;
    }

    /**
     * Resolve an adapter for the channel. If not found, and a "fallback" adapter is registered, returns it.
     */
    public function resolve(string $channel): AlertChannelAdapter
    {
        $key = strtolower($channel);
        $class = $this->map[$key] ?? ($this->map['fallback'] ?? null);
        if (! $class) {
            throw new InvalidArgumentException(sprintf('No adapter registered for channel "%s" and no fallback adapter found.', $channel));
        }
        return $this->container->make($class);
    }

    /**
     * Expose current map (useful for debugging/tests).
     *
     * @return array<string, class-string<AlertChannelAdapter>>
     */
    public function mappings(): array
    {
        return $this->map;
    }
}
