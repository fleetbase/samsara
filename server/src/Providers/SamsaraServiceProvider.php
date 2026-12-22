<?php

namespace Fleetbase\Samsara\Providers;

use Fleetbase\FleetOps\Contracts\TelematicProviderDescriptor;
use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\FleetOps\Support\Telematics\TelematicProviderRegistry;
use Fleetbase\Providers\CoreServiceProvider;
use Fleetbase\Samsara\Observers\DeviceObserver;
use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\WebhookGuard;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;

if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('Extension cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('Samsara cannot be loaded without `fleetbase/fleetops-api` installed!');
}

/**
 * Samsara in Fleet-Ops telematics: the Samsara provider, vehicle matching for its devices, a
 * signature check on its webhooks, and the scheduled sync.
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
        $this->registerTelematicProvider();
    }

    public function boot()
    {
        $this->registerCommands();
        $this->scheduleCommands(function ($schedule) {
            $schedule->command('samsara:sync')->twiceDaily(1, 13)->withoutOverlapping();
        });
        $this->registerObservers();
        $this->guardWebhooks();
        $this->loadRoutesFrom(__DIR__ . '/../routes.php');
        $this->loadMigrationsFrom(__DIR__ . '/../../migrations');
        $this->mergeConfigFrom(__DIR__ . '/../../config/samsara.php', 'samsara');
    }

    /**
     * Replaces Fleet-Ops' built-in Samsara provider under the same key, so existing
     * connections keep working and gain what the extension adds.
     */
    protected function registerTelematicProvider(): void
    {
        $this->app->afterResolving(TelematicProviderRegistry::class, function (TelematicProviderRegistry $registry) {
            $registry->register(new TelematicProviderDescriptor(SamsaraProvider::descriptor()));
        });
    }

    protected function guardWebhooks(): void
    {
        Event::listen(RouteMatched::class, function (RouteMatched $event) {
            if (!WebhookGuard::isSamsaraWebhook($event->request)) {
                return;
            }

            if ($this->app->make(WebhookGuard::class)->check($event->request) === WebhookGuard::REFUSE) {
                abort(response()->json(['error' => 'Invalid signature'], 403));
            }
        });
    }
}
