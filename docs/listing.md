Samsara connects your Samsara organization to Fleetbase Fleet-Ops telematics, so the vehicles you run on Samsara appear and move in the same place as the rest of your fleet.

## What it does

- **Samsara in Fleet-Ops telematics.** Connect one or more Samsara organizations from Fleet-Ops' Telematics hub. Each connection is tested, synced and changed like any other telematics connection.
- **Vehicles where they belong.** Each Samsara vehicle is attached to the Fleet-Ops vehicle with its VIN, else its plate. For a vehicle that matches none, each connection either creates a Fleet-Ops vehicle from Samsara's details or leaves it not linked, for you to attach.
- **Live positions and alerts.** Samsara webhooks move vehicles on the map as they report, and Samsara alerts arrive as events. With a webhook secret, Fleet-Ops refuses webhooks Samsara did not sign.
- **Events.** Every position and alert is listed in the connection's Events tab.
- **Scheduled sync.** Vehicles and their latest positions are refreshed twice a day, and whenever you sync a connection.
- **US and EU.** Organizations on Samsara's EU cloud set the region in the connection's advanced settings.
- **Permissions.** Access follows Fleet-Ops' telematics permissions.

## What you need

A Samsara organization with an API token that can read vehicles and vehicle stats. For live positions and alerts, the Fleetbase API must be reachable from Samsara, so it can deliver webhooks.

## Upgrading from 0.1

Credentials and linked vehicles from 0.1 move into Fleet-Ops telematics when the extension is updated: each credential becomes a Samsara connection and each linked vehicle one of its devices. The webhook URL from 0.1 keeps working.
