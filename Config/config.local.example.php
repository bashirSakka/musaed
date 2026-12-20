<?php
// Copy to config.local.php on the server and fill in the database details.
return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'CHANGE_ME',
    'DB_USER' => 'CHANGE_ME',
    'DB_PASS' => 'CHANGE_ME',
    // true: read-only public demo, only with the made-up data in database/demo.sql
    // false: normal use with real data
    'DEMO_MODE' => true,
];
