<?php

return [
    'url'     => env('ZHYLON_BADGES_URL', 'https://badges.zhyloncontent.net'),
    'key'     => env('ZHYLON_BADGES_KEY'),
    'timeout' => env('ZHYLON_BADGES_TIMEOUT', 5),

    /*
     * The package adds one `badges:push --frequency=…` entry to your scheduler for
     * each frequency used below. `on_one_server` needs a cache store with locks
     * that all of your servers share.
     */
    'schedule' => [
        'enabled'       => env('ZHYLON_BADGES_SCHEDULE', true),
        'on_one_server' => false,
    ],

    /*
     * Keyed by slug. Each badge has exactly one of these sources:
     *
     * - `source`: an Eloquent model (counts its records, optionally limited by the local
     *   scope in `scope`) or a class that implements Zhylon\BadgesLaravel\BadgeSource
     * - `value`: a fixed number
     * - `text`: a fixed text
     *
     * `label` and `color` are optional. `frequency` is one of everyFiveMinutes, everyFifteenMinutes,
     * everyThirtyMinutes, hourly, daily (default) and weekly.
     */
    'badges' => [
        // 'zh-users' => [
        //     'label'     => 'Zhylon Users',
        //     'color'     => 'blue',
        //     'source'    => \App\Models\User::class,
        //     'scope'     => 'verified',
        //     'frequency' => 'daily',
        // ],
        // 'cap-status' => [
        //     'label'     => 'status',
        //     'color'     => 'orange',
        //     'text'      => env('BADGE_STATUS', 'beta'),
        //     'frequency' => 'daily',
        // ],
    ],
];
