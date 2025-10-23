<?php

namespace Tests\Unit;

use App\Contracts\OceanDriftRepositoryInterface;
use App\Repositories\OceanDriftRepository;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class ProviderBindingTest extends TestCase
{
    public function test_ocean_drift_repository_binding_is_configured()
    {
        $resolved = app()->make(OceanDriftRepositoryInterface::class);

        $this->assertInstanceOf(OceanDriftRepository::class, $resolved);
    }
}
