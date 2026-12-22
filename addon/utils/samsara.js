import { ExtensionComponent } from '@fleetbase/ember-core/contracts';

/** Where the Samsara window's endpoints live. */
export const NAMESPACE = 'samsara/int/v1';

export const TELEMATICS_ROUTE = 'console.fleet-ops.connectivity.telematics.index';
export const TELEMATIC_ROUTE = 'console.fleet-ops.connectivity.telematics.index.details';
export const VEHICLE_ROUTE = 'console.fleet-ops.management.vehicles.index.details';

/**
 * A table cell of Samsara's. Fleet-Ops' tables render it, so a plain name would resolve in
 * Fleet-Ops' engine: an engine component makes ember-ui load it from Samsara's.
 */
export function cell(name) {
    return new ExtensionComponent('@fleetbase/samsara-engine', `samsara/cell/${name}`);
}

/** Query params without the empty ones: the fetch service would send them as "undefined". */
export function compact(params = {}) {
    return Object.fromEntries(Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== ''));
}

/** Rows from a list endpoint, with the pager's `meta` on the array as Fleet-Ops' tables expect. */
export function withMeta(rows = [], meta = {}) {
    const list = [...rows];
    list.meta = meta;
    return list;
}

/** "12 s ago", "3 min ago", "2 days ago": how long ago an ISO time was, in the user's locale. */
export function timeAgo(value, now = Date.now(), locale = undefined) {
    if (!value) {
        return null;
    }
    const time = new Date(value).getTime();
    if (Number.isNaN(time)) {
        return null;
    }
    const seconds = Math.round((time - now) / 1000);
    const steps = [
        ['second', 60],
        ['minute', 60],
        ['hour', 24],
        ['day', 30],
        ['month', 12],
        ['year', Infinity],
    ];
    const format = new Intl.RelativeTimeFormat(locale, { numeric: 'auto', style: 'short' });
    let amount = seconds;
    for (const [unit, size] of steps) {
        if (Math.abs(amount) < size) {
            return format.format(Math.round(amount), unit);
        }
        amount /= size;
    }
    return null;
}

/** A position as "37.7749, -122.4194". */
export function formatPosition(position) {
    if (!position) {
        return null;
    }
    return `${Number(position.lat).toFixed(5)}, ${Number(position.lng).toFixed(5)}`;
}
