<?php

namespace Fleetbase\Samsara\Observers;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Illuminate\Support\Facades\Log;

/**
 * A Samsara device seen for the first time (by a sync or a webhook) goes onto its Fleet-Ops
 * vehicle at once, so its first position already moves the vehicle on the map.
 */
class DeviceObserver
{
    public function created(Device $device): void
    {
        if ($device->provider !== SamsaraProvider::KEY || $device->attachable_uuid) {
            return;
        }

        try {
            app(VehicleMatcher::class)->match($device);
        } catch (\Throwable $e) {
            // Matching must never cost the telemetry that created the device.
            Log::warning('Samsara: could not match a new device to a vehicle', ['device' => $device->public_id, 'error' => $e->getMessage()]);
        }
    }
}
