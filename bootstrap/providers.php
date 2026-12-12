<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Modules\Business\Providers\BusinessServiceProvider;
use Modules\Restaurant\Providers\RestaurantServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    BusinessServiceProvider::class,
    RestaurantServiceProvider::class,
];
