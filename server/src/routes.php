<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Samsara routes
|--------------------------------------------------------------------------
|
| Samsara connections live in Fleet-Ops telematics, with its routes. These serve the console's
| Samsara window (vehicles, alerts, linking) and keep the webhook URL the extension gave out
| before 0.2.
*/
Route::prefix(config('samsara.api.routing.prefix', 'samsara'))->namespace('Fleetbase\Samsara\Http\Controllers')->group(
    function ($router) {
        $router->prefix(config('samsara.api.routing.internal_prefix', 'int'))->group(
            function ($router) {
                $router->group(
                    ['prefix' => 'v1', 'middleware' => ['fleetbase.protected']],
                    function ($router) {
                        $router->get('provider', 'ConnectionController@provider');
                        $router->get('connections', 'ConnectionController@index');
                        $router->put('connections/{id}/linking', 'ConnectionController@linking');
                        $router->post('connections/{id}/match-vehicles', 'ConnectionController@match');
                        $router->get('vehicles', 'VehicleController@index');
                        $router->post('vehicles/match', 'VehicleController@match');
                        $router->get('vehicles/{id}', 'VehicleController@show');
                        $router->get('alerts', 'AlertController@index');
                    }
                );
            }
        );

        // Before 0.2: one URL per company. Samsara dashboards still call it.
        $router->post('webhook/{companyId}', 'LegacyWebhookController@handle')->name('samsara.webhook');
    }
);
