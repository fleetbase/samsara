<?php

namespace Fleetbase\Samsara\Legacy;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Before 0.2 the extension kept its own Samsara credentials and vehicle links. They now live in
 * Fleet-Ops' telematics: each credential becomes a Samsara connection, each linked Samsara
 * vehicle becomes a device of that connection attached to its Fleet-Ops vehicle.
 *
 * Safe to run again: a credential already moved is found by its uuid in the connection's meta,
 * a device by its connection and Samsara id. The old tables are left as they are.
 */
class MoveToTelematics
{
    public const META_KEY = 'samsara_credential_uuid';

    /**
     * @return array{connections:int,devices:int,skipped:int}
     */
    public function run(?string $companyUuid = null): array
    {
        $counts = ['connections' => 0, 'devices' => 0, 'skipped' => 0];

        if (!Schema::hasTable('samsara_credentials') || !Schema::hasTable('telematics') || !Schema::hasTable('devices')) {
            return $counts;
        }

        $credentials = DB::table('samsara_credentials')
            ->whereNull('deleted_at')
            ->when($companyUuid, fn ($query) => $query->where('company_uuid', $companyUuid))
            ->orderBy('created_at')
            ->get();

        foreach ($credentials as $credential) {
            $token = static::decrypt($credential->api_token);
            if (!$token || !$credential->company_uuid) {
                $counts['skipped']++;
                continue;
            }

            [$telematic, $created] = $this->connection($credential, $token);
            if ($created) {
                $counts['connections']++;
            }
            $counts['devices'] += $this->devices($credential, $telematic);
        }

        return $counts;
    }

    /**
     * @return array{0:Telematic,1:bool}
     */
    protected function connection(object $credential, string $token): array
    {
        $existing = Telematic::where('company_uuid', $credential->company_uuid)
            ->where('provider', VehicleMatcher::PROVIDER)
            ->get()
            ->first(fn (Telematic $telematic) => data_get($telematic->meta, self::META_KEY) === $credential->uuid);

        if ($existing) {
            return [$existing, false];
        }

        $telematic = new Telematic();
        $telematic->forceFill([
            'company_uuid' => $credential->company_uuid,
            'name'         => $credential->name ?: 'Samsara',
            'provider'     => VehicleMatcher::PROVIDER,
            'credentials'  => Crypt::encryptString(json_encode(array_filter([
                'api_token'      => $token,
                'webhook_secret' => static::decrypt($credential->webhook_secret),
                'region'         => str_contains((string) $credential->api_base_url, '.eu.') ? 'eu' : 'us',
            ]))),
            'status' => $credential->is_active ? 'active' : 'initialized',
            'config' => ['samsara' => ['unmatched_vehicles' => VehicleMatcher::UNMATCHED_CREATE]],
            'meta'   => [
                self::META_KEY       => $credential->uuid,
                'samsara_moved_at'   => now()->toDateTimeString(),
                'samsara_was_active' => (bool) $credential->is_active,
            ],
        ]);
        $telematic->save();

        return [$telematic, true];
    }

    protected function devices(object $credential, Telematic $telematic): int
    {
        if (!Schema::hasTable('samsara_vehicles')) {
            return 0;
        }

        $moved = 0;
        DB::table('samsara_vehicles')
            ->where('company_uuid', $credential->company_uuid)
            ->where(fn ($query) => $query->where('credential_uuid', $credential->uuid)->orWhereNull('credential_uuid'))
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunk(100, function ($rows) use ($telematic, &$moved) {
                foreach ($rows as $row) {
                    $device = Device::firstOrNew(['telematic_uuid' => $telematic->uuid, 'device_id' => (string) $row->samsara_vehicle_id]);
                    if ($device->exists) {
                        continue;
                    }

                    $data = json_decode($row->data ?? 'null', true);
                    $device->forceFill([
                        'company_uuid'  => $telematic->company_uuid,
                        'provider'      => VehicleMatcher::PROVIDER,
                        'name'          => $row->name ?: 'Samsara ' . $row->samsara_vehicle_id,
                        'internal_id'   => (string) $row->samsara_vehicle_id,
                        'serial_number' => $row->serial,
                        'status'        => 'offline',
                        'meta'          => [
                            'external_id' => (string) $row->samsara_vehicle_id,
                            'vehicle'     => is_array($data) ? VehicleMatcher::vehicleDetails($data) : array_filter([
                                'samsara_id' => (string) $row->samsara_vehicle_id,
                                'name'       => $row->name,
                                'vin'        => $row->vin,
                                'plate'      => $row->license_plate,
                                'make'       => $row->make,
                                'model'      => $row->model,
                                'year'       => $row->year,
                            ]),
                        ],
                    ]);

                    // The vehicle it was linked to comes with it; Device::created would otherwise match it anew.
                    $vehicle = $row->vehicle_uuid ? Vehicle::where('uuid', $row->vehicle_uuid)->where('company_uuid', $telematic->company_uuid)->first() : null;
                    if ($vehicle) {
                        $device->attachable_type = get_class($vehicle);
                        $device->attachable_uuid = $vehicle->uuid;
                    }

                    $device->save();
                    $moved++;
                }
            });

        return $moved;
    }

    public static function decrypt(?string $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
