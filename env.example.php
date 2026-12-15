<?php
/**
 * Copy this file to env.php and fill in your cPanel MySQL (phpMyAdmin) credentials.
 */

if (!defined('APP_DB_HOST')) define('APP_DB_HOST', 'localhost');
if (!defined('APP_DB_USER')) define('APP_DB_USER', 'cpaneluser_dbuser');
if (!defined('APP_DB_PASS')) define('APP_DB_PASS', 'YOUR_DB_PASSWORD');
if (!defined('APP_DB_NAME')) define('APP_DB_NAME', 'cpaneluser_dbname');

if (!defined('APP_ENV'))      define('APP_ENV', 'production');
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', 'Asia/Dhaka');

@date_default_timezone_set(APP_TIMEZONE);
