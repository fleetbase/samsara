<?php

namespace Fleetbase\Samsara\Providers;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\Providers\CoreServiceProvider;
use Fleetbase\Samsara\Observers\DeviceObserver;

if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('Extension cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('Samsara cannot be loaded without `fleetbase/fleetops-api` installed!');
}

/**
 * Samsara on top of Fleet-Ops' native Samsara telematics: vehicle matching for its devices,
 * the move of 0.1 data, the 0.1 webhook URL, the scheduled sync and the Samsara window's API.
 */
class SamsaraServiceProvider extends CoreServiceProvider
{
    /**
     * @var array
     */
    public $observers = [
        Device::class => DeviceObserver::class,
    ];

    /**
     * @var array
     */
    public $commands = [
        \Fleetbase\Samsara\Console\Commands\SamsaraSyncCommand::class,
    ];

    public function register()
    {
        $this->app->register(CoreServiceProvider::class);
        $this->app->register(FleetOpsServiceProvider::class);
    }

    public function boot()
    {
        $this->registerCommands();
        $this->scheduleCommands(function ($schedule) {
            $schedule->command('samsara:sync')->twiceDaily(1, 13)->withoutOverlapping();
        });
        $this->registerObservers();
        $this->loadRoutesFrom(__DIR__ . '/../routes.php');
        $this->loadMigrationsFrom(__DIR__ . '/../../migrations');
        $this->mergeConfigFrom(__DIR__ . '/../../config/samsara.php', 'samsara');
    }
}
