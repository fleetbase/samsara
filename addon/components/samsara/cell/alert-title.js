import Component from '@glimmer/component';
import { action } from '@ember/object';

export default class SamsaraCellAlertTitleComponent extends Component {
    @action open(event) {
        event?.stopPropagation?.();
        this.args.column?.action?.(this.args.row);
    }
}
