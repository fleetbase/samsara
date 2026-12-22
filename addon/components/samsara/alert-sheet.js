import Component from '@glimmer/component';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { TELEMATIC_ROUTE, VEHICLE_ROUTE, timeAgo, formatPosition } from '../../utils/samsara';

/** One Samsara alert: what, where and when, the vehicle, and the incident in Samsara. */
export default class SamsaraAlertSheetComponent extends Component {
    @service hostRouter;

    get when() {
        return timeAgo(this.args.alert.occurred_at);
    }

    get at() {
        const value = this.args.alert.occurred_at;
        return value ? new Date(value).toLocaleString() : null;
    }

    get position() {
        return formatPosition(this.args.alert.position);
    }

    @action openVehicle() {
        const id = this.args.alert.vehicle?.id;
        return id ? this.hostRouter.transitionTo(VEHICLE_ROUTE, id) : null;
    }

    @action openConnection() {
        const id = this.args.alert.connection?.id;
        return id ? this.hostRouter.transitionTo(TELEMATIC_ROUTE, id) : null;
    }
}
