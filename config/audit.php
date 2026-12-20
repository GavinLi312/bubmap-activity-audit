<?php

return [

    /*
     * Where the trail is served and who may read it.
     *
     * The defaults suit a package mounted inside an existing admin panel; a
     * host app overrides them when its panel lives somewhere else.
     */
    'middleware' => ['web', 'auth'],
    'path' => 'admin/api',
    'name_prefix' => 'admin.api.',

    /*
     * The curated models, keyed by a stable alias.
     *
     * Empty by default: which records are worth a trail is a property of the
     * application, not of the trail. Each entry names its model, the
     * translation key its label reads by, and the page the record is curated
     * on (null when it has no page of its own).
     */
    'subjects' => [],

    /*
     * A list's page size: what a request that asks for nothing gets, and the
     * most a request can ask for. The grid and a record's timeline both read
     * it.
     */
    'per_page' => [
        'default' => 20,
        'max' => 100,
    ],

    /*
     * The permissions the endpoints are gated on.
     */
    'permissions' => [
        'view_any' => 'view-any-activity',
        'view' => 'view-activity',
    ],

];
