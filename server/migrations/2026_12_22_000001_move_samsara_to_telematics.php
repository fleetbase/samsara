<?php

use Fleetbase\Samsara\Legacy\MoveToTelematics;
use Illuminate\Database\Migrations\Migration;

/**
 * Samsara credentials and vehicle links become Fleet-Ops telematic connections and devices.
 * The extension's own tables stay, untouched, so this can be checked and run again.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!class_exists(\Fleetbase\FleetOps\Models\Telematic::class)) {
            return;
        }

        app(MoveToTelematics::class)->run();
    }

    public function down(): void
    {
        // The moved connections are ordinary Fleet-Ops connections now; removing them is a person's call.
    }
};
