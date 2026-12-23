<?php
/**
 * Local Configuration Override Template
 * Copy this file to `config/config.local.php` to override defaults
 * without modifying tracked repository files.
 */

return [
    'app_debug'            => true,
    'db_host'              => '127.0.0.1',
    'db_port'              => 3306,
    'db_name'              => 'astha_grocery',
    'db_user'              => 'root',
    'db_pass'              => '',
    // Replace with a unique random 64-char hex string in production:
    //   php -r "echo bin2hex(random_bytes(32));"
    'jwt_secret'           => '',
    'jwt_ttl'              => 3600,
    'session_idle_timeout' => 1800,
];
