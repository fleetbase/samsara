<?php

namespace Fleetbase\Samsara\Telematics;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Models\Vehicle;
use Illuminate\Support\Facades\Log;

/**
 * Puts each Samsara device on a Fleet-Ops vehicle: the one with its VIN, else the one with its
 * plate, else, when the connection says so, a new vehicle made from Samsara's details.
 *
 * A device that is already attached is never moved: re-homing is a person's decision.
 */
class VehicleMatcher
{
    /** Fleet-Ops' telematics provider key for Samsara. */
    public const PROVIDER = 'samsara';

    /** What a connection does with a Samsara vehicle no Fleet-Ops vehicle matches. */
    public const UNMATCHED_CREATE = 'create';
    public const UNMATCHED_LEAVE  = 'leave';

    public const LINKED   = 'linked';
    public const CREATED  = 'created';
    public const ATTACHED = 'attached';
    public const LEFT     = 'left';
    public const SKIPPED  = 'skipped';

    /**
     * The connection's choice for a Samsara vehicle no Fleet-Ops vehicle matches.
     */
    public static function unmatchedPolicy(?Telematic $telematic): string
    {
        $value = data_get($telematic?->config, 'samsara.unmatched_vehicles');

        return $value === self::UNMATCHED_LEAVE ? self::UNMATCHED_LEAVE : self::UNMATCHED_CREATE;
    }

    public static function isSamsara(Device $device, ?Telematic $telematic = null): bool
    {
        return ($telematic?->provider ?? $device->provider) === self::PROVIDER;
    }

    /**
     * Match one device. Returns what happened: attached (already on a vehicle), linked (to an
     * existing vehicle), created, left (no match, connection says leave) or skipped.
     *
     * `$unmatched` overrides the connection's choice for this call: a person ticking rows and
     * pressing "Create vehicles" has decided for those rows.
     */
    public function match(Device $device, ?Telematic $telematic = null, ?string $unmatched = null): string
    {
        $telematic ??= $device->telematic_uuid ? Telematic::where('uuid', $device->telematic_uuid)->first() : null;

        if (!static::isSamsara($device, $telematic)) {
            return self::SKIPPED;
        }

        if ($device->attachable_uuid) {
            return self::ATTACHED;
        }

        $details = $this->details($device);
        $vehicle = $this->find($device->company_uuid, $details);
        $result  = self::LINKED;

        if (!$vehicle) {
            $policy = $unmatched ?? static::unmatchedPolicy($telematic);
            if ($policy === self::UNMATCHED_LEAVE || !$this->canCreateFrom($details)) {
                return self::LEFT;
            }
            $vehicle = $this->create($device, $details);
            $result  = self::CREATED;
        } elseif ($this->hasOtherSamsaraDevice($vehicle, $device)) {
            // Another Samsara gateway already drives this vehicle: leave the choice to a person.
            return self::LEFT;
        }

        $device->attachTo($vehicle);

        return $result;
    }

    /**
     * Match every unattached device of a connection.
     *
     * @return array<string,int> Counts by result
     */
    public function matchAll(Telematic $telematic): array
    {
        $counts = [self::LINKED => 0, self::CREATED => 0, self::LEFT => 0, self::ATTACHED => 0];

        Device::where('telematic_uuid', $telematic->uuid)
            ->whereNull('attachable_uuid')
            ->orderBy('created_at')
            ->chunk(100, function ($devices) use ($telematic, &$counts) {
                foreach ($devices as $device) {
                    try {
                        $result = $this->match($device, $telematic);
                    } catch (\Throwable $e) {
                        Log::warning('Samsara: could not match a device to a vehicle', ['device' => $device->public_id, 'error' => $e->getMessage()]);
                        $result = self::LEFT;
                    }
                    if (isset($counts[$result])) {
                        $counts[$result]++;
                    }
                }
            });

        return $counts;
    }

    /**
     * Match the given devices, as a person ticked them.
     *
     * @return array<string,int> Counts by result
     */
    public function matchDevices(iterable $devices, ?string $unmatched = null): array
    {
        $counts = [self::LINKED => 0, self::CREATED => 0, self::LEFT => 0, self::ATTACHED => 0];

        foreach ($devices as $device) {
            try {
                $result = $this->match($device, null, $unmatched);
            } catch (\Throwable $e) {
                Log::warning('Samsara: could not match a device to a vehicle', ['device' => $device->public_id, 'error' => $e->getMessage()]);
                $result = self::LEFT;
            }
            if (isset($counts[$result])) {
                $counts[$result]++;
            }
        }

        return $counts;
    }

    /**
     * How many of a connection's devices are on a vehicle, and how many are not.
     */
    public static function summary(Telematic $telematic): array
    {
        $total  = Device::where('telematic_uuid', $telematic->uuid)->count();
        $linked = Device::where('telematic_uuid', $telematic->uuid)->whereNotNull('attachable_uuid')->count();

        return [
            'devices'            => $total,
            'linked'             => $linked,
            'not_linked'         => $total - $linked,
            'unmatched_vehicles' => static::unmatchedPolicy($telematic),
        ];
    }

    /**
     * The details a Fleet-Ops vehicle is matched on or created from, from a Samsara vehicle.
     */
    public static function vehicleDetails(array $payload): array
    {
        $plate = $payload['licensePlate'] ?? $payload['license_plate'] ?? null;
        $vin   = $payload['vin'] ?? null;

        return array_filter([
            'samsara_id' => isset($payload['id']) ? (string) $payload['id'] : null,
            'name'       => $payload['name'] ?? null,
            'vin'        => filled($vin) ? strtoupper(trim($vin)) : null,
            'plate'      => filled($plate) ? strtoupper(trim($plate)) : null,
            'make'       => $payload['make'] ?? null,
            'model'      => $payload['model'] ?? null,
            'year'       => isset($payload['year']) ? (string) $payload['year'] : null,
            'serial'     => $payload['serial'] ?? $payload['serialNumber'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function details(Device $device): array
    {
        $meta = $device->meta ?? [];

        $details = $meta['vehicle'] ?? [];
        if (!$details && is_array($meta['raw'] ?? null)) {
            $details = static::vehicleDetails($meta['raw']);
        }

        return $details + array_filter(['name' => $device->name, 'samsara_id' => $device->device_id]);
    }

    public function find(?string $companyUuid, array $details): ?Vehicle
    {
        if (!$companyUuid) {
            return null;
        }

        if (filled($details['vin'] ?? null)) {
            $vehicle = Vehicle::where('company_uuid', $companyUuid)->whereRaw('UPPER(vin) = ?', [$details['vin']])->first();
            if ($vehicle) {
                return $vehicle;
            }
        }

        if (filled($details['plate'] ?? null)) {
            $plate = preg_replace('/\s+/', '', $details['plate']);

            return Vehicle::where('company_uuid', $companyUuid)->whereRaw("REPLACE(UPPER(plate_number), ' ', '') = ?", [$plate])->first();
        }

        return null;
    }

    protected function canCreateFrom(array $details): bool
    {
        return filled($details['vin'] ?? null) || filled($details['plate'] ?? null) || filled($details['name'] ?? null);
    }

    protected function hasOtherSamsaraDevice(Vehicle $vehicle, Device $device): bool
    {
        return Device::where('attachable_uuid', $vehicle->uuid)
            ->where('uuid', '!=', $device->uuid)
            ->where('provider', self::PROVIDER)
            ->exists();
    }

    protected function create(Device $device, array $details): Vehicle
    {
        return Vehicle::create(array_filter([
            'company_uuid'  => $device->company_uuid,
            'name'          => $details['name'] ?? null,
            'vin'           => $details['vin'] ?? null,
            'plate_number'  => $details['plate'] ?? null,
            'make'          => $details['make'] ?? null,
            'model'         => $details['model'] ?? null,
            'year'          => $details['year'] ?? null,
            'serial_number' => $details['serial'] ?? null,
            'status'        => 'active',
            'meta'          => ['samsara' => array_filter(['id' => $details['samsara_id'] ?? null, 'name' => $details['name'] ?? null])],
        ], fn ($value) => $value !== null && $value !== ''));
    }
}
