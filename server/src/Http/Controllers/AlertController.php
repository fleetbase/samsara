<?php

namespace Fleetbase\Samsara\Http\Controllers;

use Fleetbase\FleetOps\Models\DeviceEvent;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Samsara\Support\WindowRows;
use Fleetbase\Support\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Alerts Samsara sent by webhook, across the company's connections, open ones first. Read
 * only: Samsara opens and resolves them.
 */
class AlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (Auth::cannotUnlessAdmin('fleet-ops list device-event')) {
            return response()->json(['error' => 'You are not allowed to list device events.'], 403);
        }

        $company = session('company');
        $query   = WindowRows::alerts($company)->with(['device.attachable', 'device.telematic']);

        if ($request->input('state') === 'open') {
            $query->where(fn ($q) => $q->whereNull('state')->orWhere('state', '!=', 'resolved'));
        } elseif ($request->input('state') === 'resolved') {
            $query->where('state', 'resolved');
        }
        if ($request->filled('connection')) {
            $connection = $request->input('connection');
            $query->whereIn('device_uuid', WindowRows::devices($company)->whereIn('telematic_uuid', WindowRows::connections($company)->where(fn ($q) => $q->where('public_id', $connection)->orWhere('uuid', $connection))->select('uuid'))->select('uuid'));
        }
        if ($request->filled('vehicle')) {
            $query->whereIn('device_uuid', WindowRows::devices($company)->where(fn ($q) => $q->where('public_id', $request->input('vehicle'))->orWhere('uuid', $request->input('vehicle')))->select('uuid'));
        }
        if ($request->filled('query')) {
            $search = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($request->input('query'))) . '%';
            $query->where(fn ($q) => $q->where('message', 'like', $search)->orWhereIn('device_uuid', WindowRows::devices($company)->where('name', 'like', $search)->select('uuid')));
        }

        $query->orderByRaw("CASE WHEN state = 'resolved' THEN 1 ELSE 0 END")->orderByDesc('occurred_at')->orderByDesc('created_at');

        $page   = $query->paginate(min(max((int) $request->input('limit', 25), 1), 100));
        $alerts = WindowRows::alerts($company);

        return response()->json([
            'alerts' => collect($page->items())->map(fn (DeviceEvent $event) => WindowRows::alert($event))->values(),
            'meta'   => WindowRows::meta($page),
            'stats'  => [
                'open'     => (clone $alerts)->where(fn ($q) => $q->whereNull('state')->orWhere('state', '!=', 'resolved'))->count(),
                'resolved' => (clone $alerts)->where('state', 'resolved')->count(),
                'today'    => (clone $alerts)->where('created_at', '>=', now()->startOfDay())->count(),
            ],
        ]);
    }
}
