Samsara connects your Samsara account to Fleetbase Fleet-Ops, so the vehicles you run on Samsara appear and move in the same place as the rest of your fleet.

## What it does

- **Vehicle import.** Vehicles are imported from Samsara with their VIN, serial number and metadata, and can be linked to vehicles that already exist in Fleet-Ops.
- **Live positions.** Samsara webhooks update each vehicle's location as it reports.
- **Scheduled sync.** Vehicle data is refreshed on an interval you choose, from 1 to 60 minutes, with automatic retries when a call fails.
- **Credentials per organization.** Each organization stores its own Samsara API token, for the sandbox or production environment.
- **A record of what happened.** Every sync and webhook event is logged, with a health check and sync status for each credential.
- **Permissions.** Access to credentials, vehicles and syncs is controlled by Fleetbase roles.

## What you need

A Samsara account with an API token. For live positions, the Fleetbase API must be reachable from Samsara, so it can deliver webhooks.
