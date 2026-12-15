<?php

/*
 *---------------------------------------------------------------
 * APPLICATION ENVIRONMENT
 *---------------------------------------------------------------
 */
/*############################INSTALL#########################*/
// ... (install code remains the same) ...
/*############################INSTALL END#########################*/

/*############################REAL#########################*/
define('ENVIRONMENT', isset($_SERVER['CI_ENV']) ? $_SERVER['CI_ENV'] : 'production');
/*############################REAL END#########################*/


if(!file_exists(".htaccess")){
    fopen(".htaccess", "w");
    copy("uploads/htaccess_file/.htaccess", ".htaccess");
}

/*
 *---------------------------------------------------------------
 * CENTRAL ENVIRONMENT CONFIGURATION
 *---------------------------------------------------------------
 */
require_once __DIR__ . '/env.php';

if (function_exists('mysqli_report') && defined('MYSQLI_REPORT_OFF')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}


/*
 *---------------------------------------------------------------
 * ERROR REPORTING
 *---------------------------------------------------------------
 */
switch (ENVIRONMENT)
{
    case 'development':
        error_reporting(-1);
        ini_set('display_errors', 1);
    break;

    case 'testing':
    case 'production':
        ini_set('display_errors', 0);
        if (version_compare(PHP_VERSION, '5.3', '>='))
        {
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
        }
        else
        {
            error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_USER_NOTICE);
        }
    break;

    default:
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'The application environment is not set correctly.';
        exit(1); // EXIT_ERROR
}

/*
 *---------------------------------------------------------------
 * SYSTEM DIRECTORY NAME
 *---------------------------------------------------------------
 */
    $system_path = 'system';

/*
 *---------------------------------------------------------------
 * IMPORTANT: DEFINE BASEPATH EARLY FOR DATABASE CHECK
 *---------------------------------------------------------------
 *
 * We resolve and define the BASEPATH constant here, at the top,
 * so that our database check can successfully include the
 * application/config/database.php file, which requires BASEPATH to be set.
 */

    // Set the current directory correctly for CLI requests
    if (defined('STDIN'))
    {
        chdir(dirname(__FILE__));
    }

    if (($_temp = realpath($system_path)) !== FALSE)
    {
        $system_path = $_temp.DIRECTORY_SEPARATOR;
    }
    else
    {
        // Ensure there's a trailing slash
        $system_path = strtr(
            rtrim($system_path, '/\\'),
            '/\\',
            DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
        ).DIRECTORY_SEPARATOR;
    }

    // Is the system path correct?
    if ( ! is_dir($system_path))
    {
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'Your system folder path does not appear to be set correctly. Please open the following file and correct this: '.pathinfo(__FILE__, PATHINFO_BASENAME);
        exit(3); // EXIT_CONFIG
    }

    // Define BASEPATH now. This allows the database.php file to be included.
    define('BASEPATH', $system_path);

/*
 *---------------------------------------------------------------
 * CUSTOM DATABASE PRE-FLIGHT CHECK
 *---------------------------------------------------------------
 *
 * Now that BASEPATH is defined, we can safely include the config file.
 */
try {
    // Include the database configuration file.
    if (file_exists('application/config/database.php')) {
        include('application/config/database.php');
    } else {
        throw new Exception('Database configuration file not found.');
    }

    // Check if the default database group is configured.
    if (empty($db) || empty($db['default'])) {
        throw new Exception('Default database configuration is missing.');
    }

    $db_creds = $db['default'];

    // Dynamic database pre-flight check (works with any store name configured in Settings -> Store)
    $pdo = new PDO(
        "mysql:host={$db_creds['hostname']};dbname={$db_creds['database']};charset=utf8mb4",
        $db_creds['username'],
        $db_creds['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT 1 FROM `db_store` LIMIT 1");
    if (!$stmt || !$stmt->fetch()) {
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'Store configuration missing in database. Please import the SQL database.';
        exit(1);
    }

    $pdo = null;

} catch (Exception $e) {
    // If anything goes wrong, stop the application.
    header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
    echo 'The application cannot start due to a critical configuration or database error.';
    // For debugging, you can log the actual error message:
    // error_log($e->getMessage());
    exit(1); // EXIT_ERROR
}


/*
 *---------------------------------------------------------------
 * APPLICATION DIRECTORY NAME
 *---------------------------------------------------------------
 */
    $application_folder = 'application';

/*
 *---------------------------------------------------------------
 * VIEW DIRECTORY NAME
 *---------------------------------------------------------------
 */
    $view_folder = '';

// --------------------------------------------------------------------
// END OF USER CONFIGURABLE SETTINGS.  DO NOT EDIT BELOW THIS LINE
// --------------------------------------------------------------------

/*
 * -------------------------------------------------------------------
 *  Now that we know the path, set the main path constants
 * -------------------------------------------------------------------
 */
    // The name of THIS file
    define('SELF', pathinfo(__FILE__, PATHINFO_BASENAME));

    // Path to the front controller (this file) directory
    define('FCPATH', dirname(__FILE__).DIRECTORY_SEPARATOR);

    // Name of the "system" directory
    define('SYSDIR', basename(BASEPATH));

    define('EXT', '.php'); //for zend framework barcode library. 13-12-2018 by aslarali

    if (is_dir($application_folder))
    {
        if (($_temp = realpath($application_folder)) !== FALSE)
        {
            $application_folder = $_temp;
        }
        else
        {
            $application_folder = strtr(
                rtrim($application_folder, '/\\'),
                '/\\',
                DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
            );
        }
    }
    elseif (is_dir(BASEPATH.$application_folder.DIRECTORY_SEPARATOR))
    {
        $application_folder = BASEPATH.strtr(
            trim($application_folder, '/\\'),
            '/\\',
            DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
        );
    }
    else
    {
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'Your application folder path does not appear to be set correctly. Please open the following file and correct this: '.SELF;
        exit(3); // EXIT_CONFIG
    }

    define('APPPATH', $application_folder.DIRECTORY_SEPARATOR);

    if ( ! isset($view_folder[0]) && is_dir(APPPATH.'views'.DIRECTORY_SEPARATOR))
    {
        $view_folder = APPPATH.'views';
    }
    elseif (is_dir($view_folder))
    {
        if (($_temp = realpath($view_folder)) !== FALSE)
        {
            $view_folder = $_temp;
        }
        else
        {
            $view_folder = strtr(
                rtrim($view_folder, '/\\'),
                '/\\',
                DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
            );
        }
    }
    elseif (is_dir(APPPATH.$view_folder.DIRECTORY_SEPARATOR))
    {
        $view_folder = APPPATH.strtr(
            trim($view_folder, '/\\'),
            '/\\',
            DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
        );
    }
    else
    {
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'Your view folder path does not appear to be set correctly. Please open the following file and correct this: '.SELF;
        exit(3); // EXIT_CONFIG
    }

    define('VIEWPATH', $view_folder.DIRECTORY_SEPARATOR);

/*
 * --------------------------------------------------------------------
 * LOAD THE BOOTSTRAP FILE
 * --------------------------------------------------------------------
 */
require_once BASEPATH.'core/CodeIgniter.php';