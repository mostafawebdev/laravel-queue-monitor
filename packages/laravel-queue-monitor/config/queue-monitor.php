<?php

return [

    /*
     * Where the dashboard lives. Set to null to register no routes at all and
     * use the package purely as a recorder.
     */
    'path' => 'queue-monitor',

    /*
     * Routes are wrapped in this middleware group. Put your auth middleware
     * here before this is exposed anywhere but a local machine.
     */
    'middleware' => ['web'],

    /*
     * How long a failure record is kept by `queue-monitor:prune`.
     */
    'retention_days' => 30,

    /*
     * Rows shown per page on the dashboard.
     */
    'per_page' => 15,

    /*
     * Alerting hook. When the same job class fails `after_failures` times
     * inside `within_minutes`, the bound AlertChannel is called once for that
     * burst. Bind your own implementation of the contract to send a Slack
     * message, an email, a PagerDuty event, or whatever you already run.
     */
    'alerts' => [
        'enabled' => true,
        'after_failures' => 3,
        'within_minutes' => 15,
    ],

];
