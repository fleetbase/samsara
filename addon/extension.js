import { MenuItem, ExtensionComponent } from '@fleetbase/ember-core/contracts';

const component = (name) => new ExtensionComponent('@fleetbase/samsara-engine', name);

export default {
    setupExtension(app, universe) {
        const menuService = universe.getService('universe/menu-service');
        const registryService = universe.getService('universe/registry-service');

        // Samsara connects through Fleet-Ops' telematics. Its settings page sits with
        // Fleet-Ops' settings and lists the Samsara connections and their vehicles.
        menuService.registerMenuItem(
            'engine:fleet-ops',
            new MenuItem({
                title: 'Samsara',
                component: component('samsara-settings'),
                icon: 'satellite-dish',
                iconComponent: component('samsara-icon'),
                slug: 'samsara',
                section: 'settings',
            })
        );

        // A Samsara connection's own settings, in Fleet-Ops' connection form and settings sheet.
        registryService.registerRenderableComponent('fleet-ops:component:telematic:form', component('samsara/connection-section'));
    },
};
