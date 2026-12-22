<?php

return [

    /*
     * Where the screen is, and who may open it. Everything in "middleware" is checked again on every action.
     * Run `php artisan route:clear` after a change when routes are cached.
     */
    'route' => [
        'prefix' => 'siteinel',
        'as' => 'siteinel-guard-ui.',
        'middleware' => ['web', 'auth', 'role:admin'],
    ],

    /*
     * The screen: plain markup, or a view of the host in its own design. The README lists what it gets.
     */
    'view' => 'siteinel-guard-ui::livewire.dashboard',

    /*
     * The layout view around the screen. Null takes the one Livewire is set up with.
     */
    'layout' => null,

    /*
     * Passed to the layout, such as breadcrumbs.
     */
    'layout_data' => [],

    /*
     * Never check the screen itself, so that its owner cannot be locked out. With false it is protected like
     * any other page; SITEINEL_ENABLED=false in .env is the way back in then.
     */
    'leave_alone' => true,

];
