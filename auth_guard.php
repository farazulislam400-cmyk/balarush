<?php
/**
 * Central Auth, RBAC Permission & Dynamic DB Bridge for Standalone POS Tools
 * Shares CodeIgniter 3's exact `v10_session` (ci_sessions table) and `db_permissions` table.
 */
require_once __DIR__ . '/env.php';

$host     = APP_DB_HOST;
$user     = APP_DB_USER;
$password = APP_DB_PASS;
$database = APP_DB_NAME;

if (!function_exists('pos_db_connect')) {
    function pos_db_connect() {
        static $conn = null;
        if ($conn instanceof mysqli && @$conn->ping()) {
            return $conn;
        }
        $conn = @new mysqli(APP_DB_HOST, APP_DB_USER, APP_DB_PASS, APP_DB_NAME);
        if ($conn->connect_error) {
            http_response_code(503);
            die('<div style="font-family:sans-serif;padding:24px;max-width:520px;margin:40px auto;border:1px solid #dd4b39;border-top:4px solid #dd4b39;background:#fff;"><h3>Database Connection Error</h3><p>Check <code>env.php</code> credentials.</p></div>');
        }
        $conn->set_charset('utf8mb4');
        return $conn;
    }
}

if (!function_exists('pos_parse_php_session')) {
    function pos_parse_php_session($raw) {
        $result = array();
        if (!is_string($raw) || $raw === '') return $result;
        $offset = 0;
        $len = strlen($raw);
        while ($offset < $len) {
            $pos = strpos($raw, '|', $offset);
            if ($pos === false) break;
            $key = substr($raw, $offset, $pos - $offset);
            $offset = $pos + 1;
            $rest = substr($raw, $offset);
            $val = @unserialize($rest);
            if ($val === false && strpos($rest, 'b:0;') !== 0) {
                break;
            }
            $result[$key] = $val;
            $serialized = serialize($val);
            $offset += strlen($serialized);
        }
        return $result;
    }
}

if (!function_exists('pos_get_current_session')) {
    function pos_get_current_session() {
        static $sess = null;
        if ($sess !== null) return $sess;
        $sess = array();
        if (empty($_COOKIE['v10_session'])) return $sess;
        $sid = $_COOKIE['v10_session'];
        $db = pos_db_connect();
        $stmt = $db->prepare("SELECT data FROM ci_sessions WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $sid);
            $stmt->execute();
            $stmt->bind_result($blob);
            if ($stmt->fetch() && !empty($blob)) {
                $sess = pos_parse_php_session($blob);
            }
            $stmt->close();
        }

        return $sess;
    }
}

if (!function_exists('pos_get_store_info')) {
    function pos_get_store_info($store_id = null) {
        $db = pos_db_connect();
        if ($store_id) {
            $stmt = $db->prepare("SELECT * FROM db_store WHERE id = ? LIMIT 1");
            $stmt->bind_param('i', $store_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if ($row) return $row;
        }
        $res = $db->query("SELECT * FROM db_store ORDER BY id DESC LIMIT 1");
        return ($res && $res->num_rows > 0) ? $res->fetch_assoc() : array(
            'id' => 2, 'store_name' => 'POS Store', 'mobile' => '', 'email' => '', 'address' => ''
        );
    }
}

if (!function_exists('pos_has_permission')) {
    function pos_has_permission($perm_key) {
        $sess = pos_get_current_session();
        if (empty($sess['logged_in']) || empty($sess['inv_userid'])) return false;
        $role_id = isset($sess['role_id']) ? (int)$sess['role_id'] : 0;
        // Super Admin (1) and Store Admin (2) always have full access
        if ($role_id === 1 || $role_id === 2) return true;
        if (empty($perm_key)) return true;

        $db = pos_db_connect();
        $stmt = $db->prepare("SELECT 1 FROM db_permissions WHERE role_id = ? AND permissions = ? LIMIT 1");
        if (!$stmt) return false;
        $stmt->bind_param('is', $role_id, $perm_key);
        $stmt->execute();
        $stmt->store_result();
        $ok = ($stmt->num_rows > 0);
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('require_pos_permission')) {
    function require_pos_permission($perm_key = '') {
        $sess = pos_get_current_session();
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        if (empty($sess['logged_in']) || empty($sess['inv_userid'])) {
            header('Location: ' . $base . '/login');
            exit;
        }
        if (!pos_has_permission($perm_key)) {
            http_response_code(403);
            $dashUrl = htmlspecialchars($base . '/dashboard', ENT_QUOTES, 'UTF-8');
            $store = pos_get_store_info(isset($sess['store_id']) ? (int)$sess['store_id'] : null);
            $sname = htmlspecialchars($store['store_name'], ENT_QUOTES, 'UTF-8');
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Access Denied | ' . $sname . '</title>'
                . '<link rel="stylesheet" href="' . $base . '/theme/bootstrap/css/bootstrap.min.css">'
                . '<link rel="stylesheet" href="' . $base . '/theme/dist/css/AdminLTE.min.css">'
                . '</head><body style="background:#ecf0f5;padding-top:60px;">'
                . '<div class="container"><div class="row"><div class="col-md-6 col-md-offset-3">'
                . '<div class="box box-danger"><div class="box-header with-border" style="background:#06296e;color:#fff;">'
                . '<h3 class="box-title"><i class="fa fa-lock"></i> Access Denied (403)</h3></div>'
                . '<div class="box-body text-center" style="padding:30px;">'
                . '<h4 style="color:#dd4b39;font-weight:700;">এই পেজটি দেখার অনুমতি আপনার রোলে দেওয়া নেই।</h4>'
                . '<p>প্রয়োজনে অ্যাডমিনকে বলুন <b>Users &rarr; Roles List</b> থেকে এই পারমিশনটি চালু করে দিতে।</p>'
                . '<a href="' . $dashUrl . '" class="btn btn-primary" style="background:#06296e;border-color:#06296e;margin-top:10px;">Back to Dashboard</a>'
                . '</div></div></div></div></div></body></html>';
            exit;
        }

        // If loaded directly as top window (not inside AdminLTE frame), redirect to wrapped route
        if (!isset($_GET['raw']) && !isset($_GET['export']) && !isset($_GET['download'])) {
            $script = basename($_SERVER['SCRIPT_NAME']);
            $routeMap = array(
                'advsearch.php'     => 'advance_items/search',
                'adv.php'           => 'advance_items/info',
                'stockadj.php'      => 'advance_items/stockadj',
                'adv_item_info.php' => 'advance_items/item_info',
                'ledger.php'        => 'advance_items/ledger',
                'purhis.php'        => 'advance_items/purhis',
                'imr.php'           => 'advance_items/imr',
                'csr.php'           => 'advance_items/csr'
            );
            if (isset($routeMap[$script])) {
                $targetRoute = $base . '/' . $routeMap[$script];
                echo '<script>if(window.top===window.self){window.location.replace(' . json_encode($targetRoute) . ' + window.location.search);}</script>';
            }
        }

        return $sess;
    }
}
