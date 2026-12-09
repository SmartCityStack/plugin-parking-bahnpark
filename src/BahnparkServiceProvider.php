<?php

namespace SmartCityStack\ParkingBahnpark;

use App\Services\Parking\ParkingSource;
use App\Services\SourceRegistry;
use Illuminate\Support\ServiceProvider;

class BahnparkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/parking-bahnpark.php', 'parking-bahnpark');
    }

    public function boot(SourceRegistry $sources): void
    {
        $sources->register(ParkingSource::class, 'bahnpark', BahnparkSource::class);
    }
}
