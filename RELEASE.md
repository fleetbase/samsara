> v0.2.0 ~ "Samsara in Fleet-Ops telematics"

---
## Highlights

- **Samsara is a Fleet-Ops telematics provider.** Samsara organizations are connected from Fleet-Ops' Telematics hub, one or several, each tested, synced and changed like any other connection. The extension's own credentials and vehicles screens are gone; **Fleet-Ops › Settings › Samsara** now lists the Samsara connections and opens them.
- **Vehicles where they belong.** Each Samsara vehicle is attached to the Fleet-Ops vehicle with its VIN, else its plate. A new setting on each connection decides what happens to one that matches none: create a Fleet-Ops vehicle (the default), or leave it not linked. **Match now** applies it to vehicles already synced.
- **Positions and alerts.** A sync brings each vehicle's latest position. Webhooks move vehicles live and bring Samsara alerts, all listed in the connection's Events tab. Samsara's own webhook signature is checked when a secret is set.
- **EU region.** Connections for Samsara's EU cloud set the region under advanced settings.

---
## Upgrading

Requires Fleet-Ops with telematics. Update from the Extensions page, or with `flb update`, and run the migrations: each 0.1 credential becomes a Samsara connection and each linked vehicle one of its devices. The 0.1 webhook URL keeps working, and the old tables are kept. Permissions now follow Fleet-Ops' telematics permissions; the `samsara` roles and permissions are no longer used.
