<?php

return [

    /*
     * Where the dashboard lives. null registers no routes.
     */
    'path' => 'features',

    'middleware' => ['web'],

    /*
     * How the resolved definitions are cached. The whole table is one cache
     * entry, so a page that asks for twenty flags still costs one read.
     */
    'cache' => [
        'store' => null,   // null = the app's default store
        'key' => 'feature-flags:definitions',
        'ttl' => 3600,
    ],

    /*
     * Context keys the resolver understands. A flag can target a user or a
     * tenant; the percentage bucket is taken from whichever is present,
     * preferring the user.
     */
    'context' => [
        'user' => 'user',
        'tenant' => 'tenant',
    ],

];
