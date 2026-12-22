import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

export const UNMATCHED_CREATE = 'create';
export const UNMATCHED_LEAVE = 'leave';
const NAMESPACE = 'samsara/int/v1';

/**
 * A Samsara connection's own settings, shown in Fleet-Ops' telematic form and settings
 * sheet only when the connection's provider is Samsara: what happens to a Samsara vehicle
 * that matches no Fleet-Ops vehicle, and, once saved, how many are on a vehicle with a
 * button to match the others now.
 *
 * The choice lives in the connection's config (`samsara.unmatched_vehicles`), saved with
 * the connection by the sheet's own save bar.
 */
export default class SamsaraConnectionSectionComponent extends Component {
    @service fetch;
    @service notifications;
    @service intl;
    @service abilities;
    @tracked summary = null;

    constructor() {
        super(...arguments);
        if (this.isSamsara && this.isSaved) {
            this.load.perform();
        }
    }

    get isSamsara() {
        return this.args.resource?.provider === 'samsara';
    }

    get isSaved() {
        return Boolean(this.args.resource?.public_id) && !this.args.resource?.isNew;
    }

    get canUpdate() {
        return this.abilities.can('fleet-ops update telematic');
    }

    get unmatched() {
        return this.args.resource?.config?.samsara?.unmatched_vehicles === UNMATCHED_LEAVE ? UNMATCHED_LEAVE : UNMATCHED_CREATE;
    }

    get unmatchedOptions() {
        return [
            { label: this.intl.t('samsara.connection.unmatched-create'), value: UNMATCHED_CREATE },
            { label: this.intl.t('samsara.connection.unmatched-leave'), value: UNMATCHED_LEAVE },
        ];
    }

    get unmatchedSub() {
        return this.unmatched === UNMATCHED_LEAVE ? this.intl.t('samsara.connection.unmatched-leave-sub') : this.intl.t('samsara.connection.unmatched-create-sub');
    }

    get hasNotLinked() {
        return (this.summary?.not_linked ?? 0) > 0;
    }

    @action setUnmatched(value) {
        const resource = this.args.resource;
        const config = resource.config ?? {};

        // A new object, so the connection notices the change and the save bar shows.
        resource.config = { ...config, samsara: { ...(config.samsara ?? {}), unmatched_vehicles: value } };
    }

    @task *load() {
        try {
            this.summary = yield this.fetch.get(`connections/${this.args.resource.public_id}/vehicles`, {}, { namespace: NAMESPACE });
        } catch {
            this.summary = null;
        }
    }

    @task *matchNow() {
        try {
            const { result, summary } = yield this.fetch.post(`connections/${this.args.resource.public_id}/match-vehicles`, {}, { namespace: NAMESPACE });
            this.summary = summary;
            this.notifications.success(this.intl.t('samsara.connection.matched', { linked: result.linked ?? 0, created: result.created ?? 0, left: result.left ?? 0 }));
        } catch (error) {
            this.notifications.serverError(error);
        }
    }
}
