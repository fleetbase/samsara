import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task, timeout } from 'ember-concurrency';
import { NAMESPACE, withMeta, timeAgo, cell, compact } from '../../utils/samsara';
import SamsaraAlertSheet from './alert-sheet';

/**
 * The Alerts tab: alerts Samsara sent across the company's connections, open ones first. Read
 * only: Samsara opens and resolves them.
 */
export default class SamsaraAlertsComponent extends Component {
    @service fetch;
    @service notifications;
    @service intl;
    AlertSheet = SamsaraAlertSheet;
    @tracked rows = withMeta();
    @tracked stats = null;
    @tracked query = '';
    @tracked state = 'open';
    @tracked connection = '';
    @tracked page = 1;
    @tracked selected = null;

    constructor() {
        super(...arguments);
        this.load.perform();
    }

    get stateOptions() {
        return [
            { value: 'open', label: this.intl.t('samsara.alerts.open') },
            { value: 'resolved', label: this.intl.t('samsara.alerts.resolved') },
            { value: '', label: this.intl.t('samsara.vehicles.all') },
        ];
    }

    get hasManyConnections() {
        return (this.args.connections ?? []).length > 1;
    }

    get isFiltered() {
        return Boolean(this.query || this.connection || this.state === 'resolved');
    }

    /** Whether any Samsara connection has had an event yet: without one, the webhook is not set up. */
    get hasWebhook() {
        return (this.args.connections ?? []).some((connection) => connection.last_event_at);
    }

    get columns() {
        const t = (key) => this.intl.t(`samsara.alerts.${key}`);
        return [
            { label: t('col-alert'), valuePath: 'title', cellComponent: cell('alert-title'), action: this.open, sticky: true, width: 280, resizable: true },
            { label: t('col-state'), valuePath: 'state', cellComponent: cell('alert-state'), width: 100, resizable: true },
            { label: t('col-vehicle'), valuePath: 'device.name', width: 180, resizable: true },
            { label: t('col-fleet-ops'), valuePath: 'vehicle.name', cellComponent: cell('fleet-vehicle'), width: 180, resizable: true },
            { label: this.intl.t('samsara.vehicles.col-connection'), valuePath: 'connection.name', width: 160, resizable: true, hidden: !this.hasManyConnections },
            { label: t('col-when'), valuePath: 'when', width: 120, resizable: true },
        ];
    }

    get params() {
        return compact({
            query: this.query || undefined,
            state: this.state || undefined,
            connection: this.connection || undefined,
            page: this.page,
            limit: 25,
        });
    }

    @task({ restartable: true }) *load() {
        try {
            const { alerts, meta, stats } = yield this.fetch.get('alerts', this.params, { namespace: NAMESPACE });
            const now = Date.now();
            this.rows = withMeta(
                (alerts ?? []).map((row) => ({ ...row, when: timeAgo(row.occurred_at, now) })),
                meta
            );
            this.stats = stats;
            this.args.onStats?.(stats);
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task({ restartable: true }) *search(event) {
        this.query = event?.target?.value ?? '';
        yield timeout(300);
        this.page = 1;
        yield this.load.perform();
    }

    @action reload() {
        this.load.perform();
    }

    @action setState(value) {
        this.state = value;
        this.page = 1;
        this.load.perform();
    }

    @action setConnection(event) {
        this.connection = event.target.value;
        this.page = 1;
        this.load.perform();
    }

    @action setPage(page) {
        this.page = page;
        this.load.perform();
    }

    @action clearFilters() {
        this.query = '';
        this.connection = '';
        this.state = '';
        this.page = 1;
        this.load.perform();
    }

    @action open(row) {
        this.selected = row;
    }

    @action close() {
        this.selected = null;
    }
}
