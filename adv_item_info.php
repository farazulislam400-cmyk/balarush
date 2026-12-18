<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_item_info_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Database connection
$host = APP_DB_HOST;
$user = APP_DB_USER;
$password = APP_DB_PASS;
$database = APP_DB_NAME;

if (function_exists('mysqli_report') && defined('MYSQLI_REPORT_OFF')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}
if (defined('APP_ENV') && APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', 0);
}

if (!function_exists('h')) {
    function h($val) {
        return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$store_id = isset($__pos_store['id']) ? (int)$__pos_store['id'] : (isset($__pos_sess['store_id']) ? (int)$__pos_sess['store_id'] : 0);

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// First, let's check the actual column names in the table
$columnCheck = $conn->query("SHOW COLUMNS FROM db_items");
$actualColumns = [];
if ($columnCheck) {
    while ($row = $columnCheck->fetch_assoc()) {
        $actualColumns[] = $row['Field'];
    }
}

// Handle search, filter, and edit actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$search_term = trim((string)($_GET['search_term'] ?? ''));
$filters = $_GET['filters'] ?? [];

// Pagination settings
$per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 50;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// Determine the actual column name for SKU
$skuColumn = in_array('sku_hsn', $actualColumns) ? 'sku_hsn' : (in_array('sku hsn', $actualColumns) ? '`sku hsn`' : 'sku');

// Process edit submission (supports full Add-Item fields + MRP)
if ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['id']) || isset($_POST['item_code']))) {
    $item_id        = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $orig_item_code = trim((string)($_POST['orig_item_code'] ?? $_POST['item_code'] ?? ''));
    $new_item_code  = trim((string)($_POST['item_code'] ?? $orig_item_code));

    $to_nullable_int = function($v) {
        $s = trim((string)($v ?? ''));
        return ($s === '' || !is_numeric($s)) ? null : (int)$s;
    };
    $to_decimal = function($v, $default = 0.0) {
        $s = str_replace(array(',', ' '), '', trim((string)($v ?? '')));
        return ($s === '' || !is_numeric($s)) ? $default : (float)$s;
    };

    $fieldValues = array(
        'item_code'         => $new_item_code,
        'item_name'         => trim((string)($_POST['item_name'] ?? '')),
        'brand_id'          => $to_nullable_int($_POST['brand_id'] ?? null),
        'category_id'       => $to_nullable_int($_POST['category_id'] ?? null),
        'segment_id'        => $to_nullable_int($_POST['segment_id'] ?? null),
        'item_group'        => trim((string)($_POST['item_group'] ?? 'Single')) ?: 'Single',
        'unit_id'           => $to_nullable_int($_POST['unit_id'] ?? null),
        'sku'               => trim((string)($_POST['sku'] ?? $_POST['sku_hsn'] ?? '')),
        'hsn'               => trim((string)($_POST['hsn'] ?? '')),
        'custom_barcode'    => trim((string)($_POST['custom_barcode'] ?? '')),
        'alert_qty'         => $to_nullable_int($_POST['alert_qty'] ?? 0) ?? 0,
        'seller_points'     => $to_decimal($_POST['seller_points'] ?? 0),
        'description'       => trim((string)($_POST['description'] ?? '')),
        'item_for'          => trim((string)($_POST['item_for'] ?? '')),
        'model_description' => trim((string)($_POST['model_description'] ?? '')),
        'item_description'  => trim((string)($_POST['item_description'] ?? '')),
        'part_description'  => trim((string)($_POST['part_description'] ?? '')),
        'size'              => trim((string)($_POST['size'] ?? '')),
        'teeth'             => trim((string)($_POST['teeth'] ?? '')),
        'discount_type'     => trim((string)($_POST['discount_type'] ?? 'Percentage')) ?: 'Percentage',
        'discount'          => $to_decimal($_POST['discount'] ?? 0),
        'price'             => $to_decimal($_POST['price'] ?? 0),
        'tax_id'            => $to_nullable_int($_POST['tax_id'] ?? null),
        'tax_type'          => trim((string)($_POST['tax_type'] ?? 'Exclusive')) ?: 'Exclusive',
        'purchase_price'    => $to_decimal($_POST['purchase_price'] ?? 0),
        'profit_margin'     => $to_decimal($_POST['profit_margin'] ?? 0),
        'sales_price'       => $to_decimal($_POST['sales_price'] ?? 0),
        'mrp'               => $to_decimal($_POST['mrp'] ?? 0),
    );

    if ($skuColumn === 'sku_hsn' && in_array('sku_hsn', $actualColumns)) {
        $fieldValues['sku_hsn'] = $fieldValues['sku'];
    }

    $setParts = array();
    $bindTypes = '';
    $bindParams = array();

    $intCols = array('brand_id', 'category_id', 'segment_id', 'unit_id', 'alert_qty', 'tax_id');
    $dblCols = array('seller_points', 'discount', 'price', 'purchase_price', 'profit_margin', 'sales_price', 'mrp');

    foreach ($fieldValues as $col => $val) {
        if (!in_array($col, $actualColumns)) {
            continue;
        }
        $setParts[] = "`$col` = ?";
        if ($val === null) {
            $bindTypes .= 's';
            $bindParams[] = null;
        } elseif (in_array($col, $intCols)) {
            $bindTypes .= 'i';
            $bindParams[] = (int)$val;
        } elseif (in_array($col, $dblCols)) {
            $bindTypes .= 'd';
            $bindParams[] = (float)$val;
        } else {
            $bindTypes .= 's';
            $bindParams[] = (string)$val;
        }
    }

    $ok = false;
    $err = '';
    if ($fieldValues['item_name'] === '') {
        $err = 'Item Name is required.';
    } elseif (!empty($setParts)) {
        if ($item_id > 0 && in_array('id', $actualColumns)) {
            $update_sql = "UPDATE db_items SET " . implode(', ', $setParts) . " WHERE id = ?";
            $bindTypes .= 'i';
            $bindParams[] = $item_id;
        } else {
            $update_sql = "UPDATE db_items SET " . implode(', ', $setParts) . " WHERE item_code = ?";
            $bindTypes .= 's';
            $bindParams[] = $orig_item_code;
        }

        $stmt = $conn->prepare($update_sql);
        if (!$stmt) {
            $err = 'Prepare failed: ' . $conn->error;
        } else {
            $refs = array();
            $refs[] = &$bindTypes;
            foreach ($bindParams as $k => $v) {
                $refs[] = &$bindParams[$k];
            }
            call_user_func_array(array($stmt, 'bind_param'), $refs);
            if ($stmt->execute()) {
                $ok = true;
            } else {
                $err = 'Error updating record: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    if (!empty($_POST['ajax'])) {
        header('Content-Type: application/json; charset=UTF-8');
        $fieldValues['id'] = $item_id;
        $fieldValues['orig_item_code'] = $orig_item_code;
        $fieldValues['sku_hsn'] = $fieldValues['sku'];
        echo json_encode(array(
            'ok'      => $ok,
            'message' => $ok ? 'Record updated successfully' : ($err ?: 'Failed to update record'),
            'item'    => $fieldValues,
        ));
        $conn->close();
        exit;
    }

    if ($ok) {
        $success_msg = 'Record updated successfully';
    } else {
        $error_msg = $err ?: 'Error updating record';
    }
}

// Build search query
 $where_conditions = [];
 $params = [];
 $types = '';

// Determine the actual column name for SKU HSN
 $skuColumn = in_array('sku_hsn', $actualColumns) ? 'sku_hsn' : (in_array('sku hsn', $actualColumns) ? '`sku hsn`' : 'sku');

// Handle search across all columns - Google-like search
if (!empty($search_term)) {
    // Split search term into individual words
    $search_words = preg_split('/\s+/', $search_term);
    
    // Use actual columns that exist in the database
    $search_columns = array_filter([
        'item_code', 
        'item_name', 
        $skuColumn, 
        'item_for', 
        'model_description', 
        'item_description', 
        'part_description',
        'size',
        'teeth',
        'price' // Added price to searchable columns
    ], function($col) use ($actualColumns) {
        // Remove backticks for checking
        $cleanCol = str_replace('`', '', $col);
        return in_array($cleanCol, $actualColumns);
    });
    
    // For each word, create a condition to search in all columns
    foreach ($search_words as $word) {
        if (!empty($word)) {
            $word_conditions = [];
            foreach ($search_columns as $col) {
                $word_conditions[] = "$col LIKE ?";
                $params[] = "%$word%";
                $types .= 's';
            }
            if (!empty($word_conditions)) {
                $where_conditions[] = "(" . implode(" OR ", $word_conditions) . ")";
            }
        }
    }
}

// Apply filters
foreach ($filters as $column => $value) {
    if (!empty($value) && in_array($column, $actualColumns)) {
        $where_conditions[] = "`$column` = ?";
        $params[] = $value;
        $types .= 's';
    }
}

 $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Count total records for pagination
 $count_sql = "SELECT COUNT(*) as total FROM db_items $where_clause";
 $count_stmt = $conn->prepare($count_sql);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

 $count_stmt->execute();
 $count_result = $count_stmt->get_result();
 $total_records = $count_result->fetch_assoc()['total'];
 $count_stmt->close();

// Calculate total pages
 $total_pages = ceil($total_records / $per_page);

// Build SELECT list including all Add-Item columns + MRP
$wantedCols = array(
    'id', 'item_code', 'item_name', 'brand_id', 'category_id', 'segment_id',
    'item_group', 'unit_id', 'sku', 'hsn', 'custom_barcode', 'alert_qty',
    'seller_points', 'description', 'item_for', 'model_description',
    'item_description', 'part_description', 'size', 'teeth',
    'discount_type', 'discount', 'price', 'tax_id', 'tax_type',
    'purchase_price', 'profit_margin', 'sales_price', 'mrp'
);
$selectParts = array();
foreach ($wantedCols as $wc) {
    if (in_array($wc, $actualColumns)) {
        $selectParts[] = "`$wc`";
    }
}
$selectParts[] = "$skuColumn AS sku_hsn";

$sql = "SELECT " . implode(', ', $selectParts) . " FROM db_items $where_clause ORDER BY item_name LIMIT ? OFFSET ?";

// Add pagination parameters to the existing parameters
 $params[] = $per_page;
 $params[] = $offset;
 $types .= 'ii';

 $stmt = $conn->prepare($sql);

// Check if prepare failed
if (!$stmt) {
    die("Prepare failed: " . $conn->error . "<br>SQL: " . $sql);
}

// Bind parameters if there are any
if (!empty($params)) {
    $bind_result = $stmt->bind_param($types, ...$params);
    if (!$bind_result) {
        die("Bind param failed: " . $stmt->error);
    }
}

// Execute the query
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

 $result = $stmt->get_result();
 $items = $result->fetch_all(MYSQLI_ASSOC);
 $stmt->close();

// Get unique values for filter dropdowns
 $unique_values = [];
 $columns_to_filter = ['item_for', 'model_description', 'item_description', 'part_description', 'size', 'teeth'];
foreach ($columns_to_filter as $col) {
    if (in_array($col, $actualColumns)) {
        $res = $conn->query("SELECT DISTINCT `$col` FROM db_items WHERE `$col` != '' ORDER BY `$col`");
        if ($res) {
            $unique_values[$col] = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}
// Get lookup lists for Edit Item Modal (Brands, Categories, Segments, Units, Taxes)
$brands_list = [];
$cats_list   = [];
$segs_list   = [];
$units_list  = [];
$taxes_list  = [];

$storeFilter = ($store_id > 0) ? " AND store_id = $store_id" : "";
if ($r = $conn->query("SELECT id, brand_name FROM db_brands WHERE status = 1 $storeFilter ORDER BY brand_name ASC")) {
    $brands_list = $r->fetch_all(MYSQLI_ASSOC);
}
if ($r = $conn->query("SELECT id, category_name FROM db_category WHERE status = 1 $storeFilter ORDER BY category_name ASC")) {
    $cats_list = $r->fetch_all(MYSQLI_ASSOC);
}
if ($r = $conn->query("SELECT id, segment_name FROM db_product_segment WHERE status = 1 ORDER BY order_level ASC, id ASC")) {
    $segs_list = $r->fetch_all(MYSQLI_ASSOC);
}
if ($r = $conn->query("SELECT id, unit_name FROM db_units WHERE status = 1 $storeFilter ORDER BY unit_name ASC")) {
    $units_list = $r->fetch_all(MYSQLI_ASSOC);
}
if ($r = $conn->query("SELECT id, tax_name, tax FROM db_tax WHERE status = 1 $storeFilter ORDER BY tax_name ASC")) {
    $taxes_list = $r->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Item Search</title>
    <style>
        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }
        /* Define CSS variables for animations */
        :root {
            --animate-duration: 0.3s;
            --animate-delay: 0.05s;
            --dropdown-bg: #ffffff;
            --dropdown-border: #dddddd;
            --dropdown-hover: #f5f5f5;
            --dropdown-selected: #4CAF50;
            --dropdown-text: #333333;
            --dropdown-shadow: rgba(0, 0, 0, 0.1);
        }

        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 15px;
            background-color: #ecf0f5;
        }
        .container { 
            max-width: 100% !important; 
            width: 100% !important;
            margin: 0 !important; 
            padding: 0 !important;
        }
        .search-section { 
            background: #f5f5f5; 
            padding: 15px; 
            border-radius: 5px; 
            margin-bottom: 20px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .filters { 
            display: flex; 
            gap: 15px; 
            margin-top: 15px; 
            flex-wrap: wrap; 
        }
        .filter-group { 
            flex: 1; 
            min-width: 200px; 
        }
        .per-page-group { 
            display: flex; 
            align-items: center; 
            margin-top: 15px; 
        }
        .action-buttons { 
            display: flex; 
            gap: 10px; 
            margin-top: 15px; 
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
            background-color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-radius: 5px;
            overflow: hidden;
        }
        th, td { 
            padding: 12px; 
            text-align: left; 
            border-bottom: 1px solid #eee; 
        }
        th { 
            background-color: #f8f9fa; 
            position: sticky; 
            top: 0;
            font-weight: 600;
            color: #495057;
        }
        /* Right align Price & MRP columns for better readability */
        th:nth-last-child(3), td:nth-last-child(3),
        th:nth-last-child(2), td:nth-last-child(2) {
            text-align: right;
            font-weight: bold;
            color: #2c3e50;
        }
        td:nth-last-child(2) {
            color: #0369a1;
        }
        tr:hover { 
            background-color: #f8f9fa; 
        }
        .edit-btn { 
            background: #4CAF50; 
            color: white; 
            border: none; 
            padding: 6px 12px; 
            border-radius: 3px; 
            cursor: pointer; 
            transition: background-color var(--animate-duration);
        }
        .edit-btn:hover { 
            background: #45a049; 
        }
        .modal { 
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            overflow-y: auto;
            padding: 16px;
            box-sizing: border-box;
            background-color: rgba(0,0,0,0.45); 
        }
        .modal-content { 
            background-color: #fefefe; 
            margin: 10px auto; 
            padding: 18px 22px; 
            border: 1px solid #888; 
            width: 95%; 
            max-width: 920px; 
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            box-sizing: border-box;
            border-radius: 6px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.22);
        }
        .edit-section-title {
            margin: 12px 0 8px 0;
            padding: 5px 10px;
            background: #f1f5f9;
            border-left: 4px solid #4CAF50;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
        }
        .edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 16px;
        }
        .edit-grid .form-group {
            margin-bottom: 4px !important;
        }
        .edit-grid .form-group.full-span {
            grid-column: 1 / -1;
        }
        .edit-grid .form-group.full-span label {
            width: 17%;
        }
        .edit-grid .form-group.full-span input,
        .edit-grid .form-group.full-span textarea {
            width: 83%;
        }
        @media (max-width: 768px) {
            .edit-grid { grid-template-columns: 1fr; }
            .edit-grid .form-group.full-span label { width: 35%; }
            .edit-grid .form-group.full-span input,
            .edit-grid .form-group.full-span textarea { width: 65%; }
        }
        #editModal h2 {
            margin: 0 0 14px 0;
            font-size: 20px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }
        #editModal .form-group {
            margin-bottom: 10px;
        }
        #editModal .form-group input,
        #editModal .form-group textarea,
        #editModal .form-group select {
            padding: 7px 10px;
        }
        #editModal .form-group textarea {
            height: 40px;
            min-height: 36px;
        }
        #editModal .btn-container {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid #eee;
            justify-content: flex-end;
        }
        @media (max-width: 600px) {
            #editModal .form-group {
                flex-direction: column;
                align-items: stretch;
            }
            #editModal .form-group label {
                width: 100%;
                text-align: left;
                border-right: none;
                border-bottom: 2px solid var(--dropdown-selected);
                padding: 0 0 4px 0;
                margin-bottom: 6px;
            }
            #editModal .form-group input,
            #editModal .form-group textarea,
            #editModal .form-group select {
                width: 100%;
                margin-left: 0;
            }
        }
        .close { 
            color: #aaa; 
            float: right; 
            font-size: 28px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: color var(--animate-duration);
        }
        .close:hover { 
            color: black; 
        }
        
        /* --- UPDATED FORM STYLES FOR VERTICAL BAR --- */
        .form-group { 
            display: flex;         /* Use flexbox for side-by-side layout */
            align-items: center;   /* Vertically center label with input */
            margin-bottom: 15px; 
        }
        .form-group label { 
            width: 35%;            /* Fixed width for label column */
            flex-shrink: 0;        /* Prevent label from shrinking */
            margin-bottom: 0;      /* Remove default bottom margin */
            font-weight: 600;
            color: #495057;
            text-align: right;     /* Align text to the vertical bar */
            padding-right: 15px;   /* Space between text and bar */
            
            /* THE VERTICAL BAR */
            border-right: 3px solid var(--dropdown-selected);
        }
        .form-group input, .form-group textarea, .form-group select { 
            width: 65%;            /* Remaining width for input */
            margin-left: 15px;     /* Space between bar and input */
            padding: 10px; 
            box-sizing: border-box; 
            border: 1px solid #ddd;
            border-radius: 4px;
            transition: border-color var(--animate-duration);
        }
        /* --- END UPDATED FORM STYLES --- */

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: var(--dropdown-selected);
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
        }
        .form-group textarea { 
            height: 50px; 
            resize: vertical;
        }
        .btn { 
            background: #4CAF50; 
            color: white; 
            border: none; 
            padding: 10px 15px; 
            border-radius: 4px; 
            cursor: pointer; 
            transition: all var(--animate-duration);
            font-weight: 500;
        }
        .btn:hover { 
            background: #45a049; 
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .btn-secondary { 
            background: #6c757d; 
        }
        .btn-secondary:hover { 
            background: #5a6268; 
        }
        .msg { 
            padding: 12px; 
            margin: 15px 0; 
            border-radius: 4px; 
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2000;
            max-width: 400px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .success { 
            background-color: #dff0d8; 
            color: #3c763d; 
            border-left: 4px solid #4CAF50;
        }
        .error { 
            background-color: #f2dede; 
            color: #a94442; 
            border-left: 4px solid #f44336;
        }
        .debug-info {
            background-color: #fff3cd;
            color: #856404;
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            border-left: 4px solid #ffc107;
            font-size: 14px;
        }
        .search-info { 
            margin-bottom: 15px; 
            color: #666; 
            font-size: 14px;
        }
        .description-cell { 
            max-width: 200px; 
            overflow: hidden; 
            text-overflow: ellipsis; 
            white-space: nowrap; 
        }
        .table-container { 
            overflow-x: auto; 
            border-radius: 5px;
        }
        .pagination { 
            display: flex; 
            justify-content: center; 
            margin-top: 20px; 
            flex-wrap: wrap;
        }
        .pagination a, .pagination span { 
            color: #333; 
            padding: 8px 16px; 
            text-decoration: none; 
            border: 1px solid #ddd; 
            margin: 0 4px; 
            border-radius: 4px;
            transition: all var(--animate-duration);
        }
        .pagination a:hover { 
            background-color: #f2f2f2; 
        }
        .pagination .active { 
            background-color: #4CAF50; 
            color: white; 
            border-color: #4CAF50; 
        }
        .pagination .disabled { 
            color: #aaa; 
            cursor: not-allowed; 
            background-color: #f9f9f9;
        }
        .pagination-info { 
            text-align: center; 
            margin-top: 10px; 
            color: #666; 
            font-size: 14px;
        }
        .search-example { 
            font-style: italic; 
            color: #666; 
            margin-top: 5px; 
            font-size: 14px;
        }
        
        /* Animated Dropdown Styles */
        .filter-dropdown {
            position: relative;
            width: 100%;
        }
        
        .dropdown-header {
            padding: 12px 16px;
            background-color: var(--dropdown-bg);
            border: 1px solid var(--dropdown-border);
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all var(--animate-duration) ease;
        }
        
        .dropdown-header:hover {
            border-color: var(--dropdown-selected);
            box-shadow: 0 2px 5px var(--dropdown-shadow);
        }
        
        .selected-value {
            color: var(--dropdown-text);
            font-weight: 500;
        }
        
        .dropdown-arrow {
            color: var(--dropdown-text);
            transition: transform var(--animate-duration) ease;
            font-size: 12px;
        }
        
        .dropdown-arrow.open {
            transform: rotate(180deg);
        }
        
        .dropdown-content {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background-color: var(--dropdown-bg);
            border: 1px solid var(--dropdown-border);
            border-top: none;
            border-radius: 0 0 4px 4px;
            z-index: 100;
            max-height: 300px;
            overflow-y: auto;
            
            /* Animation properties using CSS variables */
            transition: all var(--animate-duration) ease-in-out var(--animate-delay);
            transform-origin: top;
            transform: scaleY(0);
            opacity: 0;
            height: 0;
            box-shadow: 0 4px 8px var(--dropdown-shadow);
        }
        
        .dropdown-content.show {
            transform: scaleY(1);
            opacity: 1;
            height: auto;
        }
        
        .filter-search {
            width: 100%;
            padding: 12px;
            border: none;
            border-bottom: 1px solid var(--dropdown-border);
            box-sizing: border-box;
            font-size: 14px;
            background-color: var(--dropdown-bg);
            color: var(--dropdown-text);
        }
        
        .filter-search:focus {
            outline: none;
            border-bottom-color: var(--dropdown-selected);
            background-color: var(--dropdown-hover);
        }
        
        .filter-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        
        .filter-list li a {
            display: block;
            padding: 12px 16px;
            text-decoration: none;
            color: var(--dropdown-text);
            cursor: pointer;
            transition: background-color var(--animate-duration) ease;
        }
        
        .filter-list li a:hover {
            background-color: var(--dropdown-hover);
        }
        
        .filter-list li a.selected {
            background-color: var(--dropdown-selected);
            color: white;
            font-weight: 500;
        }

        /* Animation for dropdown items */
        .filter-list li {
            opacity: 0;
            transform: translateY(-10px);
            animation: fadeInUp var(--animate-duration) ease forwards;
        }

        /* Stagger the animation for each list item */
        .filter-list li:nth-child(1) { animation-delay: calc(var(--animate-delay) * 1); }
        .filter-list li:nth-child(2) { animation-delay: calc(var(--animate-delay) * 2); }
        .filter-list li:nth-child(3) { animation-delay: calc(var(--animate-delay) * 3); }
        .filter-list li:nth-child(4) { animation-delay: calc(var(--animate-delay) * 4); }
        .filter-list li:nth-child(5) { animation-delay: calc(var(--animate-delay) * 5); }
        .filter-list li:nth-child(6) { animation-delay: calc(var(--animate-delay) * 6); }
        .filter-list li:nth-child(7) { animation-delay: calc(var(--animate-delay) * 7); }
        .filter-list li:nth-child(8) { animation-delay: calc(var(--animate-delay) * 8); }
        .filter-list li:nth-child(9) { animation-delay: calc(var(--animate-delay) * 9); }
        .filter-list li:nth-child(10) { animation-delay: calc(var(--animate-delay) * 10); }
        .filter-list li:nth-child(11) { animation-delay: calc(var(--animate-delay) * 11); }
        .filter-list li:nth-child(12) { animation-delay: calc(var(--animate-delay) * 12); }
        .filter-list li:nth-child(13) { animation-delay: calc(var(--animate-delay) * 13); }
        .filter-list li:nth-child(14) { animation-delay: calc(var(--animate-delay) * 14); }
        .filter-list li:nth-child(15) { animation-delay: calc(var(--animate-delay) * 15); }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Loading spinner */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-left: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .btn-container {
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Advanced Item Search</h1>
        

        
        <div id="messageContainer"></div>
        
        <div class="search-section">
            <form method="get" id="searchForm">
                <h2> </h2>
                <div class="form-group">
                    <label for="search_term">Search:</label>
                    <input type="text" id="search_term" name="search_term" 
                           value="<?php echo h($search_term); ?>" 
                           placeholder="Enter search terms...">
                    <div class="search-info"> 
                    </div>
                    <div class="search-example"> 
                    </div>
                </div>
                
                <div class="filters">
                    <?php foreach ($columns_to_filter as $col): ?>
                        <?php if (in_array($col, $actualColumns)): ?>
                            <div class="filter-group">
                                <label for="filter_<?php echo $col; ?>"><?php echo ucwords(str_replace('_', ' ', $col)); ?>:</label>
                                <div class="filter-dropdown">
                                    <div class="dropdown-header" onclick="toggleDropdown('<?php echo $col; ?>')">
                                        <span class="selected-value" id="selected_<?php echo $col; ?>">
                                            <?php 
                                            if (isset($filters[$col]) && !empty($filters[$col])) {
                                                echo h($filters[$col]);
                                            } else {
                                                echo 'All';
                                            }
                                            ?>
                                        </span>
                                        <span class="dropdown-arrow" id="arrow_<?php echo $col; ?>">&#9662;</span>
                                    </div>
                                    <div class="dropdown-content" id="dropdown_<?php echo $col; ?>">
                                        <input type="text" 
                                               class="filter-search" 
                                               placeholder="Search..." 
                                               onkeyup="filterList('<?php echo $col; ?>')">
                                        <ul class="filter-list" id="filter_list_<?php echo $col; ?>">
                                            <li><a href="#" data-value="" class="<?php echo empty($filters[$col]) ? 'selected' : ''; ?>">All</a></li>
                                            <?php if (isset($unique_values[$col])): ?>
                                                <?php foreach ($unique_values[$col] as $row): ?>
                                                    <li>
                                                        <a href="#" 
                                                           data-value="<?php echo h($row[$col]); ?>"
                                                           class="<?php echo (isset($filters[$col]) && $filters[$col] == $row[$col]) ? 'selected' : ''; ?>">
                                                            <?php echo h($row[$col]); ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                                <input type="hidden" 
                                       name="filters[<?php echo $col; ?>]" 
                                       id="filter_value_<?php echo $col; ?>" 
                                       value="<?php echo isset($filters[$col]) ? h($filters[$col]) : ''; ?>">
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <div class="per-page-group">
                    <label for="per_page">Items per page:</label>
                    <select class="form-select ms-2" id="per_page" name="per_page" style="width: auto;">
                        <option value="20" <?php echo $per_page == 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $per_page == 100 ? 'selected' : ''; ?>>100</option>
                        <option value="500" <?php echo $per_page == 500 ? 'selected' : ''; ?>>500</option>
                        <option value="1000" <?php echo $per_page == 1000 ? 'selected' : ''; ?>>1000</option>
                    </select>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" class="btn">Apply Filters</button>
                    <button type="button" class="btn btn-secondary" onclick="clearForm()">Clear</button>
                </div>
            </form>
        </div>
        
        <h2>Results (<?php echo count($items); ?> of <?php echo $total_records; ?> items found)</h2>
        
        <?php if (count($items) > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Item Name</th>
                            <th>SKU HSN</th>
                            <th>Item For</th>
                            <th>Model Description</th>
                            <th>Item Description</th>
                            <th>Part Description</th>
                            <th>Size</th>
                            <th>Teeth</th>
                            <th>Price</th>
                            <th>MRP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr id="row_<?php echo h($item['item_code']); ?>">
                                <td><?php echo h($item['item_code']); ?></td>
                                <td><?php echo h($item['item_name']); ?></td>
                                <td><?php echo h($item['sku_hsn'] ?? ''); ?></td>
                                <td><?php echo h($item['item_for'] ?? ''); ?></td>
                                <td><?php echo h($item['model_description'] ?? ''); ?></td>
                                <td class="description-cell" title="<?php echo h($item['item_description'] ?? ''); ?>">
                                    <?php echo h($item['item_description'] ?? ''); ?>
                                </td>
                                <td class="description-cell" title="<?php echo h($item['part_description'] ?? ''); ?>">
                                    <?php echo h($item['part_description'] ?? ''); ?>
                                </td>
                                <td><?php echo h($item['size'] ?? ''); ?></td>
                                <td><?php echo h($item['teeth'] ?? ''); ?></td>
                                <td><?php echo h($item['price'] ?? '0.00'); ?></td>
                                <td><?php echo h($item['mrp'] ?? '0.00'); ?></td>
                                <td>
                                    <button class="edit-btn" data-item='<?php echo json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>'>Edit</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1&per_page=<?php echo $per_page; ?>&search_term=<?php echo urlencode($search_term); ?><?php foreach ($filters as $key => $value): ?>&filters[<?php echo $key; ?>]=<?php echo urlencode($value); ?><?php endforeach; ?>">First</a>
                    <a href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $per_page; ?>&search_term=<?php echo urlencode($search_term); ?><?php foreach ($filters as $key => $value): ?>&filters[<?php echo $key; ?>]=<?php echo urlencode($value); ?><?php endforeach; ?>">Previous</a>
                <?php else: ?>
                    <span class="disabled">First</span>
                    <span class="disabled">Previous</span>
                <?php endif; ?>
                
                <?php 
                // Display page numbers
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($start_page > 1) {
                    echo '<span>...</span>';
                }
                
                for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&per_page=<?php echo $per_page; ?>&search_term=<?php echo urlencode($search_term); ?><?php foreach ($filters as $key => $value): ?>&filters[<?php echo $key; ?>]=<?php echo urlencode($value); ?><?php endforeach; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; 
                
                if ($end_page < $total_pages) {
                    echo '<span>...</span>';
                }
                ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $per_page; ?>&search_term=<?php echo urlencode($search_term); ?><?php foreach ($filters as $key => $value): ?>&filters[<?php echo $key; ?>]=<?php echo urlencode($value); ?><?php endforeach; ?>">Next</a>
                    <a href="?page=<?php echo $total_pages; ?>&per_page=<?php echo $per_page; ?>&search_term=<?php echo urlencode($search_term); ?><?php foreach ($filters as $key => $value): ?>&filters[<?php echo $key; ?>]=<?php echo urlencode($value); ?><?php endforeach; ?>">Last</a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                    <span class="disabled">Last</span>
                <?php endif; ?>
            </div>
            
            <div class="pagination-info">
                Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $per_page, $total_records); ?> of <?php echo $total_records; ?> entries
            </div>
        <?php else: ?>
            <p>No items found. Try different search criteria.</p>
        <?php endif; ?>
    </div>
    
    <!-- Edit Modal (Full Add-Item Fields + MRP) -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Edit Item Details</h2>
            <form method="post" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="orig_item_code" id="edit_orig_item_code">

                <div class="edit-section-title">Basic &amp; Catalog Info</div>
                <div class="edit-grid">
                    <div class="form-group">
                        <label for="edit_item_code">Item Code:</label>
                        <input type="text" id="edit_item_code" name="item_code" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_item_name">Item Name *:</label>
                        <input type="text" id="edit_item_name" name="item_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_brand_id">Brand:</label>
                        <select id="edit_brand_id" name="brand_id">
                            <option value="">-Select-</option>
                            <?php foreach ($brands_list as $b): ?>
                            <option value="<?php echo (int)$b['id']; ?>"><?php echo h($b['brand_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_category_id">Category:</label>
                        <select id="edit_category_id" name="category_id">
                            <option value="">-Select-</option>
                            <?php foreach ($cats_list as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo h($c['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_segment_id">Product Segment:</label>
                        <select id="edit_segment_id" name="segment_id">
                            <option value="">-Select-</option>
                            <?php foreach ($segs_list as $s): ?>
                            <option value="<?php echo (int)$s['id']; ?>"><?php echo h($s['segment_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_item_group">Item Group:</label>
                        <select id="edit_item_group" name="item_group">
                            <option value="Single">Single</option>
                            <option value="Variants">Variants</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_unit_id">Unit:</label>
                        <select id="edit_unit_id" name="unit_id">
                            <option value="">-Select-</option>
                            <?php foreach ($units_list as $u): ?>
                            <option value="<?php echo (int)$u['id']; ?>"><?php echo h($u['unit_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_sku">SKU:</label>
                        <input type="text" id="edit_sku" name="sku">
                    </div>
                    <div class="form-group">
                        <label for="edit_hsn">HSN:</label>
                        <input type="text" id="edit_hsn" name="hsn">
                    </div>
                    <div class="form-group">
                        <label for="edit_custom_barcode">Barcode:</label>
                        <input type="text" id="edit_custom_barcode" name="custom_barcode">
                    </div>
                    <div class="form-group">
                        <label for="edit_alert_qty">Alert Qty:</label>
                        <input type="number" min="0" step="1" id="edit_alert_qty" name="alert_qty">
                    </div>
                    <div class="form-group">
                        <label for="edit_seller_points">Seller Points:</label>
                        <input type="number" step="0.01" id="edit_seller_points" name="seller_points">
                    </div>
                    <div class="form-group full-span">
                        <label for="edit_description">Description:</label>
                        <textarea id="edit_description" name="description"></textarea>
                    </div>
                </div>

                <div class="edit-section-title">Specification &amp; Vehicle Details</div>
                <div class="edit-grid">
                    <div class="form-group">
                        <label for="edit_item_for">Item For:</label>
                        <input type="text" id="edit_item_for" name="item_for">
                    </div>
                    <div class="form-group">
                        <label for="edit_size">Size:</label>
                        <input type="text" id="edit_size" name="size">
                    </div>
                    <div class="form-group">
                        <label for="edit_teeth">Teeth:</label>
                        <input type="text" id="edit_teeth" name="teeth">
                    </div>
                    <div class="form-group">
                        <label for="edit_model_description">Model Description:</label>
                        <textarea id="edit_model_description" name="model_description"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_item_description">Item Description:</label>
                        <textarea id="edit_item_description" name="item_description"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_part_description">Part Description:</label>
                        <textarea id="edit_part_description" name="part_description"></textarea>
                    </div>
                </div>

                <div class="edit-section-title">Discount, Tax &amp; Pricing</div>
                <div class="edit-grid">
                    <div class="form-group">
                        <label for="edit_discount_type">Discount Type:</label>
                        <select id="edit_discount_type" name="discount_type">
                            <option value="Percentage">Percentage (%)</option>
                            <option value="Fixed">Fixed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_discount">Discount:</label>
                        <input type="number" step="0.01" id="edit_discount" name="discount">
                    </div>
                    <div class="form-group">
                        <label for="edit_price">Price (Excl. Tax):</label>
                        <input type="number" step="0.01" id="edit_price" name="price">
                    </div>
                    <div class="form-group">
                        <label for="edit_tax_id">Tax:</label>
                        <select id="edit_tax_id" name="tax_id">
                            <option value="" data-tax="0">-Select-</option>
                            <?php foreach ($taxes_list as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>" data-tax="<?php echo (float)$t['tax']; ?>"><?php echo h($t['tax_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_tax_type">Tax Type:</label>
                        <select id="edit_tax_type" name="tax_type">
                            <option value="Inclusive">Inclusive</option>
                            <option value="Exclusive">Exclusive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_purchase_price">Purchase Price:</label>
                        <input type="number" step="0.01" id="edit_purchase_price" name="purchase_price">
                    </div>
                    <div class="form-group">
                        <label for="edit_profit_margin">Profit Margin (%):</label>
                        <input type="number" step="0.01" id="edit_profit_margin" name="profit_margin">
                    </div>
                    <div class="form-group">
                        <label for="edit_sales_price">Sales Price:</label>
                        <input type="number" step="0.01" id="edit_sales_price" name="sales_price">
                    </div>
                    <div class="form-group">
                        <label for="edit_mrp">MRP:</label>
                        <input type="number" step="0.01" id="edit_mrp" name="mrp">
                    </div>
                </div>

                <div class="btn-container">
                    <button type="submit" class="btn">Save Changes</button>
                    <div class="spinner" id="saveSpinner"></div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Edit modal functionality
        const modal = document.getElementById("editModal");
        const span = document.getElementsByClassName("close")[0];
        
        // Add event listeners to all edit buttons
        document.addEventListener('DOMContentLoaded', function() {
            const editButtons = document.querySelectorAll('.edit-btn');
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const itemData = this.getAttribute('data-item');
                    openEditModal(itemData);
                });
            });
            
            // Add event listeners to filter list items
            const filterLists = document.querySelectorAll('.filter-list');
            filterLists.forEach(list => {
                const listItems = list.querySelectorAll('li a');
                listItems.forEach(item => {
                    item.addEventListener('click', function(e) {
                        e.preventDefault();
                        
                        // Get the column name from the list ID
                        const listId = list.id;
                        const colName = listId.replace('filter_list_', '');
                        
                        // Remove selected class from all items in this list
                        listItems.forEach(i => i.classList.remove('selected'));
                        
                        // Add selected class to clicked item
                        this.classList.add('selected');
                        
                        // Update the selected value display
                        const selectedValue = this.getAttribute('data-value');
                        const selectedDisplay = document.getElementById('selected_' + colName);
                        selectedDisplay.textContent = selectedValue || 'All';
                        
                        // Set the hidden input value
                        const hiddenInput = document.getElementById('filter_value_' + colName);
                        hiddenInput.value = selectedValue;
                        
                        // Close the dropdown
                        closeDropdown(colName);
                    });
                });
            });
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(event) {
                if (!event.target.closest('.filter-dropdown')) {
                    const dropdowns = document.querySelectorAll('.dropdown-content');
                    dropdowns.forEach(dropdown => {
                        dropdown.classList.remove('show');
                    });
                    const arrows = document.querySelectorAll('.dropdown-arrow');
                    arrows.forEach(arrow => {
                        arrow.classList.remove('open');
                    });
                }
            });
            
            // Handle edit form submission with JSON AJAX
            const editForm = document.getElementById('editForm');
            editForm.addEventListener('submit', function(e) {
                e.preventDefault();
                document.getElementById('saveSpinner').style.display = 'inline-block';
                const formData = new FormData(editForm);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(res => {
                    document.getElementById('saveSpinner').style.display = 'none';
                    if (res && res.ok) {
                        updateTableRow(res.item || formData);
                        showMessage(res.message || 'Record updated successfully', 'success');
                        modal.style.display = 'none';
                    } else {
                        showMessage((res && res.message) ? res.message : 'Error updating record', 'error');
                    }
                })
                .catch(error => {
                    document.getElementById('saveSpinner').style.display = 'none';
                    showMessage('Error updating record: ' + error.message, 'error');
                });
            });

            // Live Purchase Price / Sales Price / Margin calculations matching Add Item
            function calcEditPrices(trigger) {
                const price = parseFloat(document.getElementById('edit_price').value) || 0;
                const taxSel = document.getElementById('edit_tax_id');
                const taxOpt = taxSel && taxSel.options[taxSel.selectedIndex];
                const taxRate = taxOpt ? (parseFloat(taxOpt.getAttribute('data-tax')) || 0) : 0;
                const taxType = document.getElementById('edit_tax_type').value;

                if (trigger !== 'sales_price') {
                    const purchasePrice = (taxType === 'Inclusive') ? price : (price + (price * taxRate) / 100);
                    document.getElementById('edit_purchase_price').value = purchasePrice.toFixed(2);
                    const margin = parseFloat(document.getElementById('edit_profit_margin').value) || 0;
                    const salesPrice = price + (price * margin) / 100;
                    document.getElementById('edit_sales_price').value = salesPrice.toFixed(2);
                } else if (price > 0) {
                    const salesPrice = parseFloat(document.getElementById('edit_sales_price').value) || 0;
                    const margin = ((salesPrice - price) / price) * 100;
                    document.getElementById('edit_profit_margin').value = margin.toFixed(2);
                }
            }
            document.getElementById('edit_price').addEventListener('input', () => calcEditPrices('price'));
            document.getElementById('edit_tax_id').addEventListener('change', () => calcEditPrices('tax'));
            document.getElementById('edit_tax_type').addEventListener('change', () => calcEditPrices('tax_type'));
            document.getElementById('edit_profit_margin').addEventListener('input', () => calcEditPrices('margin'));
            document.getElementById('edit_sales_price').addEventListener('input', () => calcEditPrices('sales_price'));
        });

        function formatNumStr(v) {
            if (v === null || v === undefined || v === '') return '0.00';
            const n = parseFloat(v);
            return isNaN(n) ? String(v) : n.toFixed(4);
        }

        function updateTableRow(itemObj) {
            const getV = (k) => (itemObj instanceof FormData) ? (itemObj.get(k) ?? '') : (itemObj[k] ?? '');
            const origCode = getV('orig_item_code') || getV('item_code');
            const newCode = getV('item_code') || origCode;
            const row = document.getElementById('row_' + origCode) || document.getElementById('row_' + newCode);

            if (row) {
                row.id = 'row_' + newCode;
                row.cells[0].textContent = newCode;
                row.cells[1].textContent = getV('item_name');
                row.cells[2].textContent = getV('sku') || getV('sku_hsn');
                row.cells[3].textContent = getV('item_for');
                row.cells[4].textContent = getV('model_description');
                row.cells[5].textContent = getV('item_description');
                row.cells[5].title = getV('item_description');
                row.cells[6].textContent = getV('part_description');
                row.cells[6].title = getV('part_description');
                row.cells[7].textContent = getV('size');
                row.cells[8].textContent = getV('teeth');
                row.cells[9].textContent = formatNumStr(getV('price'));
                row.cells[10].textContent = formatNumStr(getV('mrp'));

                const editBtn = row.querySelector('.edit-btn');
                if (editBtn && !(itemObj instanceof FormData)) {
                    editBtn.setAttribute('data-item', JSON.stringify(itemObj));
                }

                row.style.backgroundColor = '#e8f5e9';
                setTimeout(() => {
                    row.style.backgroundColor = '';
                }, 2000);
            }
        }
        
        function showMessage(message, type) {
            // Remove any existing messages
            const existingMessages = document.querySelectorAll('.msg');
            existingMessages.forEach(msg => msg.remove());
            
            // Create new message element
            const messageDiv = document.createElement('div');
            messageDiv.className = 'msg ' + type;
            messageDiv.textContent = message;
            
            // Add to message container
            const messageContainer = document.getElementById('messageContainer');
            messageContainer.appendChild(messageDiv);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }
        
        function openEditModal(itemJson) {
            try {
                const item = JSON.parse(itemJson);
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = (val !== null && val !== undefined) ? val : '';
                };
                setVal('edit_id', item.id || '');
                setVal('edit_orig_item_code', item.item_code || '');
                setVal('edit_item_code', item.item_code || '');
                setVal('edit_item_name', item.item_name || '');
                setVal('edit_brand_id', item.brand_id || '');
                setVal('edit_category_id', item.category_id || '');
                setVal('edit_segment_id', item.segment_id || '');
                setVal('edit_item_group', item.item_group || 'Single');
                setVal('edit_unit_id', item.unit_id || '');
                setVal('edit_sku', item.sku || item.sku_hsn || '');
                setVal('edit_hsn', item.hsn || '');
                setVal('edit_custom_barcode', item.custom_barcode || '');
                setVal('edit_alert_qty', item.alert_qty ?? '');
                setVal('edit_seller_points', item.seller_points ?? '');
                setVal('edit_description', item.description || '');
                setVal('edit_item_for', item.item_for || '');
                setVal('edit_size', item.size || '');
                setVal('edit_teeth', item.teeth || '');
                setVal('edit_model_description', item.model_description || '');
                setVal('edit_item_description', item.item_description || '');
                setVal('edit_part_description', item.part_description || '');
                setVal('edit_discount_type', item.discount_type || 'Percentage');
                setVal('edit_discount', item.discount ?? '');
                setVal('edit_price', item.price ?? '');
                setVal('edit_tax_id', item.tax_id || '');
                setVal('edit_tax_type', item.tax_type || 'Exclusive');
                setVal('edit_purchase_price', item.purchase_price ?? '');
                setVal('edit_profit_margin', item.profit_margin ?? '');
                setVal('edit_sales_price', item.sales_price ?? '');
                setVal('edit_mrp', item.mrp ?? '');
                modal.style.display = "block";
            } catch (e) {
                console.error('Error parsing item data:', e);
                alert('Error loading item data. Please try again.');
            }
        }
        
        span.onclick = function() {
            modal.style.display = "none";
        }
        
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
        
        // Toggle dropdown function
        function toggleDropdown(colName) {
            const dropdown = document.getElementById('dropdown_' + colName);
            const arrow = document.getElementById('arrow_' + colName);
            
            // Close all other dropdowns
            const allDropdowns = document.querySelectorAll('.dropdown-content');
            const allArrows = document.querySelectorAll('.dropdown-arrow');
            
            allDropdowns.forEach(d => {
                if (d.id !== 'dropdown_' + colName) {
                    d.classList.remove('show');
                }
            });
            
            allArrows.forEach(a => {
                if (a.id !== 'arrow_' + colName) {
                    a.classList.remove('open');
                }
            });
            
            // Toggle current dropdown
            dropdown.classList.toggle('show');
            arrow.classList.toggle('open');
            
            // Focus on search input when dropdown opens
            if (dropdown.classList.contains('show')) {
                const searchInput = dropdown.querySelector('.filter-search');
                searchInput.focus();
            }
        }
        
        // Close dropdown function
        function closeDropdown(colName) {
            const dropdown = document.getElementById('dropdown_' + colName);
            const arrow = document.getElementById('arrow_' + colName);
            
            dropdown.classList.remove('show');
            arrow.classList.remove('open');
        }
        
        // Filter list function
        function filterList(colName) {
            // Get input and list
            const input = document.getElementById('dropdown_' + colName).querySelector('.filter-search');
            const filter = input.value.toUpperCase();
            const list = document.getElementById('filter_list_' + colName);
            const items = list.getElementsByTagName('li');
            
            // Loop through all list items, and hide those who don't match the search query
            for (let i = 0; i < items.length; i++) {
                const a = items[i].getElementsByTagName("a")[0];
                const txtValue = a.textContent || a.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    items[i].style.display = "";
                } else {
                    items[i].style.display = "none";
                }
            }
        }
        
        // Clear form function
        function clearForm() {
            // Clear the form by redirecting to the base URL
            window.location.href = window.location.pathname;
        }
    </script>
</body>
</html>