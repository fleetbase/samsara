<?php

namespace Fleetbase\Samsara\Tests\Unit;

use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use PHPUnit\Framework\TestCase;

class SamsaraProviderTest extends TestCase
{
    protected SamsaraProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = new SamsaraProvider();
    }

    public function testDescriptorReplacesTheBuiltInSamsara(): void
    {
        $descriptor = SamsaraProvider::descriptor();

        $this->assertSame('samsara', $descriptor['key']);
        $this->assertSame(SamsaraProvider::class, $descriptor['driver_class']);
        $this->assertSame(['api_token', 'webhook_secret', 'region'], array_column($descriptor['required_fields'], 'name'));
        $this->assertTrue($descriptor['required_fields'][2]['advanced']);
    }

    public function testRegionPicksTheApiHost(): void
    {
        $this->assertSame('https://api.samsara.com', SamsaraProvider::baseUrlFor([]));
        $this->assertSame('https://api.eu.samsara.com', SamsaraProvider::baseUrlFor(['region' => ' EU ']));
        $this->assertSame('https://api.samsara.com', SamsaraProvider::baseUrlFor(['region' => 'mars']));
    }

    public function testDeviceCarriesTheVehicleDetailsForMatching(): void
    {
        $device = $this->provider->normalizeDevice([
            'id'           => 281474977075412,
            'name'         => 'Truck 12',
            'vin'          => ' 1fuj ',
            'licensePlate' => 'ab 123',
            'make'         => 'Freightliner',
            'model'        => 'Cascadia',
            'year'         => 2021,
            'gps'          => ['latitude' => 1.3, 'longitude' => 103.8, 'time' => '2026-12-22T08:00:00Z'],
        ]);

        $this->assertSame(1.3, $device['location']['lat']);
        $this->assertSame([
            'samsara_id' => '281474977075412',
            'name'       => 'Truck 12',
            'vin'        => '1FUJ',
            'plate'      => 'AB 123',
            'make'       => 'Freightliner',
            'model'      => 'Cascadia',
            'year'       => '2021',
        ], $device['meta']['vehicle']);
    }

    public function testEventWebhookWithOneObject(): void
    {
        $result = $this->provider->processWebhook([
            'eventId'   => 'evt-1',
            'eventType' => 'VehicleLocationUpdated',
            'data'      => ['vehicle' => ['id' => '42', 'name' => 'Van'], 'location' => ['latitude' => 51.5, 'longitude' => -0.1], 'time' => '2026-12-22T08:00:00Z'],
        ]);

        $this->assertCount(1, $result['devices']);
        $this->assertCount(1, $result['events']);
        $this->assertSame('42', (string) $result['events'][0]['device_id']);
        $this->assertSame('VehicleLocationUpdated', $result['events'][0]['event_type']);
        $this->assertSame('evt-1', $result['events'][0]['external_id']);
        $this->assertSame(51.5, $result['events'][0]['location']['lat']);
    }

    public function testEventWebhookWithAList(): void
    {
        $result = $this->provider->processWebhook([
            'eventType' => 'VehicleLocationUpdated',
            'data'      => [
                ['vehicle' => ['id' => '1', 'name' => 'A'], 'location' => ['latitude' => 1, 'longitude' => 2], 'time' => '2026-12-22T08:00:00Z'],
                ['vehicle' => ['id' => '2', 'name' => 'B'], 'location' => ['latitude' => 3, 'longitude' => 4], 'time' => '2026-12-22T08:00:00Z'],
            ],
        ]);

        $this->assertCount(2, $result['devices']);
        $this->assertSame(['1', '2'], array_map(fn ($event) => (string) $event['device_id'], $result['events']));
    }

    public function testAlertWebhookBecomesAnAlertEvent(): void
    {
        $result = $this->provider->processWebhook([
            'eventId'   => 'alert-9',
            'eventType' => 'Alert',
            'event'     => [
                'alertConditionDescription' => 'Harsh braking',
                'startMs'                   => 1766390400000,
                'device'                    => ['id' => '7', 'name' => 'Truck 7'],
            ],
        ]);

        $event = $result['events'][0];
        $this->assertCount(1, $result['devices']);
        $this->assertSame('alert', $event['event_type']);
        $this->assertSame('warning', $event['severity']);
        $this->assertSame('Harsh braking', $event['message']);
        $this->assertSame('7', $event['device_id']);
        $this->assertSame('2025-12-22 08:00:00', $event['occurred_at']);
    }

    public function testSignature(): void
    {
        $secret    = base64_encode('s3cret');
        $body      = '{"eventType":"Alert"}';
        $timestamp = (string) time();
        $signature = 'v1=' . hash_hmac('sha256', 'v1:' . $timestamp . ':' . $body, 's3cret');
        $headers   = ['X-Samsara-Signature' => [$signature], 'x-samsara-timestamp' => [$timestamp]];

        $this->assertTrue($this->provider->verifyWebhookRequest($body, $headers, ['webhook_secret' => $secret]));
        $this->assertFalse($this->provider->verifyWebhookRequest($body . ' ', $headers, ['webhook_secret' => $secret]));
        $this->assertFalse($this->provider->verifyWebhookRequest($body, [], ['webhook_secret' => $secret]));
        $this->assertTrue($this->provider->verifyWebhookRequest($body, [], []), 'a connection without a secret takes unsigned webhooks');

        $stale = (string) (time() - 3600);
        $old   = ['X-Samsara-Signature' => 'v1=' . hash_hmac('sha256', 'v1:' . $stale . ':' . $body, 's3cret'), 'X-Samsara-Timestamp' => $stale];
        $this->assertFalse($this->provider->verifyWebhookRequest($body, $old, ['webhook_secret' => $secret]), 'an old signature is refused');
    }

    public function testUnmatchedPolicyDefaultsToCreate(): void
    {
        $this->assertSame('create', VehicleMatcher::unmatchedPolicy(null));
    }
}
