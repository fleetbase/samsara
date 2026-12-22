<?php

namespace Fleetbase\Samsara\Telematics;

use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Support\Telematics\TelematicService;
use Illuminate\Http\Request;

/**
 * Checks Samsara's signature on webhooks to Fleet-Ops' telematics endpoint, which only knows
 * the generic X-Webhook-Signature header, and routes a signed webhook without a connection id
 * to the connection whose secret signed it.
 */
class WebhookGuard
{
    public const ALLOW  = 'allow';
    public const REFUSE = 'refuse';

    public function __construct(protected TelematicService $service)
    {
    }

    public static function isSamsaraWebhook(Request $request): bool
    {
        $route = $request->route();

        return $route
            && $route->parameter('providerKey') === SamsaraProvider::KEY
            && str_ends_with($route->uri(), 'webhooks/telematics/{providerKey}');
    }

    /**
     * Allow or refuse the webhook; a signed one may come back routed to its connection.
     */
    public function check(Request $request): string
    {
        $id         = $request->query('telematic') ?? $request->query('integration') ?? $request->header('X-Fleetbase-Telematic');
        $candidates = Telematic::where('provider', SamsaraProvider::KEY)
            ->when($id, fn ($query) => $query->where(fn ($query) => $query->where('public_id', $id)->orWhere('uuid', $id)))
            ->get();

        if ($candidates->isEmpty()) {
            // Fleet-Ops answers that no connection matches.
            return self::ALLOW;
        }

        $provider = new SamsaraProvider();
        $body     = $request->getContent();
        $headers  = $request->headers->all();
        $unsigned = false;
        $signedBy = [];

        foreach ($candidates as $candidate) {
            $credentials = $this->service->getCredentials($candidate);
            if (!filled($credentials['webhook_secret'] ?? null)) {
                $unsigned = true;
                continue;
            }
            if ($provider->verifyWebhookRequest($body, $headers, $credentials)) {
                $signedBy[] = $candidate;
            }
        }

        if (count($signedBy) === 1) {
            if (!$id) {
                $request->query->set('telematic', $signedBy[0]->public_id);
            }

            return self::ALLOW;
        }

        // Signed by several, or a connection without a secret may take it: Fleet-Ops decides.
        return ($signedBy || $unsigned) ? self::ALLOW : self::REFUSE;
    }
}
