import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';
import { NAMESPACE, TELEMATIC_ROUTE, VEHICLE_ROUTE, timeAgo, formatPosition } from '../../utils/samsara';

/**
 * A Samsara vehicle's sheet: the Fleet-Ops vehicle it is on (link, change, unlink by hand
 * through Fleet-Ops' own device attach), its last position, recent alerts and Samsara's details.
 */
export default class SamsaraVehicleSheetComponent extends Component {
    @service fetch;
    @service hostRouter;
    @service notifications;
    @service modalsManager;
    @service abilities;
    @service intl;
    @tracked vehicle = this.args.row;
    @tracked alerts = [];
    @tracked suggestion = null;
    @tracked picking = false;
    @tracked picked = null;

    constructor() {
        super(...arguments);
        this.load.perform();
    }

    get canLink() {
        return this.abilities.can('fleet-ops update device');
    }

    get canCreate() {
        return this.abilities.can('fleet-ops create vehicle') && this.abilities.can('fleet-ops update telematic');
    }

    get lastSeen() {
        return timeAgo(this.vehicle.last_seen_at);
    }

    get position() {
        return formatPosition(this.vehicle.position);
    }

    get details() {
        const v = this.vehicle;
        return [
            ['samsara-id', v.samsara_id],
            ['vin', v.vin],
            ['plate', v.plate],
            ['make', v.make],
            ['model', v.model],
            ['year', v.year],
            ['serial', v.serial],
        ].filter(([, value]) => value);
    }

    get alertRows() {
        const now = Date.now();
        return this.alerts.map((alert) => ({ ...alert, when: timeAgo(alert.occurred_at, now) }));
    }

    @task({ restartable: true }) *load() {
        try {
            const { vehicle, alerts, suggestion } = yield this.fetch.get(`vehicles/${this.args.row.id}`, {}, { namespace: NAMESPACE });
            this.vehicle = vehicle;
            this.alerts = alerts ?? [];
            this.suggestion = suggestion;
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *link(vehicleId) {
        if (!vehicleId) {
            return;
        }
        try {
            if (this.vehicle.linked) {
                yield this.fetch.post(`devices/${this.vehicle.uuid}/detach`);
            }
            yield this.fetch.post(`devices/${this.vehicle.uuid}/attach`, { vehicle: vehicleId });
            this.notifications.success(this.intl.t('samsara.sheet.linked'));
            this.picking = false;
            this.picked = null;
            yield this.load.perform();
            this.args.onChange?.();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *create() {
        try {
            const { result } = yield this.fetch.post('vehicles/match', { ids: [this.vehicle.id], create: true }, { namespace: NAMESPACE });
            if (result?.linked || result?.created) {
                this.notifications.success(this.intl.t(result.created ? 'samsara.sheet.created' : 'samsara.sheet.linked'));
            } else {
                this.notifications.info(this.intl.t('samsara.sheet.not-created'));
            }
            yield this.load.perform();
            this.args.onChange?.();
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @action unlink() {
        const name = this.vehicle.name;
        const vehicleName = this.vehicle.vehicle?.name ?? this.vehicle.attached_to;
        this.modalsManager.confirm({
            title: this.intl.t('samsara.sheet.unlink-title', { name }),
            body: this.intl.t('samsara.sheet.unlink-body', { name, vehicle: vehicleName }),
            acceptButtonText: this.intl.t('samsara.sheet.unlink'),
            confirm: async (modal) => {
                modal.startLoading();
                try {
                    await this.fetch.post(`devices/${this.vehicle.uuid}/detach`);
                    this.notifications.success(this.intl.t('samsara.sheet.unlinked'));
                    modal.done();
                    await this.load.perform();
                    this.args.onChange?.();
                } catch (error) {
                    this.notifications.serverError(error);
                    modal.stopLoading();
                }
            },
        });
    }

    @action startPicking() {
        this.picking = true;
    }

    @action stopPicking() {
        this.picking = false;
        this.picked = null;
    }

    @action pick(vehicle) {
        this.picked = vehicle;
    }

    @action openVehicle() {
        const id = this.vehicle.vehicle?.id;
        return id ? this.hostRouter.transitionTo(VEHICLE_ROUTE, id) : null;
    }

    @action openConnection() {
        const id = this.vehicle.connection?.id;
        return id ? this.hostRouter.transitionTo(TELEMATIC_ROUTE, id) : null;
    }
}
