> v0.2.0 ~ "The Samsara window"

---
## New

### Fleet-Ops does the telematics
- **Samsara connects through Fleet-Ops' own Samsara provider** in the Telematics hub (Fleet-Ops › Connectivity › Telematics), one connection or several. Fleet-Ops brings each vehicle's latest position with every sync, Samsara alerts by webhook, Samsara's signed webhooks and the EU region.
- The extension's own credentials, vehicles and webhook screens are gone; it no longer registers its own provider.

### The Samsara window
- **Fleet-Ops › Connectivity › Samsara** lists every Samsara vehicle across your connections beside the Fleet-Ops vehicle it is on.
- **Match by VIN or plate** for all vehicles in one click (it stays in the window's tab bar), or match or create vehicles for the rows you tick.
- **Link, change or unlink** a vehicle by hand from its sheet.
- **Linking per connection**: choose what happens to a Samsara vehicle no Fleet-Ops vehicle matches — create one (the default) or leave it unlinked.
- **Alerts** from every connection in one list, open ones first, with a link to the incident in Samsara.

---
## Fixed

- The Samsara window resolves its own components inside Fleet-Ops and sends no empty filters.

---
## Upgrading

- **Requires Fleetbase v0.10.0 or later** (console 0.10, `fleetbase/core-api` ^2.1, `@fleetbase/ember-core` and `@fleetbase/ember-ui` ^0.5.0) **with Fleet-Ops 0.8.0**, whose Samsara provider carries the alerts, the EU region and signed webhooks.
- **Run the migrations** (`php artisan migrate`): `move_samsara_to_telematics` turns each 0.1 credential into a Fleet-Ops Samsara connection and each linked vehicle into one of its devices. The old tables are kept.
- **The 0.1 webhook URL keeps working** and is forwarded. For alerts and live positions, add the connection's webhook URL to a webhook in Samsara.
- **Permissions** now follow Fleet-Ops' telematics, device and vehicle permissions; the `samsara` roles and permissions are no longer used.
- `samsara:sync` still runs twice a day for vehicle matching.
- Update from the Extensions page, or with `flb update`.

---
## Need help?
- [GitHub Discussions](https://github.com/fleetbase/fleetbase/discussions)
- [Discord](https://discord.gg/HnTqQ6zAVn)
---
