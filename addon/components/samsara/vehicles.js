import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task, timeout } from 'ember-concurrency';
import { NAMESPACE, withMeta, timeAgo, cell, compact } from '../../utils/samsara';
import SamsaraVehicleSheet from './vehicle-sheet';

/**
 * The Vehicles tab: every Samsara vehicle across the company's connections, with the Fleet-Ops
 * vehicle it is on. A row opens its sheet; ticked rows are matched by VIN or plate, or get a
 * new Fleet-Ops vehicle each.
 */
export default class SamsaraVehiclesComponent extends Component {
    @service fetch;
    @service notifications;
    @service abilities;
    @service intl;
    VehicleSheet = SamsaraVehicleSheet;
    @tracked rows = withMeta();
    @tracked stats = null;
    @tracked query = '';
    @tracked linked = '';
    @tracked connection = '';
    @tracked page = 1;
    @tracked selected = null;
    @tracked table = null;

    constructor() {
        super(...arguments);
        this.args.onRegister?.(this);
        this.load.perform();
    }

    willDestroy() {
        super.willDestroy(...arguments);
        this.args.onRegister?.(null);
    }

    get canMatch() {
        return this.abilities.can('fleet-ops update telematic');
    }

    get linkedOptions() {
        return [
            { value: '', label: this.intl.t('samsara.vehicles.all') },
            { value: 'linked', label: this.intl.t('samsara.vehicles.linked') },
            { value: 'not_linked', label: this.intl.t('samsara.vehicles.not-linked') },
        ];
    }

    get hasManyConnections() {
        return (this.args.connections ?? []).length > 1;
    }

    get isFiltered() {
        return Boolean(this.query || this.linked || this.connection);
    }

    get columns() {
        const t = (key) => this.intl.t(`samsara.vehicles.${key}`);
        return [
            {
                label: t('col-vehicle'),
                valuePath: 'name',
                cellComponent: cell('name'),
                action: this.open,
                sticky: true,
                width: 220,
                resizable: true,
            },
            { label: t('col-fleet-ops'), valuePath: 'vehicle.name', cellComponent: cell('fleet-vehicle'), width: 200, resizable: true },
            { label: t('col-vin'), valuePath: 'vin', cellClassNames: 'samsara-cell-mono', width: 180, resizable: true },
            { label: t('col-plate'), valuePath: 'plate', width: 110, resizable: true },
            { label: t('col-make-model'), valuePath: 'make_model', width: 180, resizable: true },
            { label: t('col-connection'), valuePath: 'connection.name', width: 160, resizable: true, hidden: !this.hasManyConnections },
            { label: t('col-last-seen'), valuePath: 'last_seen', width: 120, resizable: true },
            { label: t('col-alerts'), valuePath: 'open_alerts', cellComponent: cell('alert-count'), width: 90, resizable: true },
        ];
    }

    get bulkActions() {
        if (!this.canMatch) {
            return [];
        }
        return [
            { label: this.intl.t('samsara.vehicles.match-selected'), inline: true, fn: () => this.matchSelected.perform(false) },
            { label: this.intl.t('samsara.vehicles.create-selected'), inline: true, fn: () => this.matchSelected.perform(true), permission: 'fleet-ops create vehicle' },
        ];
    }

    get params() {
        return compact({
            query: this.query || undefined,
            linked: this.linked || undefined,
            connection: this.connection || undefined,
            page: this.page,
            limit: 25,
        });
    }

    @task({ restartable: true }) *load() {
        try {
            const { vehicles, meta, stats } = yield this.fetch.get('vehicles', this.params, { namespace: NAMESPACE });
            const now = Date.now();
            this.rows = withMeta(
                (vehicles ?? []).map((row) => ({ ...row, last_seen: timeAgo(row.last_seen_at, now) })),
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

    @task *matchAll() {
        try {
            const { result } = yield this.fetch.post('vehicles/match', compact({ connection: this.connection }), { namespace: NAMESPACE });
            this.notifyResult(result);
            yield this.load.perform();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *matchSelected(create) {
        const ids = (this.table?.selectedRows ?? []).map((row) => row.id);
        if (!ids.length) {
            return;
        }
        try {
            const { result } = yield this.fetch.post('vehicles/match', { ids, create }, { namespace: NAMESPACE });
            this.notifyResult(result);
            this.table?.untoggleSelected?.();
            yield this.load.perform();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    notifyResult(result = {}) {
        const done = (result.linked ?? 0) + (result.created ?? 0);
        if (done) {
            this.notifications.success(this.intl.t('samsara.vehicles.match-done', { linked: result.linked ?? 0, created: result.created ?? 0, left: result.left ?? 0 }));
        } else {
            this.notifications.info(this.intl.t('samsara.vehicles.match-none', { left: result.left ?? 0 }));
        }
    }

    @action setupTable(table) {
        this.table = table;
    }

    @action reload() {
        this.load.perform();
    }

    @action setLinked(value) {
        this.linked = value;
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
        this.linked = '';
        this.connection = '';
        this.page = 1;
        this.load.perform();
    }

    @action open(row) {
        this.selected = row;
    }

    @action close() {
        this.selected = null;
    }

    /** The sheet linked, changed or unlinked its vehicle: show the row as it is now. */
    @action changed() {
        this.load.perform();
    }
}
