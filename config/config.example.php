<?php
// Copy this file to config.php and fill in your own values.
// config.php is listed in .gitignore so secrets never reach GitHub (SR11 / P4).
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'parceltrack_db',
    'db_user' => 'root',        // Laragon default; use a dedicated low-privilege user when deployed
    'db_pass' => '',            // Laragon default is empty
    'app_debug' => false,       // never true on a public server – shows technical errors
    'cookie_secure' => false,   // set true once the site runs on HTTPS
];
