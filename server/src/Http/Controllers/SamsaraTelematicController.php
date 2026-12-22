<?php

namespace Fleetbase\Samsara\Http\Controllers;

use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Support\Telematics\TelematicProviderRegistry;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Fleetbase\Support\Auth;
use Illuminate\Http\JsonResponse;

/**
 * What the console's Samsara section of a telematic connection asks for: how many of its
 * devices are on a Fleet-Ops vehicle, and matching the others now.
 */
class SamsaraTelematicController extends Controller
{
    /**
     * Samsara as Fleet-Ops' provider registry describes it: fields, docs and webhook URL.
     */
    public function provider(TelematicProviderRegistry $registry): JsonResponse
    {
        return response()->json($registry->findByKey(SamsaraProvider::KEY)?->toArray() ?? SamsaraProvider::descriptor());
    }

    /**
     * Linked and not-linked counts for each of the company's Samsara connections, by public id.
     */
    public function connections(): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops list telematic')) {
            return response()->json(['error' => 'You are not allowed to list connections.'], 403);
        }

        $summaries = Telematic::where('company_uuid', session('company'))
            ->where('provider', SamsaraProvider::KEY)
            ->get()
            ->mapWithKeys(fn (Telematic $telematic) => [$telematic->public_id => VehicleMatcher::summary($telematic)]);

        return response()->json(['connections' => $summaries]);
    }

    public function summary(string $id): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops view telematic')) {
            return response()->json(['error' => 'You are not allowed to view this connection.'], 403);
        }

        return response()->json(VehicleMatcher::summary($this->connection($id)));
    }

    public function matchVehicles(string $id, VehicleMatcher $matcher): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops update telematic')) {
            return response()->json(['error' => 'You are not allowed to change this connection.'], 403);
        }

        $telematic = $this->connection($id);
        $counts    = $matcher->matchAll($telematic);

        return response()->json(['result' => $counts, 'summary' => VehicleMatcher::summary($telematic)]);
    }

    protected function connection(string $id): Telematic
    {
        return Telematic::where('company_uuid', session('company'))
            ->where('provider', SamsaraProvider::KEY)
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('uuid', $id))
            ->firstOrFail();
    }
}
