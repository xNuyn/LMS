<?php

use App\Providers\AppServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;
use Modules\LMS\Providers\LmsServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    LmsServiceProvider::class,
];
