<?php

namespace Fleetbase\Samsara\Console\Commands;

use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Support\Telematics\TelematicService;
use Fleetbase\Samsara\Legacy\MoveToTelematics;
use Fleetbase\Samsara\Telematics\SamsaraProvider;
use Fleetbase\Samsara\Telematics\VehicleMatcher;
use Illuminate\Console\Command;

/**
 * Syncs Samsara connections: queues Fleet-Ops' device sync for each, which brings in vehicles
 * and their positions, and matches devices that are on no vehicle yet.
 */
class SamsaraSyncCommand extends Command
{
    protected $signature = 'samsara:sync
                            {--company= : Only this company (uuid)}
                            {--connection= : Only this connection (public id or uuid)}
                            {--move : First move connections and vehicles from the extension before 0.2}
                            {--dry-run : List the connections without syncing}
                            {--force : Sync every connection, also paused or mid-sync ones}';

    protected $description = 'Sync Samsara connections in Fleet-Ops telematics and match their devices to vehicles';

    public function handle(TelematicService $service, VehicleMatcher $matcher): int
    {
        if ($this->option('move')) {
            $moved = app(MoveToTelematics::class)->run($this->option('company'));
            $this->info("Moved {$moved['connections']} connection(s) and {$moved['devices']} vehicle(s); skipped {$moved['skipped']} credential(s) without a readable token.");
        }

        $connections = Telematic::where('provider', SamsaraProvider::KEY)
            ->when($this->option('company'), fn ($query, $company) => $query->where('company_uuid', $company))
            ->when($this->option('connection'), fn ($query, $id) => $query->where(fn ($query) => $query->where('public_id', $id)->orWhere('uuid', $id)))
            ->unless($this->option('force'), fn ($query) => $query->whereIn('status', ['active', 'connected', 'error']))
            ->get();

        if ($connections->isEmpty()) {
            $this->line('No Samsara connections to sync.');

            return self::SUCCESS;
        }

        foreach ($connections as $telematic) {
            $label = "{$telematic->name} ({$telematic->public_id})";
            if ($this->option('dry-run')) {
                $this->line("Would sync {$label}");
                continue;
            }

            try {
                $counts = $matcher->matchAll($telematic);
                $jobId  = $service->discoverDevices($telematic);
                $this->info("{$label}: sync queued ({$jobId}); matched {$counts['linked']}, created {$counts['created']}, left {$counts['left']}.");
            } catch (\Throwable $e) {
                $this->error("{$label}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
