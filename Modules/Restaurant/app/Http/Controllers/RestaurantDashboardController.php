<?php

namespace Modules\Restaurant\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class RestaurantDashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Restaurant::Dashboard/Index', [
            'module' => [
                'identifier' => config('restaurant.identifier', 'restaurant'),
                'name' => config('restaurant.name', 'Restaurant POS'),
                'version' => config('restaurant.version', '1.0.0'),
                'currency' => config('restaurant.currency', 'GBP'),
                'displayLocale' => config('restaurant.display_locale', 'en-GB'),
                'scheduleTimezone' => config('restaurant.schedule_timezone', 'Europe/London'),
                'storageTimezone' => config('restaurant.storage_timezone', 'UTC'),
            ],
            'status' => 'initial_setup',
        ]);
    }
}
