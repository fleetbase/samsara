> v0.2.0 ~ "The Samsara window"

---
## Highlights

- **Fleet-Ops does the telematics.** Samsara organizations connect through Fleet-Ops' own Samsara provider in the Telematics hub, one or several. Fleet-Ops now brings each vehicle's latest position with every sync, Samsara alerts by webhook, Samsara's signed webhooks and the EU region. The extension's own credentials and vehicles screens are gone.
- **A Samsara window.** **Fleet-Ops › Connectivity › Samsara** lists every Samsara vehicle across connections beside the Fleet-Ops vehicle it is on. Match them all by VIN or plate, match or create vehicles for ticked rows, or link, change and unlink one from its sheet.
- **Linking.** Each connection decides what happens to a Samsara vehicle no Fleet-Ops vehicle matches: create one (the default) or leave it not linked.
- **Alerts.** Samsara alerts from every connection in one list, open ones first, with a link to the incident in Samsara.

---
## Upgrading

Requires Fleet-Ops 0.7 with telematics. Update from the Extensions page, or with `flb update`, and run the migrations: each 0.1 credential becomes a Samsara connection and each linked vehicle one of its devices. The 0.1 webhook URL keeps working, and the old tables are kept. Permissions now follow Fleet-Ops' telematics, device and vehicle permissions; the `samsara` roles and permissions are no longer used.
