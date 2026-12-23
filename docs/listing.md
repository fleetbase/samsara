Samsara connects your Samsara organization to Fleetbase Fleet-Ops, so the vehicles you run on Samsara sit on their Fleet-Ops vehicles, move on the map and raise their alerts in one place.

Fleet-Ops connects to Samsara itself, in its Telematics hub: credentials, sync, positions and webhooks. This extension adds a Samsara window beside Telematics.

## What it does

- **Every Samsara vehicle, in one window.** Fleet-Ops › Connectivity › Samsara lists the Samsara vehicles of all your connections, each with the Fleet-Ops vehicle it is on, its VIN, plate, make and model, and when it was last seen.
- **Matching by VIN or plate.** One button links every not-linked Samsara vehicle to the Fleet-Ops vehicle with its VIN, else its plate. Tick rows to match just those, or to create a Fleet-Ops vehicle for each from Samsara's details.
- **Linking by hand.** A vehicle's sheet suggests the matching Fleet-Ops vehicle, or lets you pick one, change it or unlink it. Nothing moves a linked vehicle without you.
- **New vehicles as they sync.** For each connection, choose what happens to a Samsara vehicle no Fleet-Ops vehicle matches: create one, or leave it for you to link.
- **Alerts.** Samsara alerts from every connection, open ones first, each with its vehicle, where and when it happened, and a link to the incident in Samsara.
- **Permissions.** Access follows Fleet-Ops' telematics, device and vehicle permissions.

## What you need

Fleet-Ops, and a Samsara organization connected in Fleet-Ops' telematics with an API token that can read vehicles and vehicle stats. For alerts and live positions, the Fleetbase API must be reachable from Samsara, so it can deliver webhooks.

## Upgrading from 0.1

Credentials and linked vehicles from 0.1 move into Fleet-Ops telematics when the extension is updated: each credential becomes a Samsara connection and each linked vehicle one of its devices. The webhook URL from 0.1 keeps working.
