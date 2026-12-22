<?php

namespace Fleetbase\Samsara\Support;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Models\DeviceEvent;
use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The rows the console's Samsara window shows: Samsara vehicles (Fleet-Ops devices of Samsara
 * connections) with the Fleet-Ops vehicle each is on, and the alerts Samsara sent.
 */
class WindowRows
{
    /** The company's Samsara connections. */
    public static function connections(?string $companyUuid): Builder
    {
        return Telematic::where('company_uuid', $companyUuid)->where('provider', VehicleMatcher::PROVIDER);
    }

    /** Devices of the company's Samsara connections. */
    public static function devices(?string $companyUuid): Builder
    {
        $connections = static::connections($companyUuid)->select('uuid');

        return Device::where('company_uuid', $companyUuid)->whereIn('telematic_uuid', $connections);
    }

    /** Alerts Samsara sent for the company. */
    public static function alerts(?string $companyUuid): Builder
    {
        return DeviceEvent::where('company_uuid', $companyUuid)
            ->where('provider', VehicleMatcher::PROVIDER)
            ->where('event_type', 'alert');
    }

    public static function vehicle(Device $device, VehicleMatcher $matcher): array
    {
        $details  = $matcher->details($device);
        $vehicle  = $device->attachable instanceof Vehicle ? $device->attachable : null;
        $position = static::point($device->last_position);

        return [
            'id'            => $device->public_id,
            'uuid'          => $device->uuid,
            'name'          => $details['name'] ?? $device->name,
            'samsara_id'    => $details['samsara_id'] ?? $device->device_id,
            'vin'           => $details['vin'] ?? null,
            'plate'         => $details['plate'] ?? null,
            'make'          => $details['make'] ?? null,
            'model'         => $details['model'] ?? null,
            'year'          => $details['year'] ?? null,
            'serial'        => $details['serial'] ?? $device->serial_number,
            'make_model'    => trim(implode(' ', array_filter([$details['year'] ?? null, $details['make'] ?? null, $details['model'] ?? null]))) ?: null,
            'connection'    => static::connection($device->telematic),
            'vehicle'       => $vehicle ? static::fleetVehicle($vehicle) : null,
            'attached_to'   => $vehicle ? null : $device->attached_to_name,
            'linked'        => (bool) $device->attachable_uuid,
            'online'        => (bool) $device->is_online,
            'last_seen_at'  => $device->last_online_at?->toIso8601String(),
            'position'      => $position,
            'open_alerts'   => (int) ($device->open_alerts_count ?? 0),
        ];
    }

    public static function alert(DeviceEvent $event): array
    {
        $device  = $event->device;
        $vehicle = $device?->attachable instanceof Vehicle ? $device->attachable : null;
        $payload = is_array($event->payload) ? $event->payload : [];

        return [
            'id'           => $event->public_id ?? $event->uuid,
            'uuid'         => $event->uuid,
            'title'        => $payload['title'] ?? $event->message ?? 'Samsara alert',
            'summary'      => $payload['summary'] ?? null,
            'details'      => is_string($payload['details'] ?? null) ? $payload['details'] : null,
            'url'          => static::safeUrl($payload['url'] ?? null),
            'state'        => $event->state === 'resolved' ? 'resolved' : 'open',
            'severity'     => $event->severity,
            'occurred_at'  => $event->occurred_at?->toIso8601String() ?? $event->created_at?->toIso8601String(),
            'device'       => $device ? ['id' => $device->public_id, 'uuid' => $device->uuid, 'name' => $device->name] : null,
            'vehicle'      => $vehicle ? static::fleetVehicle($vehicle) : null,
            'connection'   => static::connection($device?->telematic),
            'position'     => static::point($event->location),
        ];
    }

    public static function meta(LengthAwarePaginator $page): array
    {
        return [
            'total'        => $page->total(),
            'per_page'     => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'from'         => $page->firstItem(),
            'to'           => $page->lastItem(),
        ];
    }

    protected static function fleetVehicle(Vehicle $vehicle): array
    {
        return [
            'id'    => $vehicle->public_id,
            'uuid'  => $vehicle->uuid,
            'name'  => $vehicle->display_name ?? $vehicle->name ?? $vehicle->plate_number,
            'plate' => $vehicle->plate_number,
            'vin'   => $vehicle->vin,
        ];
    }

    protected static function connection(?Telematic $telematic): ?array
    {
        return $telematic ? ['id' => $telematic->public_id, 'uuid' => $telematic->uuid, 'name' => $telematic->name] : null;
    }

    /** A point as `{lat, lng}`, or null for none (Fleet-Ops stores none as 0,0). */
    public static function point($point): ?array
    {
        if (!$point || !method_exists($point, 'getLat')) {
            return null;
        }
        $lat = (float) $point->getLat();
        $lng = (float) $point->getLng();

        return ($lat === 0.0 && $lng === 0.0) ? null : ['lat' => $lat, 'lng' => $lng];
    }

    /** Only links to Samsara's own site leave the console. */
    public static function safeUrl($url): ?string
    {
        if (!is_string($url) || !preg_match('#^https://([a-z0-9-]+\.)*samsara\.com(/|$)#i', $url)) {
            return null;
        }

        return $url;
    }
}
