<p align="center">
    <p align="center">
        <img src="https://github.com/user-attachments/assets/5c9bf4c6-64ac-40f5-ada8-4ec48ec9ca1e" width="180" height="180" />
    </p>
    <p align="center">
       A Samsara window in Fleet-Ops: every Samsara vehicle beside the Fleet-Ops vehicle it is on, matching by VIN or plate, and Samsara alerts from every connection.
    </p>
</p>

---

## Overview

Fleet-Ops connects to Samsara itself: its Samsara telematics provider handles credentials, sync, positions, webhooks and alerts, in the Telematics hub like any provider. This extension adds a Samsara window beside Telematics, at **Fleet-Ops › Connectivity › Samsara**, built on Fleet-Ops' Samsara connections and their devices.

* PHP 8.2 or above
* Fleetbase with Fleet-Ops (`fleetbase/fleetops-api`) and its telematics
* Ember.js v5.4 or above, Node.js v18 or above

## Features

- **Vehicles.** Every Samsara vehicle across connections, with the Fleet-Ops vehicle it is on, its VIN, plate, make and model, when it was last seen and its open alerts. Filter by linked or not, by connection, or search.
- **Matching.** *Match by VIN or plate* links every not-linked Samsara vehicle to the Fleet-Ops vehicle with its VIN, else its plate. Ticked rows can be matched alone, or each get a new Fleet-Ops vehicle made from Samsara's details. A vehicle already linked is never moved.
- **Linking by hand.** A vehicle's sheet suggests a match, or picks, changes or unlinks a Fleet-Ops vehicle through Fleet-Ops' own device attach.
- **Linking setting.** Per connection: create a Fleet-Ops vehicle for a Samsara vehicle no Fleet-Ops vehicle matches when it syncs (the default), or leave it not linked. *Match now* applies it to vehicles already synced.
- **Alerts.** Samsara alerts from every connection, open ones first, with the vehicle, where and when, and a link to the incident in Samsara. Read only: Samsara opens and resolves them.
- **Scheduled matching.** `samsara:sync` runs twice a day: it matches not-linked vehicles and asks Fleet-Ops to sync each active Samsara connection.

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
