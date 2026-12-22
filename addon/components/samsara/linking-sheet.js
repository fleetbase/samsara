import Component from '@glimmer/component';
import { inject as service } from '@ember/service';
import { task } from 'ember-concurrency';
import { NAMESPACE } from '../../utils/samsara';

/**
 * Linking: for each Samsara connection, what happens to a Samsara vehicle no Fleet-Ops vehicle
 * matches by VIN or plate (a vehicle is created, or it stays not linked), and matching now.
 */
export default class SamsaraLinkingSheetComponent extends Component {
    @service fetch;
    @service notifications;
    @service abilities;
    @service intl;

    get canChange() {
        return this.abilities.can('fleet-ops update telematic');
    }

    get options() {
        return [
            { value: 'create', label: this.intl.t('samsara.linking.create'), help: this.intl.t('samsara.linking.create-help') },
            { value: 'leave', label: this.intl.t('samsara.linking.leave'), help: this.intl.t('samsara.linking.leave-help') },
        ];
    }

    @task *setPolicy(connection, value) {
        if (connection.unmatched_vehicles === value) {
            return;
        }
        try {
            const response = yield this.fetch.put(`connections/${connection.id}/linking`, { unmatched_vehicles: value }, { namespace: NAMESPACE });
            this.args.onChange?.(response.connection);
            this.notifications.success(this.intl.t('samsara.linking.saved', { name: connection.name }));
        } catch (error) {
            this.notifications.serverError(error);
        }
    }

    @task *match(connection) {
        try {
            const { result, connection: updated } = yield this.fetch.post(`connections/${connection.id}/match-vehicles`, {}, { namespace: NAMESPACE });
            this.args.onChange?.(updated, { matched: true });
            this.notifications.success(this.intl.t('samsara.vehicles.match-done', { linked: result?.linked ?? 0, created: result?.created ?? 0, left: result?.left ?? 0 }));
        } catch (error) {
            this.notifications.serverError(error);
        }
    }
}
