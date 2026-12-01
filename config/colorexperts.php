<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Front navbar version
    |--------------------------------------------------------------------------
    |
    | "legacy" keeps the current utility-bar + site-header partials.
    | "v2" will switch to the parallel <x-navbar> component (Slice 3+).
    | Default stays legacy until Slice 4 is approved.
    |
    */

    'navbar' => [
        'version' => env('NAVBAR_VERSION', 'legacy'),
    ],

];
