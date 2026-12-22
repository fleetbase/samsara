<?php

namespace Fleetbase\Samsara\Telematics;

use Fleetbase\FleetOps\Support\Telematics\Providers\SamsaraProvider as FleetOpsSamsaraProvider;
use Illuminate\Support\Carbon;

/**
 * Samsara in Fleet-Ops' telematics: the built-in provider, with what the extension adds.
 *
 * - the API region (US or EU);
 * - each vehicle's latest GPS position fetched with the inventory, so a sync moves vehicles;
 * - the vehicle's own details (VIN, plate, make, model, year) kept on the device, for matching;
 * - Samsara alerts, and webhooks in both of Samsara's shapes, as device events;
 * - Samsara's webhook signature (X-Samsara-Signature, X-Samsara-Timestamp).
 */
class SamsaraProvider extends FleetOpsSamsaraProvider
{
    public const KEY = 'samsara';

    /** What a connection does with a Samsara vehicle no Fleet-Ops vehicle matches. */
    public const UNMATCHED_CREATE = 'create';
    public const UNMATCHED_LEAVE  = 'leave';

    public const REGIONS = [
        'us' => 'https://api.samsara.com',
        'eu' => 'https://api.eu.samsara.com',
    ];

    /** Samsara refuses a signed webhook older than this, and so does Fleet-Ops. */
    public const SIGNATURE_TOLERANCE_SECONDS = 300;

    /**
     * The registry entry: Fleet-Ops' own, with this driver and the region field.
     */
    public static function descriptor(): array
    {
        return [
            'key'             => self::KEY,
            'label'           => 'Samsara',
            'type'            => 'native',
            'driver_class'    => static::class,
            'icon'            => '/engines-dist/images/telematics/providers/samsara.webp',
            'description'     => 'Samsara vehicle gateways: vehicles, live positions and alerts. Vehicles are matched to Fleet-Ops vehicles by VIN or plate.',
            'docs_url'        => 'https://developers.samsara.com/',
            'required_fields' => [
                [
                    'name'        => 'api_token',
                    'label'       => 'API token',
                    'type'        => 'password',
                    'placeholder' => 'samsara_api_…',
                    'help_text'   => 'Samsara › Settings › API tokens. Read access to vehicles and vehicle stats is enough.',
                    'required'    => true,
                    'validation'  => 'required|string|min:20',
                ],
                [
                    'name'        => 'webhook_secret',
                    'label'       => 'Webhook signing secret',
                    'type'        => 'password',
                    'placeholder' => 'From the webhook in Samsara',
                    'help_text'   => 'Optional. With it, Fleet-Ops refuses webhooks that Samsara did not sign.',
                    'required'    => false,
                ],
                [
                    'name'          => 'region',
                    'label'         => 'Region (us or eu)',
                    'type'          => 'text',
                    'placeholder'   => 'us',
                    'default_value' => 'us',
                    'help_text'     => 'eu for organizations on cloud.eu.samsara.com.',
                    'required'      => false,
                    'advanced'      => true,
                ],
            ],
            'supports_webhooks'  => true,
            'supports_discovery' => true,
            'metadata'           => [
                'rate_limit' => 60,
                'pagination' => 'cursor',
                'extension'  => 'fleetbase/samsara-api',
            ],
        ];
    }

    public static function baseUrlFor(array $credentials): string
    {
        $region = strtolower(trim((string) ($credentials['region'] ?? 'us')));

        return self::REGIONS[$region] ?? self::REGIONS['us'];
    }

    protected function prepareAuthentication(): void
    {
        $this->baseUrl = static::baseUrlFor($this->credentials);
        parent::prepareAuthentication();
    }

    public function testConnection(array $credentials): array
    {
        $this->baseUrl = static::baseUrlFor($credentials);

        try {
            $this->credentials = $credentials;
            parent::prepareAuthentication();
            $response = $this->request('GET', '/fleet/vehicles', ['limit' => 1]);

            return [
                'success'  => true,
                'message'  => 'Connection successful',
                'metadata' => [
                    'has_vehicles' => !empty($response['data'] ?? []),
                    'region'       => array_search($this->baseUrl, self::REGIONS, true) ?: 'us',
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'message'  => $e->getMessage(),
                'metadata' => [],
            ];
        }
    }

    /**
     * The inventory, with each vehicle's latest GPS reading merged in.
     */
    public function fetchDevices(array $options = []): array
    {
        $page = parent::fetchDevices($options);
        $ids  = array_values(array_filter(array_map(fn ($vehicle) => $vehicle['id'] ?? null, $page['devices'] ?? [])));

        if ($ids) {
            try {
                $stats = $this->request('GET', '/fleet/vehicles/stats', ['types' => 'gps', 'vehicleIds' => implode(',', $ids)]);
                $gps   = [];
                foreach ($stats['data'] ?? [] as $stat) {
                    if (isset($stat['id'], $stat['gps'])) {
                        $gps[$stat['id']] = $stat['gps'];
                    }
                }
                $page['devices'] = array_map(fn ($vehicle) => isset($gps[$vehicle['id'] ?? null]) ? array_merge($vehicle, ['gps' => $gps[$vehicle['id']]]) : $vehicle, $page['devices']);
            } catch (\Throwable) {
                // Positions are a bonus to the inventory; a refused stats call keeps the vehicles.
            }
        }

        return $page;
    }

    public function normalizeDevice(array $payload): array
    {
        $device = parent::normalizeDevice($payload);

        $device['meta']['vehicle'] = static::vehicleDetails($payload);

        return $device;
    }

    /**
     * The details a Fleet-Ops vehicle is matched on or created from.
     */
    public static function vehicleDetails(array $payload): array
    {
        $plate = $payload['licensePlate'] ?? null;

        return array_filter([
            'samsara_id' => isset($payload['id']) ? (string) $payload['id'] : null,
            'name'       => $payload['name'] ?? null,
            'vin'        => filled($payload['vin'] ?? null) ? strtoupper(trim($payload['vin'])) : null,
            'plate'      => filled($plate) ? strtoupper(trim($plate)) : null,
            'make'       => $payload['make'] ?? null,
            'model'      => $payload['model'] ?? null,
            'year'       => isset($payload['year']) ? (string) $payload['year'] : null,
            'serial'     => $payload['serial'] ?? data_get($payload, 'externalIds.samsara.serial'),
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Samsara webhooks come in two shapes: the event format (`eventType` with `data`, an object
     * or a list) and the older alert format (`eventType: Alert` with `event.device`).
     */
    public function processWebhook(array $payload, array $headers = []): array
    {
        $devices = [];
        $events  = [];
        $type    = (string) ($payload['eventType'] ?? '');

        if ($type === 'Alert' && is_array($payload['event'] ?? null)) {
            $alert  = $payload['event'];
            $device = $alert['device'] ?? $alert['vehicle'] ?? [];
            if (isset($device['id'])) {
                $devices[] = $this->normalizeDevice($device);
            }
            $events[] = $this->alertEvent($payload, $alert, $device['id'] ?? null);

            return ['devices' => $devices, 'events' => $events, 'sensors' => []];
        }

        $data  = $payload['data'] ?? null;
        $items = is_array($data) ? (array_is_list($data) ? $data : [$data]) : [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $vehicle = $item['vehicle'] ?? (isset($item['id'], $item['name']) && !isset($item['vehicleId']) ? $item : null);
            if (is_array($vehicle) && isset($vehicle['id'])) {
                $devices[]         = $this->normalizeDevice($vehicle);
                $item['vehicleId'] = $vehicle['id'];
            }

            if (str_starts_with($type, 'Alert') || isset($item['conditions']) || isset($item['alertConditionDescription'])) {
                $events[] = $this->alertEvent($payload, $item, $item['vehicleId'] ?? null);
                continue;
            }

            $event = $this->normalizeEvent($item);
            if ($type !== '') {
                $event['event_type'] = $type;
            }
            if (isset($payload['eventId']) && count($items) === 1) {
                $event['external_id'] = $payload['eventId'];
            }
            $events[] = $event;
        }

        return ['devices' => $devices, 'events' => $events, 'sensors' => []];
    }

    protected function alertEvent(array $payload, array $alert, $deviceId): array
    {
        $startMs = $alert['startMs'] ?? $payload['eventMs'] ?? null;

        $title = $alert['alertConditionDescription'] ?? $alert['summary'] ?? 'Samsara alert';

        return [
            'external_id' => $payload['eventId'] ?? $alert['id'] ?? null,
            'device_id'   => $deviceId ? (string) $deviceId : null,
            'event_type'  => 'alert',
            'severity'    => ($alert['resolved'] ?? false) ? 'info' : 'warning',
            'message'     => $title,
            'state'       => ($alert['resolved'] ?? false) ? 'resolved' : 'open',
            'occurred_at' => ($startMs ? Carbon::createFromTimestampMs((int) $startMs) : Carbon::now())->toDateTimeString(),
            'location'    => ['lat' => null, 'lng' => null],
            'meta'        => array_filter([
                'title'    => $title,
                'summary'  => $alert['summary'] ?? null,
                'details'  => $alert['details'] ?? null,
                'resolved' => $alert['resolved'] ?? null,
                'url'      => $alert['incidentUrl'] ?? null,
                'raw'      => $payload,
            ], fn ($value) => $value !== null),
        ];
    }

    /**
     * Samsara signs `v1:<timestamp>:<body>` with the base64-decoded secret and sends
     * `X-Samsara-Signature: v1=<hex>` with `X-Samsara-Timestamp`. A connection without
     * a secret takes every webhook, as before.
     */
    public function verifyWebhookRequest(string $body, array $headers, array $credentials): bool
    {
        $secret = $credentials['webhook_secret'] ?? null;
        if (!filled($secret)) {
            return true;
        }

        $signature = static::header($headers, 'x-samsara-signature');
        $timestamp = static::header($headers, 'x-samsara-timestamp');
        if (!$signature || !$timestamp || !str_starts_with($signature, 'v1=') || !ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::SIGNATURE_TOLERANCE_SECONDS) {
            return false;
        }

        $decoded = base64_decode($secret, true);
        $keys    = array_filter([$decoded !== false ? $decoded : null, $secret]);
        foreach ($keys as $key) {
            if (hash_equals('v1=' . hash_hmac('sha256', 'v1:' . $timestamp . ':' . $body, $key), $signature)) {
                return true;
            }
        }

        return false;
    }

    public static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strtolower($key) === $name) {
                $value = is_array($value) ? ($value[0] ?? null) : $value;

                return $value === null ? null : (string) $value;
            }
        }

        return null;
    }
}
