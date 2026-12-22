<?php

namespace Fleetbase\Samsara\Tests\Unit;

use Fleetbase\Samsara\Telematics\VehicleMatcher;
use PHPUnit\Framework\TestCase;

class VehicleMatcherTest extends TestCase
{
    public function testVehicleDetailsFromASamsaraVehicle(): void
    {
        $this->assertSame([
            'samsara_id' => '281474977075412',
            'name'       => 'Truck 12',
            'vin'        => '1FUJ',
            'plate'      => 'AB 123',
            'make'       => 'Freightliner',
            'model'      => 'Cascadia',
            'year'       => '2021',
            'serial'     => 'G1',
        ], VehicleMatcher::vehicleDetails([
            'id'           => 281474977075412,
            'name'         => 'Truck 12',
            'vin'          => ' 1fuj ',
            'licensePlate' => 'ab 123',
            'make'         => 'Freightliner',
            'model'        => 'Cascadia',
            'year'         => 2021,
            'serial'       => 'G1',
        ]));
    }

    public function testEmptyValuesAreLeftOut(): void
    {
        $this->assertSame(['samsara_id' => '1'], VehicleMatcher::vehicleDetails(['id' => 1, 'vin' => '', 'licensePlate' => '  ']));
    }

    public function testUnmatchedPolicyDefaultsToCreate(): void
    {
        $this->assertSame(VehicleMatcher::UNMATCHED_CREATE, VehicleMatcher::unmatchedPolicy(null));
    }
}
