<?php

namespace Fleetbase\Samsara\Http\Controllers;

use Fleetbase\FleetOps\Models\DeviceEvent;
use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Support\Telematics\TelematicProviderRegistry;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Samsara\Support\WindowRows;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Fleetbase\Support\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The company's Samsara connections as the window's Linking sheet shows them, and their choice
 * for a Samsara vehicle no Fleet-Ops vehicle matches. The connections themselves (credentials,
 * sync, webhooks) stay in Fleet-Ops telematics.
 */
class ConnectionController extends Controller
{
    /**
     * Samsara as Fleet-Ops' provider registry describes it: fields, docs and webhook URL.
     */
    public function provider(TelematicProviderRegistry $registry): JsonResponse
    {
        return response()->json($registry->findByKey(VehicleMatcher::PROVIDER)?->toArray() ?? []);
    }

    public function index(): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops list telematic')) {
            return response()->json(['error' => 'You are not allowed to list connections.'], 403);
        }

        $connections = WindowRows::connections(session('company'))->orderBy('name')->get()->map(fn (Telematic $telematic) => $this->row($telematic));

        return response()->json(['connections' => $connections->values()]);
    }

    public function linking(Request $request, string $id): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops update telematic')) {
            return response()->json(['error' => 'You are not allowed to change this connection.'], 403);
        }

        $request->validate(['unmatched_vehicles' => ['required', Rule::in([VehicleMatcher::UNMATCHED_CREATE, VehicleMatcher::UNMATCHED_LEAVE])]]);

        $telematic = $this->find($id);
        $config    = $telematic->config ?? [];
        data_set($config, 'samsara.unmatched_vehicles', $request->input('unmatched_vehicles'));
        $telematic->update(['config' => $config]);

        return response()->json(['connection' => $this->row($telematic->refresh())]);
    }

    public function match(string $id, VehicleMatcher $matcher): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops update telematic')) {
            return response()->json(['error' => 'You are not allowed to change this connection.'], 403);
        }

        $telematic = $this->find($id);
        $counts    = $matcher->matchAll($telematic);

        return response()->json(['result' => $counts, 'connection' => $this->row($telematic)]);
    }

    protected function row(Telematic $telematic): array
    {
        $lastAlert = DeviceEvent::where('company_uuid', $telematic->company_uuid)
            ->where('provider', VehicleMatcher::PROVIDER)
            ->where('meta->telematic_uuid', $telematic->uuid)
            ->max('created_at');

        return [
            'id'                 => $telematic->public_id,
            'uuid'               => $telematic->uuid,
            'name'               => $telematic->name,
            'status'             => $telematic->status,
            'last_event_at'      => $lastAlert ? \Carbon\Carbon::parse($lastAlert)->toIso8601String() : null,
        ] + VehicleMatcher::summary($telematic);
    }

    protected function find(string $id): Telematic
    {
        return WindowRows::connections(session('company'))
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('uuid', $id))
            ->firstOrFail();
    }
}
