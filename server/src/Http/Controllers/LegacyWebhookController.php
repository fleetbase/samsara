<?php

namespace Fleetbase\Samsara\Http\Controllers;

use Fleetbase\FleetOps\Http\Controllers\TelematicWebhookController;
use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Samsara\Legacy\MoveToTelematics;
use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\WebhookGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The webhook URL the extension gave out before 0.2 (`/samsara/webhook/{company}`). Samsara
 * dashboards keep calling it, so it hands each webhook to Fleet-Ops' telematics webhook for the
 * company's Samsara connection: the one moved from the active credential, else the only one.
 */
class LegacyWebhookController extends Controller
{
    public function handle(Request $request, string $companyId): JsonResponse
    {
        $connections = Telematic::where('company_uuid', $companyId)->where('provider', SamsaraProvider::KEY)->orderBy('created_at')->get();

        $telematic = $connections->first(fn (Telematic $connection) => data_get($connection->meta, MoveToTelematics::META_KEY) && data_get($connection->meta, 'samsara_was_active'))
            ?? ($connections->count() === 1 ? $connections->first() : null);

        if (!$telematic) {
            return response()->json(['error' => $connections->isEmpty() ? 'No Samsara connection' : 'Several Samsara connections: use the webhook URL of the connection in Fleet-Ops'], $connections->isEmpty() ? 404 : 409);
        }

        $request->query->set('telematic', $telematic->public_id);
        if (app(WebhookGuard::class)->check($request) === WebhookGuard::REFUSE) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        return app(TelematicWebhookController::class)->handle($request, SamsaraProvider::KEY);
    }
}
