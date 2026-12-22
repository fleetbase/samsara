import { MenuItem, ExtensionComponent } from '@fleetbase/ember-core/contracts';

const component = (name) => new ExtensionComponent('@fleetbase/samsara-engine', name);

export default {
    setupExtension(app, universe) {
        const menuService = universe.getService('universe/menu-service');

        // Samsara connects through Fleet-Ops' telematics, like every provider. Its window sits
        // beside Telematics under Connectivity: every Samsara vehicle with the Fleet-Ops vehicle
        // it is on, and Samsara's alerts.
        menuService.registerMenuItem(
            'engine:fleet-ops',
            new MenuItem({
                title: 'Samsara',
                component: component('samsara-window'),
                icon: 'satellite-dish',
                iconComponent: component('samsara-icon'),
                slug: 'samsara',
                section: 'connectivity',
                permission: 'fleet-ops list telematic',
                description: 'Samsara vehicles and alerts',
            })
        );
    },
};
