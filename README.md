<p align="center">
    <p align="center">
        <img src="https://github.com/user-attachments/assets/5c9bf4c6-64ac-40f5-ada8-4ec48ec9ca1e" width="180" height="180" />
    </p>
    <p align="center">
       Samsara vehicles, positions and alerts in Fleet-Ops telematics: connect one or more Samsara organizations, and each Samsara vehicle lands on its Fleet-Ops vehicle and moves on the map.
    </p>
</p>

---

## Overview

Samsara brings Samsara vehicles into Fleet-Ops telematics. It registers Samsara as a Fleet-Ops telematics provider, so Samsara organizations are connected, tested, synced and watched from Fleet-Ops' Telematics hub, like any other provider.

* PHP 8.2 or above
* Fleetbase with Fleet-Ops (`fleetbase/fleetops-api`) and its telematics
* Ember.js v5.4 or above, Node.js v18 or above

## Features

- **One or more connections.** Each Samsara organization is a Fleet-Ops telematics connection with its own API token, webhook secret and region (US or EU).
- **Vehicle matching.** Each Samsara vehicle becomes a device of its connection, attached to the Fleet-Ops vehicle with its VIN, else its plate. When none matches, the connection either creates a Fleet-Ops vehicle from Samsara's details (the default) or leaves the device not linked. A device already on a vehicle is never moved.
- **Positions.** A sync fetches each vehicle's latest GPS reading with the inventory; Samsara webhooks move vehicles as they report.
- **Alerts and events.** Samsara alerts arrive as events; positions and alerts are listed in the connection's Events tab.
- **Signed webhooks.** With a webhook secret, Samsara's `X-Samsara-Signature` is checked, and a signed webhook without a connection id goes to the connection whose secret signed it.
- **Scheduled sync.** `samsara:sync` runs twice a day, for every active Samsara connection.

## Structure

```
├── addon
├── app
├── assets
├── translations
├── config
├── node_modules
├── server
│ ├── config
│ ├── data
│ ├── migrations
│ ├── resources
│ ├── src
│ ├── tests
│ └── vendor
├── tests
├── testem.js
├── index.js
├── package.json
├── phpstan.neon.dist
├── phpunit.xml.dist
├── pnpm-lock.yaml
├── ember-cli-build.js
├── composer.json
├── CONTRIBUTING.md
├── LICENSE.md
├── README.md
```

## Installation

### Backend

Install the PHP packages using Composer:

```bash
composer require fleetbase/fleetops-api
composer require fleetbase/samsara-api
```
### Frontend

Install the Ember.js Engine/Addon:

```bash
pnpm install @fleetbase/samsara-engine
```

## Configuration

1. In the console, open **Fleet-Ops › Settings › Samsara** and click **Connect Samsara** (or add a Samsara connection in **Fleet-Ops › Connectivity › Telematics**).
2. Paste a Samsara API token with read access to vehicles and vehicle stats. Add the webhook signing secret if you use webhooks; set the region to `eu` under the advanced settings for Samsara's EU cloud.
3. Under **Samsara vehicles**, choose what happens to a Samsara vehicle no Fleet-Ops vehicle matches.
4. Save, then **Sync devices**.
5. For live positions and alerts, create a webhook in Samsara with the connection's webhook URL (`…/webhooks/telematics/samsara?telematic=<connection id>`), for vehicle location and alert events.

Access follows Fleet-Ops' telematics permissions (`fleet-ops view/update telematic`).

### Commands

```bash
php artisan samsara:sync                  # sync active connections and match their devices
php artisan samsara:sync --connection=ID  # one connection
php artisan samsara:sync --move           # first move credentials and links from 0.1
```

### Upgrading from 0.1

A migration moves each 0.1 credential into a Samsara connection and each linked Samsara vehicle into one of its devices, attached to the same Fleet-Ops vehicle. The extension's old tables are left untouched. The 0.1 webhook URL (`/samsara/webhook/{company}`) keeps working: it forwards to the company's moved connection.

## Usage

### Backend

🧹 Keep a modern codebase with **PHP CS Fixer**:
```bash
composer lint
```

⚗️ Run static analysis using **PHPStan**:
```bash
composer test:types
```

✅ Run unit tests using **PEST**
```bash
composer test:unit
```

🚀 Run the entire test suite:
```bash
composer test
```

### Frontend

🧹 Keep a modern codebase with **ESLint**:
```bash
pnpm lint
```

✅ Run unit tests using **Ember/QUnit**
```bash
pnpm test
pnpm test:ember
pnpm test:ember-compatibility
```

🚀 Start the Ember Addon/Engine
```bash
pnpm start
```

🔨 Build the Ember Addon/Engine
```bash
pnpm build
```

## Contributing
See the Contributing Guide for details on how to contribute to this project.

## License

This project is licensed under the AGPL-3.0-or-later License. See the [LICENSE](LICENSE.md) file for details.

---

**Developed by Fleetbase**

For support, please contact [support@fleetbase.io](mailto:support@fleetbase.io) or visit our [documentation](https://docs.fleetbase.io).
