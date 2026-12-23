import Component from '@glimmer/component';
import { action } from '@ember/object';

export default class SamsaraCellNameComponent extends Component {
    @action open(event) {
        event?.stopPropagation?.();
        this.args.column?.action?.(this.args.row);
    }
}
