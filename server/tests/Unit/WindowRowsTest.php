<?php

namespace Fleetbase\Samsara\Tests\Unit;

use Fleetbase\Samsara\Support\WindowRows;
use PHPUnit\Framework\TestCase;

class WindowRowsTest extends TestCase
{
    public function testOnlySamsaraIncidentLinksLeaveTheConsole(): void
    {
        $this->assertSame('https://cloud.samsara.com/o/1/fleet/alerts/2', WindowRows::safeUrl('https://cloud.samsara.com/o/1/fleet/alerts/2'));
        $this->assertSame('https://cloud.eu.samsara.com/x', WindowRows::safeUrl('https://cloud.eu.samsara.com/x'));
        $this->assertNull(WindowRows::safeUrl('http://cloud.samsara.com/x'));
        $this->assertNull(WindowRows::safeUrl('https://samsara.com.evil.test/x'));
        $this->assertNull(WindowRows::safeUrl('javascript:alert(1)'));
        $this->assertNull(WindowRows::safeUrl(null));
    }

    public function testAPointIsNullWhenFleetOpsHasNone(): void
    {
        $point = new class(37.5, -122.25) {
            public function __construct(private float $lat, private float $lng)
            {
            }

            public function getLat(): float
            {
                return $this->lat;
            }

            public function getLng(): float
            {
                return $this->lng;
            }
        };
        $origin = new class {
            public function getLat(): float
            {
                return 0.0;
            }

            public function getLng(): float
            {
                return 0.0;
            }
        };

        $this->assertSame(['lat' => 37.5, 'lng' => -122.25], WindowRows::point($point));
        $this->assertNull(WindowRows::point($origin));
        $this->assertNull(WindowRows::point(null));
    }
}
