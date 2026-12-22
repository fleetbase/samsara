import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';
import { NAMESPACE, TELEMATICS_ROUTE } from '../utils/samsara';
import SamsaraIcon from './samsara-icon';
import SamsaraVehicles from './samsara/vehicles';
import SamsaraAlerts from './samsara/alerts';
import SamsaraLinkingSheet from './samsara/linking-sheet';

/**
 * Fleet-Ops › Connectivity › Samsara: the Samsara window.
 *
 * Samsara connects through Fleet-Ops telematics (credentials, sync, webhooks). This window is
 * what the extension adds on top: every Samsara vehicle across connections with the Fleet-Ops
 * vehicle it is on, and the alerts Samsara sent. The Linking sheet holds each connection's
 * choice for vehicles no Fleet-Ops vehicle matches.
 */
export default class SamsaraWindowComponent extends Component {
    @service fetch;
    @service hostRouter;
    @service notifications;
    @service abilities;

    // Fleet-Ops draws this window, so names in its template resolve in Fleet-Ops' engine:
    // Samsara's own components are handed over as classes.
    Icon = SamsaraIcon;
    Vehicles = SamsaraVehicles;
    Alerts = SamsaraAlerts;
    LinkingSheet = SamsaraLinkingSheet;

    @tracked tab = 'vehicles';
    @tracked connections = [];
    @tracked vehicleStats = null;
    @tracked alertStats = null;
    @tracked linkingOpen = false;
    @tracked loaded = false;
    /** The Vehicles tab while it shows: its Match button sits in the tab bar, and it loads again after matching from the Linking sheet. */
    @tracked vehicles = null;

    constructor() {
        super(...arguments);
        this.loadConnections.perform();
    }

    get canList() {
        return this.abilities.can('fleet-ops list telematic');
    }

    get canMatch() {
        return this.abilities.can('fleet-ops update telematic');
    }

    get hasConnections() {
        return this.connections.length > 0;
    }

    get openAlerts() {
        return this.alertStats?.open ?? this.vehicleStats?.open_alerts ?? 0;
    }

    @task *loadConnections() {
        try {
            const { connections } = yield this.fetch.get('connections', {}, { namespace: NAMESPACE });
            this.connections = connections ?? [];
        } catch (error) {
            this.notifications.serverError(error);
        } finally {
            this.loaded = true;
        }
    }

    @action showTab(tab) {
        this.tab = tab;
    }

    @action setVehicleStats(stats) {
        this.vehicleStats = stats;
    }

    @action setAlertStats(stats) {
        this.alertStats = stats;
    }

    @action registerVehicles(vehicles) {
        // The tab registers while it renders, and the tab bar has read this already.
        Promise.resolve().then(() => {
            if (!this.isDestroying && !this.isDestroyed) {
                this.vehicles = vehicles;
            }
        });
    }

    @action matchAll() {
        return this.vehicles?.matchAll.perform();
    }

    @action openLinking() {
        this.linkingOpen = true;
    }

    @action closeLinking() {
        this.linkingOpen = false;
    }

    @action connectionChanged(connection, { matched = false } = {}) {
        this.connections = this.connections.map((existing) => (existing.id === connection.id ? connection : existing));
        if (matched) {
            this.vehicles?.reload();
        }
    }

    @action openTelematics() {
        return this.hostRouter.transitionTo(TELEMATICS_ROUTE);
    }

    @action connect() {
        return this.hostRouter.transitionTo(`${TELEMATICS_ROUTE}.new`, { queryParams: { setupProvider: 'samsara' } });
    }
}
