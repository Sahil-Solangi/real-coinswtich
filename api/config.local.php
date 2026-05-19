<?php
/** Local overrides — do not commit secrets in production */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'coinswitch_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

/** Admin panel login (http://localhost/coinswitch-react/admin/) */
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');
