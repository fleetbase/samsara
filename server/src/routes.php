<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Samsara routes
|--------------------------------------------------------------------------
|
| Samsara connections live in Fleet-Ops telematics, with its routes. The extension adds the
| vehicle summary and matching of a connection, and keeps the webhook URL it gave out before.
*/
Route::prefix(config('samsara.api.routing.prefix', 'samsara'))->namespace('Fleetbase\Samsara\Http\Controllers')->group(
    function ($router) {
        $router->prefix(config('samsara.api.routing.internal_prefix', 'int'))->group(
            function ($router) {
                $router->group(
                    ['prefix' => 'v1', 'middleware' => ['fleetbase.protected']],
                    function ($router) {
                        $router->get('provider', 'SamsaraTelematicController@provider');
                        $router->get('connections', 'SamsaraTelematicController@connections');
                        $router->get('connections/{id}/vehicles', 'SamsaraTelematicController@summary');
                        $router->post('connections/{id}/match-vehicles', 'SamsaraTelematicController@matchVehicles');
                    }
                );
            }
        );

        // Before 0.2: one URL per company. Samsara dashboards still call it.
        $router->post('webhook/{companyId}', 'LegacyWebhookController@handle')->name('samsara.webhook');
    }
);
