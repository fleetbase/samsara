import { module, test } from 'qunit';
import { withMeta, timeAgo, formatPosition } from '@fleetbase/samsara-engine/utils/samsara';

module('Unit | Utility | samsara', function () {
    test('rows carry the pager meta', function (assert) {
        const rows = withMeta([{ id: 'a' }], { total: 1 });
        assert.strictEqual(rows.length, 1);
        assert.deepEqual(rows.meta, { total: 1 });
    });

    test('how long ago, in short words', function (assert) {
        const now = Date.parse('2026-12-22T12:00:00Z');
        assert.strictEqual(timeAgo('2026-12-22T11:59:48Z', now, 'en'), '12 sec. ago');
        assert.strictEqual(timeAgo('2026-12-22T11:57:00Z', now, 'en'), '3 min. ago');
        assert.strictEqual(timeAgo(null, now, 'en'), null);
        assert.strictEqual(timeAgo('not a date', now, 'en'), null);
    });

    test('a position reads as latitude, longitude', function (assert) {
        assert.strictEqual(formatPosition({ lat: 37.5, lng: -122.25 }), '37.50000, -122.25000');
        assert.strictEqual(formatPosition(null), null);
    });
});
