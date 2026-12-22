import Component from '@glimmer/component';
import { tracked } from '@glimmer/tracking';
import { inject as service } from '@ember/service';
import { action } from '@ember/object';
import { task } from 'ember-concurrency';

const TELEMATICS_ROUTE = 'console.fleet-ops.connectivity.telematics.index';
const NAMESPACE = 'samsara/int/v1';

/** How each telematic status reads in a connection's tag. */
const STATUS_TONES = {
    connected: 'is-success',
    active: 'is-success',
    synchronizing: 'is-info',
    error: 'is-warning',
    degraded: 'is-warning',
    disconnected: 'is-warning',
};

/**
 * Fleet-Ops › Settings › Samsara.
 *
 * Lists the organization's Samsara connections (Fleet-Ops telematics whose provider is
 * Samsara), each with how many of its vehicles are on a Fleet-Ops vehicle, what it does with
 * vehicles it cannot match, and its webhook URL. Connections are created, tested, synced and
 * changed in Fleet-Ops' telematics sheet; this page opens it.
 */
export default class SamsaraSettingsComponent extends Component {
    @service fetch;
    @service store;
    @service hostRouter;
    @service notifications;
    @service abilities;
    @service intl;
    @tracked provider = null;
    @tracked connections = [];
    @tracked summaries = {};
    @tracked error = null;

    constructor() {
        super(...arguments);
        this.load.perform();
    }

    get canList() {
        return this.abilities.can('fleet-ops list telematic');
    }

    get canCreate() {
        return this.abilities.can('fleet-ops create telematic');
    }

    get description() {
        return this.provider?.description ?? this.intl.t('samsara.settings.description-fallback');
    }

    get credentialFields() {
        return this.provider?.required_fields ?? [];
    }

    get webhookUrl() {
        return this.provider?.webhook_url ?? null;
    }

    get webhookSub() {
        return this.connections.length ? this.intl.t('samsara.settings.webhook-url-sub') : this.intl.t('samsara.settings.webhook-url-sub-short');
    }

    get rows() {
        return this.connections.map((telematic) => {
            const summary = this.summaries[telematic.public_id] ?? null;
            const unmatched = telematic.config?.samsara?.unmatched_vehicles === 'leave' ? 'leave' : 'create';

            return {
                telematic,
                id: telematic.public_id,
                name: telematic.name || telematic.public_id,
                status: telematic.status ?? 'initialized',
                statusTone: STATUS_TONES[telematic.status] ?? '',
                linked: summary ? `${summary.linked} / ${summary.devices}` : '—',
                hasNotLinked: (summary?.not_linked ?? 0) > 0,
                unmatched: this.intl.t(unmatched === 'leave' ? 'samsara.settings.unmatched-leave' : 'samsara.settings.unmatched-create'),
                webhookUrl: this.connectionWebhookUrl(telematic),
            };
        });
    }

    /** The webhook URL for one connection: the provider's URL with the connection's ID, so Fleet-Ops matches each delivery to it. */
    connectionWebhookUrl(telematic) {
        const url = this.webhookUrl;
        const id = telematic?.public_id;

        if (!url || !id) {
            return null;
        }

        return `${url}${url.includes('?') ? '&' : '?'}telematic=${id}`;
    }

    @task *load() {
        try {
            const [provider, connections, summaries] = yield Promise.all([
                this.fetch.get('provider', {}, { namespace: NAMESPACE }),
                this.canList ? this.store.query('telematic', { provider: 'samsara', sort: '-created_at' }) : [],
                this.canList ? this.fetch.get('connections', {}, { namespace: NAMESPACE }).catch(() => ({ connections: {} })) : { connections: {} },
            ]);

            this.provider = provider;
            this.connections = connections?.toArray?.() ?? Array.from(connections ?? []);
            this.summaries = summaries?.connections ?? {};
            this.error = null;
        } catch (error) {
            this.error = error?.message ?? this.intl.t('samsara.settings.load-error');
        }
    }

    @action connect() {
        return this.hostRouter.transitionTo(`${TELEMATICS_ROUTE}.new`, { queryParams: { setupProvider: 'samsara' } });
    }

    @action open(row) {
        return this.hostRouter.transitionTo(`${TELEMATICS_ROUTE}.details`, row.id);
    }

    @action async copy(value, event) {
        event?.stopPropagation?.();

        try {
            await navigator.clipboard.writeText(value);
            this.notifications.success(this.intl.t('samsara.settings.copied'));
        } catch {
            this.notifications.error(this.intl.t('samsara.settings.copy-failed'));
        }
    }
}
