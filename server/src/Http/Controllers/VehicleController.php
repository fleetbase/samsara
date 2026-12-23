<?php

namespace Fleetbase\Samsara\Http\Controllers;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Samsara\Support\WindowRows;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Fleetbase\Support\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Samsara vehicles across the company's connections, with the Fleet-Ops vehicle each is on.
 * Linking one by hand uses Fleet-Ops' own device attach and detach.
 */
class VehicleController extends Controller
{
    public function index(Request $request, VehicleMatcher $matcher): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops list device')) {
            return response()->json(['error' => 'You are not allowed to list devices.'], 403);
        }

        $company = session('company');
        $query   = $this->query($company);

        if ($request->filled('connection')) {
            $connection = $request->input('connection');
            $query->whereIn('telematic_uuid', WindowRows::connections($company)->where(fn ($q) => $q->where('public_id', $connection)->orWhere('uuid', $connection))->select('uuid'));
        }
        if ($request->input('linked') === 'linked') {
            $query->whereNotNull('attachable_uuid');
        } elseif ($request->input('linked') === 'not_linked') {
            $query->whereNull('attachable_uuid');
        }
        if ($request->filled('query')) {
            $search = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($request->input('query'))) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('device_id', 'like', $search)->orWhere('serial_number', 'like', $search)->orWhere('meta', 'like', $search));
        }

        $sort = $request->input('sort', 'name');
        $desc = str_starts_with($sort, '-');
        $sort = ltrim($sort, '-');
        $query->orderBy(in_array($sort, ['name', 'last_online_at', 'created_at'], true) ? $sort : 'name', $desc ? 'desc' : 'asc');

        $page = $query->paginate(min(max((int) $request->input('limit', 25), 1), 100));

        $devices = WindowRows::devices($company);

        return response()->json([
            'vehicles' => collect($page->items())->map(fn (Device $device) => WindowRows::vehicle($device, $matcher))->values(),
            'meta'     => WindowRows::meta($page),
            'stats'    => [
                'devices'     => (clone $devices)->count(),
                'linked'      => (clone $devices)->whereNotNull('attachable_uuid')->count(),
                'not_linked'  => (clone $devices)->whereNull('attachable_uuid')->count(),
                'open_alerts' => WindowRows::alerts($company)->where('state', '!=', 'resolved')->count(),
            ],
        ]);
    }

    public function show(string $id, VehicleMatcher $matcher): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops view device')) {
            return response()->json(['error' => 'You are not allowed to view this device.'], 403);
        }

        $device = $this->query(session('company'))->where(fn ($q) => $q->where('public_id', $id)->orWhere('uuid', $id))->firstOrFail();
        $alerts = WindowRows::alerts(session('company'))->where('device_uuid', $device->uuid)->with('device.attachable', 'device.telematic')->latest('occurred_at')->limit(5)->get();
        $match  = $device->attachable_uuid ? null : $matcher->find($device->company_uuid, $matcher->details($device));

        return response()->json([
            'vehicle'    => WindowRows::vehicle($device, $matcher),
            'alerts'     => $alerts->map(fn ($event) => WindowRows::alert($event))->values(),
            'suggestion' => $match ? ['id' => $match->public_id, 'uuid' => $match->uuid, 'name' => $match->display_name ?? $match->name, 'plate' => $match->plate_number, 'vin' => $match->vin] : null,
        ]);
    }

    /**
     * Match by VIN or plate: the ticked rows, else every not-linked vehicle of every connection
     * (or of one) with each connection's own choice for no match. `create` decides for ticked rows.
     */
    public function match(Request $request, VehicleMatcher $matcher): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops update telematic')) {
            return response()->json(['error' => 'You are not allowed to link Samsara vehicles.'], 403);
        }

        $request->validate(['ids' => 'nullable|array|max:500', 'ids.*' => 'string', 'create' => 'nullable|boolean', 'connection' => 'nullable|string']);

        $company = session('company');
        $create  = $request->boolean('create');
        if ($create && Auth::cannotUnlessAdmin('fleet-ops create vehicle')) {
            return response()->json(['error' => 'You are not allowed to create vehicles.'], 403);
        }

        if ($request->filled('ids')) {
            $ids     = $request->input('ids');
            $devices = $this->query($company)->where(fn ($q) => $q->whereIn('public_id', $ids)->orWhereIn('uuid', $ids))->get();
            $counts  = $matcher->matchDevices($devices, $create ? VehicleMatcher::UNMATCHED_CREATE : VehicleMatcher::UNMATCHED_LEAVE);
        } else {
            $connections = WindowRows::connections($company);
            if ($request->filled('connection')) {
                $connection = $request->input('connection');
                $connections->where(fn ($q) => $q->where('public_id', $connection)->orWhere('uuid', $connection));
            }
            $counts = [VehicleMatcher::LINKED => 0, VehicleMatcher::CREATED => 0, VehicleMatcher::LEFT => 0, VehicleMatcher::ATTACHED => 0];
            foreach ($connections->get() as $telematic) {
                foreach ($matcher->matchAll($telematic) as $result => $count) {
                    $counts[$result] = ($counts[$result] ?? 0) + $count;
                }
            }
        }

        return response()->json(['result' => $counts]);
    }

    protected function query(?string $company)
    {
        return WindowRows::devices($company)
            ->with(['attachable', 'telematic'])
            ->withCount(['events as open_alerts_count' => fn ($q) => $q->where('event_type', 'alert')->where('state', '!=', 'resolved')]);
    }
}
