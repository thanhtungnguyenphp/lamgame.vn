<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | This value determines which of the following driver to use.
    | You can switch to a different driver at runtime.
    |
    */
    'default' => 'jenssegers',

    // except save request or route names
    // T-005: disabled on lamgame. It only logged native Bagisto pages (1-5 rows/day, mostly /root), stored IP,
    // headers and cookies, and is replaced by funnel_events + the weekly report. Restore ['login', 'register'] to re-enable.
    'except' => ['*'],

    // name of the table which visit records should save in
    'table_name' => 'visits',

    /*
    |--------------------------------------------------------------------------
    | List of Drivers
    |--------------------------------------------------------------------------
    |
    | This is the array of Classes that maps to Drivers above.
    | You can create your own driver if you like and add the
    | config in the drivers array and the class to use for
    | here with the same name. You will have to implement
    | Shetabit\Visitor\Contracts\UserAgentParser in your driver.
    |
    */
    'drivers' => [
        'jenssegers' => \Shetabit\Visitor\Drivers\JenssegersAgent::class,
        'UAParser'   => \Shetabit\Visitor\Drivers\UAParser::class,
    ],
];
