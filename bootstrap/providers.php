<?php

use App\Providers\AppServiceProvider;
use App\Providers\PanelServiceProvider;
use App\Providers\SiteServiceProvider;

return [
    SiteServiceProvider::class,
    AppServiceProvider::class,
    PanelServiceProvider::class,
];
