<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_imr_report"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
$mysqli = new mysqli(APP_DB_HOST, APP_DB_USER, APP_DB_PASS, APP_DB_NAME);
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// --- Filter Inputs & Validation ---
$allowed_options = [50, 100, 500, 1000];
$results_per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
if (!in_array($results_per_page, $allowed_options, true)) {
    $results_per_page = 50;
}

$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$raw_search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_esc = $mysqli->real_escape_string($raw_search);

$valid_presets = ['all', 'today', '7days', 'this_month', 'last_month', 'this_year', 'custom'];
$date_preset = isset($_GET['date_preset']) && in_array($_GET['date_preset'], $valid_presets, true) ? $_GET['date_preset'] : '';

$from_date = isset($_GET['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from_date']) ? $_GET['from_date'] : '';
$to_date   = isset($_GET['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to_date']) ? $_GET['to_date'] : '';

// Resolve preset dates if preset explicitly chosen
if ($date_preset !== '' && $date_preset !== 'custom') {
    $today = date('Y-m-d');
    switch ($date_preset) {
        case 'today':
            $from_date = $today;
            $to_date = $today;
            break;
        case '7days':
            $from_date = date('Y-m-d', strtotime('-6 days'));
            $to_date = $today;
            break;
        case 'this_month':
            $from_date = date('Y-m-01');
            $to_date = date('Y-m-t');
            break;
        case 'last_month':
            $from_date = date('Y-m-01', strtotime('first day of last month'));
            $to_date = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'this_year':
            $from_date = date('Y-01-01');
            $to_date = $today;
            break;
        case 'all':
        default:
            $from_date = '';
            $to_date = '';
            break;
    }
} elseif ($date_preset === '' && ($from_date !== '' || $to_date !== '')) {
    $date_preset = 'custom';
} elseif ($date_preset === '') {
    $date_preset = 'all';
}

$valid_types = ['all', 'Purchase', 'Sale', 'Sales Return', 'Purchase Return', 'Adjustment'];
$movement_type_filter = isset($_GET['movement_type']) && in_array($_GET['movement_type'], $valid_types, true) ? $_GET['movement_type'] : 'all';

$brand_id = isset($_GET['brand_id']) && is_numeric($_GET['brand_id']) && (int)$_GET['brand_id'] > 0 ? (int)$_GET['brand_id'] : 0;
$category_id = isset($_GET['category_id']) && is_numeric($_GET['category_id']) && (int)$_GET['category_id'] > 0 ? (int)$_GET['category_id'] : 0;

$valid_stock_levels = ['all', 'in_stock', 'low_stock', 'out_of_stock'];
$stock_level = isset($_GET['stock_level']) && in_array($_GET['stock_level'], $valid_stock_levels, true) ? $_GET['stock_level'] : 'all';

// --- Sorting ---
$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'movement_date';
$sort_direction = isset($_GET['direction']) && strtolower($_GET['direction']) === 'asc' ? 'ASC' : 'DESC';
// Preserve default ASC when explicitly requested or when sort not set
if (!isset($_GET['direction']) && !isset($_GET['sort'])) {
    $sort_direction = 'DESC';
}
$valid_columns = ['movement_date', 'created_date', 'movement_type', 'item_code', 'item_name', 'movement_qty', 'movement_amount', 'running_total'];
if (!in_array($sort_column, $valid_columns, true)) {
    $sort_column = 'movement_date';
}

// --- Dropdown Options (Brands & Categories) ---
$brands = [];
$brand_res = $mysqli->query("SELECT id, brand_name FROM db_brands WHERE status = 1 ORDER BY brand_name ASC");
if ($brand_res) {
    while ($b = $brand_res->fetch_assoc()) {
        $brands[] = $b;
    }
}

$categories = [];
$cat_res = $mysqli->query("SELECT id, category_name FROM db_category WHERE status = 1 ORDER BY category_name ASC");
if ($cat_res) {
    while ($c = $cat_res->fetch_assoc()) {
        $categories[] = $c;
    }
}

// --- Shared Item Filter Condition ---
$item_conditions = [];
if ($raw_search !== '') {
    $item_conditions[] = "(i.item_code LIKE '%{$search_esc}%' OR i.item_name LIKE '%{$search_esc}%' OR i.sku LIKE '%{$search_esc}%')";
}
if ($brand_id > 0) {
    $item_conditions[] = "i.brand_id = {$brand_id}";
}
if ($category_id > 0) {
    $item_conditions[] = "i.category_id = {$category_id}";
}
if ($stock_level === 'in_stock') {
    $item_conditions[] = "i.stock >= 10";
} elseif ($stock_level === 'low_stock') {
    $item_conditions[] = "i.stock > 0 AND i.stock < 10";
} elseif ($stock_level === 'out_of_stock') {
    $item_conditions[] = "i.stock <= 0";
}
$item_where_sql = !empty($item_conditions) ? " AND " . implode(" AND ", $item_conditions) : "";

// Helper for date condition on a given column
function build_date_sql($col, $from_date, $to_date) {
    $conds = [];
    if ($from_date !== '') {
        $conds[] = "{$col} >= '{$from_date}'";
    }
    if ($to_date !== '') {
        $conds[] = "{$col} <= '{$to_date}'";
    }
    return !empty($conds) ? " AND " . implode(" AND ", $conds) : "";
}

// --- Card 1: Current Stock Valuation (Active Items matching Product Filters) ---
$stock_summary = [
    'total_items' => 0,
    'total_stock_qty' => 0,
    'stock_cost_value' => 0,
    'stock_mrp_value' => 0
];
$stock_sql = "
    SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock ELSE 0 END), 0) AS total_stock_qty,
        COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock * COALESCE(NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0) ELSE 0 END), 0) AS stock_cost_value,
        COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock * COALESCE(NULLIF(i.mrp, 0), NULLIF(i.sales_price, 0), NULLIF(i.price, 0), 0) ELSE 0 END), 0) AS stock_mrp_value
    FROM db_items i
    WHERE i.status = 1 {$item_where_sql}
";
if ($res = $mysqli->query($stock_sql)) {
    if ($row = $res->fetch_assoc()) {
        $stock_summary = $row;
    }
}

// --- Card 2: Purchases (Stock In) & Purchase Returns ---
$pur_date_sql = build_date_sql('p.purchase_date', $from_date, $to_date);
$purchase_summary = ['pur_qty' => 0, 'pur_val' => 0];
$pur_sql = "
    SELECT
        COALESCE(SUM(pi.purchase_qty), 0) AS pur_qty,
        COALESCE(SUM(pi.total_cost), 0) AS pur_val
    FROM db_purchaseitems pi
    JOIN db_purchase p ON pi.purchase_id = p.id
    JOIN db_items i ON pi.item_id = i.id
    WHERE pi.purchase_qty > 0 {$item_where_sql} {$pur_date_sql}
";
if ($res = $mysqli->query($pur_sql)) {
    if ($row = $res->fetch_assoc()) {
        $purchase_summary = $row;
    }
}

$pr_date_sql = build_date_sql('pr.return_date', $from_date, $to_date);
$pur_ret_summary = ['pr_qty' => 0, 'pr_val' => 0];
$pr_sql = "
    SELECT
        COALESCE(SUM(pir.return_qty), 0) AS pr_qty,
        COALESCE(SUM(pir.total_cost), 0) AS pr_val
    FROM db_purchaseitemsreturn pir
    JOIN db_purchasereturn pr ON pir.return_id = pr.id
    JOIN db_items i ON pir.item_id = i.id
    WHERE pir.return_qty > 0 {$item_where_sql} {$pr_date_sql}
";
if ($res = $mysqli->query($pr_sql)) {
    if ($row = $res->fetch_assoc()) {
        $pur_ret_summary = $row;
    }
}

// --- Card 3: Sales (Stock Out) ---
$sale_date_sql = build_date_sql('s.sales_date', $from_date, $to_date);
$sales_summary = ['sale_qty' => 0, 'sale_val' => 0, 'sale_cost_val' => 0];
$sale_sql = "
    SELECT
        COALESCE(SUM(si.sales_qty), 0) AS sale_qty,
        COALESCE(SUM(si.total_cost), 0) AS sale_val,
        COALESCE(SUM(si.sales_qty * COALESCE(NULLIF(si.purchase_price, 0), NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0)), 0) AS sale_cost_val
    FROM db_salesitems si
    JOIN db_sales s ON si.sales_id = s.id
    JOIN db_items i ON si.item_id = i.id
    WHERE si.sales_qty > 0 {$item_where_sql} {$sale_date_sql}
";
if ($res = $mysqli->query($sale_sql)) {
    if ($row = $res->fetch_assoc()) {
        $sales_summary = $row;
    }
}

// --- Card 4: Sales Returns (Returned to Stock) ---
$sr_date_sql = build_date_sql('sr.return_date', $from_date, $to_date);
$sales_ret_summary = ['ret_qty' => 0, 'ret_val' => 0, 'ret_cost_val' => 0];
$sr_sql = "
    SELECT
        COALESCE(SUM(sri.return_qty), 0) AS ret_qty,
        COALESCE(SUM(sri.total_cost), 0) AS ret_val,
        COALESCE(SUM(sri.return_qty * COALESCE(NULLIF(sri.purchase_price, 0), NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0)), 0) AS ret_cost_val
    FROM db_salesitemsreturn sri
    JOIN db_salesreturn sr ON sri.return_id = sr.id
    JOIN db_items i ON sri.item_id = i.id
    WHERE sri.return_qty > 0 {$item_where_sql} {$sr_date_sql}
";
if ($res = $mysqli->query($sr_sql)) {
    if ($row = $res->fetch_assoc()) {
        $sales_ret_summary = $row;
    }
}

// --- Card 5: Stock Adjustments ---
$adj_date_sql = build_date_sql('sa.adjustment_date', $from_date, $to_date);
$adj_summary = ['adj_in' => 0, 'adj_out' => 0, 'adj_net' => 0, 'adj_val' => 0];
$adj_sql = "
    SELECT
        COALESCE(SUM(CASE WHEN sai.adjustment_qty > 0 THEN sai.adjustment_qty ELSE 0 END), 0) AS adj_in,
        COALESCE(SUM(CASE WHEN sai.adjustment_qty < 0 THEN sai.adjustment_qty ELSE 0 END), 0) AS adj_out,
        COALESCE(SUM(sai.adjustment_qty), 0) AS adj_net,
        COALESCE(SUM(sai.adjustment_qty * COALESCE(NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0)), 0) AS adj_val
    FROM db_stockadjustmentitems sai
    JOIN db_stockadjustment sa ON sai.adjustment_id = sa.id
    JOIN db_items i ON sai.item_id = i.id
    WHERE sai.adjustment_qty <> 0 {$item_where_sql} {$adj_date_sql}
";
if ($res = $mysqli->query($adj_sql)) {
    if ($row = $res->fetch_assoc()) {
        $adj_summary = $row;
    }
}

// --- Base Combined Movement Query (Filtered by Item Attributes for Fast Windowing) ---
$base_query = "
    SELECT
        i.id AS item_id,
        i.item_code,
        i.item_name,
        i.sku,
        b.brand_name,
        c.category_name,
        p.purchase_date AS movement_date,
        pi.purchase_qty AS movement_qty,
        COALESCE(pi.total_cost, 0) AS movement_amount,
        'Purchase' AS movement_type,
        NULL AS created_date,
        NULL AS adjustment_id,
        1 AS sort_rank,
        pi.id AS ref_id
    FROM db_purchaseitems pi
    JOIN db_items i ON pi.item_id = i.id
    JOIN db_purchase p ON pi.purchase_id = p.id
    LEFT JOIN db_brands b ON i.brand_id = b.id
    LEFT JOIN db_category c ON i.category_id = c.id
    WHERE pi.purchase_qty > 0 {$item_where_sql}

    UNION ALL

    SELECT
        i.id AS item_id,
        i.item_code,
        i.item_name,
        i.sku,
        b.brand_name,
        c.category_name,
        s.sales_date AS movement_date,
        -si.sales_qty AS movement_qty,
        COALESCE(si.total_cost, 0) AS movement_amount,
        'Sale' AS movement_type,
        s.created_date,
        NULL AS adjustment_id,
        4 AS sort_rank,
        si.id AS ref_id
    FROM db_salesitems si
    JOIN db_items i ON si.item_id = i.id
    JOIN db_sales s ON si.sales_id = s.id
    LEFT JOIN db_brands b ON i.brand_id = b.id
    LEFT JOIN db_category c ON i.category_id = c.id
    WHERE si.sales_qty > 0 {$item_where_sql}

    UNION ALL

    SELECT
        i.id AS item_id,
        i.item_code,
        i.item_name,
        i.sku,
        b.brand_name,
        c.category_name,
        sr.return_date AS movement_date,
        sri.return_qty AS movement_qty,
        COALESCE(sri.total_cost, 0) AS movement_amount,
        'Sales Return' AS movement_type,
        NULL AS created_date,
        NULL AS adjustment_id,
        2 AS sort_rank,
        sri.id AS ref_id
    FROM db_salesitemsreturn sri
    JOIN db_items i ON sri.item_id = i.id
    JOIN db_salesreturn sr ON sri.return_id = sr.id
    LEFT JOIN db_brands b ON i.brand_id = b.id
    LEFT JOIN db_category c ON i.category_id = c.id
    WHERE sri.return_qty > 0 {$item_where_sql}

    UNION ALL

    SELECT
        i.id AS item_id,
        i.item_code,
        i.item_name,
        i.sku,
        b.brand_name,
        c.category_name,
        pr.return_date AS movement_date,
        -pir.return_qty AS movement_qty,
        COALESCE(pir.total_cost, 0) AS movement_amount,
        'Purchase Return' AS movement_type,
        NULL AS created_date,
        NULL AS adjustment_id,
        3 AS sort_rank,
        pir.id AS ref_id
    FROM db_purchaseitemsreturn pir
    JOIN db_items i ON pir.item_id = i.id
    JOIN db_purchasereturn pr ON pir.return_id = pr.id
    LEFT JOIN db_brands b ON i.brand_id = b.id
    LEFT JOIN db_category c ON i.category_id = c.id
    WHERE pir.return_qty > 0 {$item_where_sql}

    UNION ALL

    SELECT
        i.id AS item_id,
        i.item_code,
        i.item_name,
        i.sku,
        b.brand_name,
        c.category_name,
        sa.adjustment_date AS movement_date,
        sai.adjustment_qty AS movement_qty,
        ABS(sai.adjustment_qty) * COALESCE(NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0) AS movement_amount,
        'Adjustment' AS movement_type,
        NULL AS created_date,
        sa.id AS adjustment_id,
        1 AS sort_rank,
        sai.id AS ref_id
    FROM db_stockadjustmentitems sai
    JOIN db_items i ON sai.item_id = i.id
    JOIN db_stockadjustment sa ON sai.adjustment_id = sa.id
    LEFT JOIN db_brands b ON i.brand_id = b.id
    LEFT JOIN db_category c ON i.category_id = c.id
    WHERE sai.adjustment_qty <> 0 {$item_where_sql}
";

// Outer WHERE for Date Range & Movement Type (preserves accurate historical running_total)
$outer_conditions = [];
if ($from_date !== '') {
    $outer_conditions[] = "movement_date >= '{$from_date}'";
}
if ($to_date !== '') {
    $outer_conditions[] = "movement_date <= '{$to_date}'";
}
if ($movement_type_filter !== 'all') {
    $type_esc = $mysqli->real_escape_string($movement_type_filter);
    $outer_conditions[] = "movement_type = '{$type_esc}'";
}
$outer_where_sql = !empty($outer_conditions) ? "WHERE " . implode(" AND ", $outer_conditions) : "";

// --- CSV Export ---
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_sql = "
        SELECT * FROM (
            SELECT
                item_id, item_code, item_name, sku, brand_name, category_name,
                movement_date, movement_type, movement_qty, movement_amount,
                created_date, adjustment_id, sort_rank, ref_id,
                SUM(movement_qty) OVER (PARTITION BY item_id ORDER BY movement_date ASC, sort_rank ASC, ref_id ASC ROWS UNBOUNDED PRECEDING) AS running_total
            FROM ({$base_query}) AS movements
        ) AS final_movements
        {$outer_where_sql}
        ORDER BY {$sort_column} {$sort_direction}, sort_rank {$sort_direction}, ref_id {$sort_direction}
    ";
    $export_res = $mysqli->query($export_sql);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inventory_movement_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['Item Code', 'Item Name', 'SKU', 'Brand', 'Category', 'Date', 'Created Date', 'Movement Type', 'Quantity', 'Value (BDT)', 'Running Total']);
    if ($export_res) {
        while ($erow = $export_res->fetch_assoc()) {
            fputcsv($out, [
                $erow['item_code'],
                $erow['item_name'],
                $erow['sku'],
                $erow['brand_name'] ?? '',
                $erow['category_name'] ?? '',
                $erow['movement_date'],
                !empty($erow['created_date']) ? $erow['created_date'] : '-',
                $erow['movement_type'],
                number_format((float)$erow['movement_qty'], 2, '.', ''),
                number_format((float)$erow['movement_amount'], 2, '.', ''),
                number_format((float)$erow['running_total'], 2, '.', '')
            ]);
        }
    }
    fclose($out);
    exit;
}

// --- Total Count for Pagination ---
$count_query = "SELECT COUNT(*) AS total_records FROM ({$base_query}) AS all_movements {$outer_where_sql}";
$total_result = $mysqli->query($count_query);
$total_records = $total_result ? (int)$total_result->fetch_assoc()['total_records'] : 0;
$total_pages = max(1, (int)ceil($total_records / $results_per_page));
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = max(0, ($page - 1) * $results_per_page);

// --- Main Paginated Query ---
$query = "
    SELECT * FROM (
        SELECT
            item_id, item_code, item_name, sku, brand_name, category_name,
            movement_date, movement_type, movement_qty, movement_amount,
            created_date, adjustment_id, sort_rank, ref_id,
            SUM(movement_qty) OVER (PARTITION BY item_id ORDER BY movement_date ASC, sort_rank ASC, ref_id ASC ROWS UNBOUNDED PRECEDING) AS running_total
        FROM ({$base_query}) AS movements
    ) AS final_movements
    {$outer_where_sql}
    ORDER BY {$sort_column} {$sort_direction}, sort_rank {$sort_direction}, ref_id {$sort_direction}
    LIMIT {$offset}, {$results_per_page}
";
$result = $mysqli->query($query);
if (!$result) {
    die("Query Error: " . $mysqli->error);
}

// --- URL Builder Preserving All Active Filters ---
function build_url($overrides = []) {
    global $raw_search, $results_per_page, $page, $sort_column, $sort_direction;
    global $from_date, $to_date, $date_preset, $movement_type_filter, $brand_id, $category_id, $stock_level;

    $params = [];
    if ($raw_search !== '') $params['search'] = $raw_search;
    if ($from_date !== '') $params['from_date'] = $from_date;
    if ($to_date !== '') $params['to_date'] = $to_date;
    if ($date_preset !== '' && $date_preset !== 'all') $params['date_preset'] = $date_preset;
    if ($movement_type_filter !== 'all') $params['movement_type'] = $movement_type_filter;
    if ($brand_id > 0) $params['brand_id'] = $brand_id;
    if ($category_id > 0) $params['category_id'] = $category_id;
    if ($stock_level !== 'all') $params['stock_level'] = $stock_level;
    $params['per_page'] = $results_per_page;
    $params['page'] = $page;
    $params['sort'] = $sort_column;
    $params['direction'] = strtolower($sort_direction);

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return '?' . http_build_query($params);
}

function build_sort_url($col) {
    global $sort_column, $sort_direction;
    $dir = ($col === $sort_column && $sort_direction === 'ASC') ? 'desc' : 'asc';
    return build_url(['sort' => $col, 'direction' => $dir, 'page' => 1]);
}

function format_compact_currency($num) {
    return '&#2547; ' . number_format((float)$num, 0);
}
?>
<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8" />
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Movement Report</title>
    <link rel="stylesheet" href="./theme/css/font-awesome-4.7.0/css/font-awesome.min.css">
    <style>
        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }
        :root {
            --bg-canvas: #ecf0f5;
            --bg-surface: #ffffff;
            --ink-primary: #222d32;
            --ink-muted: #5f6b7a;
            --border-color: #d2d6de;
            --border-light: #e8ecf1;
            --brand-navy: #06296e;
            --brand-blue: #3c8dbc;
            --status-green: #00a65a;
            --status-blue: #0073b7;
            --status-amber: #f39c12;
            --status-aqua: #00c0ef;
            --status-red: #dd4b39;
            --font-pos: 'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        body {
            font-family: var(--font-pos);
            background-color: var(--bg-canvas);
            color: var(--ink-primary);
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
            padding: 15px;
        }
        .imr-page {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
        }
        /* Page Header matching AdminLTE content-header */
        .page-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        .page-title-wrap h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
            color: var(--ink-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-title-wrap h1 small {
            font-size: 13px;
            font-weight: 400;
            color: var(--ink-muted);
        }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-pos {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 14px;
            font-family: var(--font-pos);
            font-size: 13px;
            font-weight: 600;
            border-radius: 3px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }
        .btn-pos-navy {
            background-color: var(--brand-navy);
            color: #fff;
        }
        .btn-pos-navy:hover { background-color: #093791; color: #fff; }
        .btn-pos-primary {
            background-color: var(--brand-blue);
            color: #fff;
        }
        .btn-pos-primary:hover { background-color: #367fa9; color: #fff; }
        .btn-pos-success {
            background-color: var(--status-green);
            color: #fff;
        }
        .btn-pos-success:hover { background-color: #008d4c; color: #fff; }
        .btn-pos-default {
            background-color: #f4f4f4;
            color: #444;
            border-color: #ddd;
        }
        .btn-pos-default:hover { background-color: #e7e7e7; }

        /* --- KPI Summary Cards Grid --- */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .kpi-card {
            background: var(--bg-surface);
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
            border-top: 3px solid var(--brand-navy);
            padding: 13px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-decoration: none;
            color: inherit;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            position: relative;
        }
        a.kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }
        .kpi-card.is-active {
            box-shadow: 0 0 0 2px var(--brand-navy), 0 4px 10px rgba(6, 41, 110, 0.16);
        }
        .kpi-card.card-stock   { border-top-color: var(--brand-navy); }
        .kpi-card.card-in      { border-top-color: var(--status-green); }
        .kpi-card.card-out     { border-top-color: var(--status-blue); }
        .kpi-card.card-return  { border-top-color: var(--status-amber); }
        .kpi-card.card-adj     { border-top-color: var(--status-aqua); }

        .kpi-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
        }
        .kpi-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--ink-muted);
        }
        .kpi-icon-badge {
            width: 34px;
            height: 34px;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 15px;
            flex-shrink: 0;
        }
        .bg-navy-badge  { background-color: var(--brand-navy); }
        .bg-green-badge { background-color: var(--status-green); }
        .bg-blue-badge  { background-color: var(--status-blue); }
        .bg-amber-badge { background-color: var(--status-amber); }
        .bg-aqua-badge  { background-color: var(--status-aqua); }

        .kpi-qty {
            font-size: 21px;
            font-weight: 700;
            color: var(--ink-primary);
            margin: 6px 0 2px;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            margin-bottom: 6px;
        }
        .val-navy  { color: var(--brand-navy); }
        .val-green { color: var(--status-green); }
        .val-blue  { color: var(--status-blue); }
        .val-amber { color: #d68400; }
        .val-aqua  { color: #0097bc; }

        .kpi-footer {
            font-size: 11.5px;
            color: var(--ink-muted);
            border-top: 1px solid var(--border-light);
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            gap: 6px;
            flex-wrap: wrap;
        }

        /* --- AdminLTE Box Styling --- */
        .pos-box {
            background: var(--bg-surface);
            border-top: 3px solid var(--brand-blue);
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
            margin-bottom: 16px;
        }
        .pos-box-header {
            padding: 10px 15px;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .pos-box-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--ink-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .pos-box-body {
            padding: 15px;
        }

        /* Quick Date Presets */
        .date-presets {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .preset-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            border: 1px solid var(--border-color);
            background: #f8fafc;
            color: var(--ink-primary);
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .preset-pill:hover {
            border-color: var(--brand-blue);
            color: var(--brand-blue);
            background: #eef6fb;
        }
        .preset-pill.active {
            background: var(--brand-navy);
            border-color: var(--brand-navy);
            color: #fff;
        }

        /* Filter Grid */
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .filter-field label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink-primary);
        }
        .pos-input, .pos-select {
            width: 100%;
            height: 34px;
            padding: 6px 10px;
            font-family: var(--font-pos);
            font-size: 13px;
            color: #333;
            background-color: #fff;
            border: 1px solid var(--border-color);
            border-radius: 2px;
            transition: border-color 0.15s ease;
        }
        .pos-input:focus, .pos-select:focus {
            outline: none;
            border-color: var(--brand-blue);
        }
        .filter-actions-row {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .active-filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }
        .filter-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            font-size: 12px;
            background: #eef4fb;
            border: 1px solid #c9dff5;
            color: var(--brand-navy);
            border-radius: 2px;
            font-weight: 600;
        }

        /* Table Controls & Data Table */
        .table-meta-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        .info-text {
            font-size: 13px;
            color: var(--ink-muted);
        }
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e4e7ed;
            border-radius: 2px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            background: #fff;
            font-size: 13px;
        }
        th, td {
            padding: 9px 11px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            vertical-align: middle;
        }
        th {
            background: var(--brand-navy);
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
            font-size: 12.5px;
            position: relative;
        }
        .sortable {
            cursor: pointer;
            padding-right: 22px;
            user-select: none;
        }
        .sortable:hover {
            background-color: #09358c;
        }
        .sort-icon {
            position: absolute;
            right: 7px;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0.9;
        }
        tbody tr:nth-child(even) {
            background-color: #f9fbfd;
        }
        tbody tr:hover {
            background-color: #eef5fc;
        }
        .text-right {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .negative {
            color: var(--status-red);
            font-weight: 700;
        }
        .positive {
            color: var(--status-green);
            font-weight: 700;
        }
        .badge-type {
            display: inline-block;
            padding: 2px 8px;
            font-size: 11.5px;
            font-weight: 600;
            border-radius: 3px;
            white-space: nowrap;
        }
        .badge-purchase   { background: #e6f7ef; color: #008d4c; border: 1px solid #b5e7cf; }
        .badge-sale       { background: #e8f2fa; color: #005b94; border: 1px solid #bdd9f2; }
        .badge-sreturn    { background: #fef4e6; color: #c97b00; border: 1px solid #fad9a5; }
        .badge-preturn    { background: #fdecea; color: #c0392b; border: 1px solid #f5b7b1; }
        .badge-adjustment { background: #e5f8fc; color: #0087a8; border: 1px solid #adeaf7; text-decoration: none; }
        .badge-adjustment:hover { background: #d0f2fa; text-decoration: underline; }
        .item-sub {
            font-size: 11px;
            color: var(--ink-muted);
            display: block;
            margin-top: 1px;
        }
        .no-records {
            text-align: center;
            padding: 36px 15px;
            color: var(--ink-muted);
            font-size: 14px;
        }

        /* Pagination */
        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            margin: 18px 0 4px;
            list-style: none;
            padding: 0;
            gap: 5px;
        }
        .pagination li a, .pagination li span {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 11px;
            font-size: 13px;
            text-decoration: none;
            color: var(--brand-navy);
            border: 1px solid var(--border-color);
            border-radius: 2px;
            background: #fff;
            transition: all 0.15s ease;
        }
        .pagination li a:hover {
            background-color: #eef5fc;
            border-color: var(--brand-blue);
        }
        .pagination .active span {
            background-color: var(--brand-navy);
            color: #fff;
            border-color: var(--brand-navy);
            font-weight: 700;
        }
        .pagination .disabled span {
            color: #9aa5b1;
            background-color: #f8fafc;
            cursor: not-allowed;
        }
        .pagination .ellipsis span {
            border: none;
            background: transparent;
            color: var(--ink-muted);
            padding: 6px 4px;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1200px) {
            .kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .filter-grid {
                grid-template-columns: 1fr;
            }
            .table-wrapper {
                border: none;
            }
            .table-wrapper thead {
                display: none;
            }
            .table-wrapper, .table-wrapper table, .table-wrapper tbody, .table-wrapper tr, .table-wrapper td {
                display: block;
                width: 100%;
            }
            .table-wrapper tr {
                margin-bottom: 12px;
                border: 1px solid var(--border-color);
                border-radius: 3px;
                padding: 6px 10px;
                background: #fff;
            }
            .table-wrapper td {
                text-align: right;
                padding: 7px 6px 7px 46%;
                position: relative;
                border-bottom: 1px solid #f1f3f5;
                word-break: break-word;
                min-height: 32px;
            }
            .table-wrapper td:last-child {
                border-bottom: none;
            }
            .table-wrapper td::before {
                content: attr(data-label);
                position: absolute;
                left: 6px;
                top: 7px;
                width: 42%;
                text-align: left;
                font-weight: 600;
                color: var(--ink-primary);
            }
        }
        @media (max-width: 480px) {
            .kpi-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="imr-page">
    <!-- Top Header Bar -->
    <div class="page-header-bar">
        <div class="page-title-wrap">
            <h1>
                <i class="fa fa-exchange" style="color: var(--brand-navy);"></i>
                Inventory Movement Report
                <small>Stock Valuation, Returns &amp; Date-Wise Audit</small>
            </h1>
        </div>
        <div class="header-actions">
            <a href="<?= build_url(['export' => 'csv', 'page' => null]) ?>" class="btn-pos btn-pos-success">
                <i class="fa fa-file-excel-o"></i> Export CSV
            </a>
            <a href="?per_page=<?= $results_per_page ?>" class="btn-pos btn-pos-default">
                <i class="fa fa-refresh"></i> Reset
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="kpi-grid">
        <!-- Card 1: Current Stock -->
        <div class="kpi-card card-stock">
            <div>
                <div class="kpi-top">
                    <span class="kpi-label">Current Stock (On Hand)</span>
                    <span class="kpi-icon-badge bg-navy-badge"><i class="fa fa-cubes"></i></span>
                </div>
                <div class="kpi-qty"><?= number_format((float)$stock_summary['total_stock_qty']) ?> <small style="font-size:12px;font-weight:600;color:var(--ink-muted);">Pcs</small></div>
                <div class="kpi-value val-navy"><?= format_compact_currency($stock_summary['stock_cost_value']) ?></div>
            </div>
            <div class="kpi-footer">
                <span>MRP: <?= format_compact_currency($stock_summary['stock_mrp_value']) ?></span>
                <span><?= number_format((int)$stock_summary['total_items']) ?> Items</span>
            </div>
        </div>

        <!-- Card 2: Purchased / Stock In -->
        <a href="<?= build_url(['movement_type' => ($movement_type_filter === 'Purchase' ? 'all' : 'Purchase'), 'page' => 1]) ?>"
           class="kpi-card card-in <?= $movement_type_filter === 'Purchase' ? 'is-active' : '' ?>" title="Click to filter Purchase movements">
            <div>
                <div class="kpi-top">
                    <span class="kpi-label">Stock In (Purchased)</span>
                    <span class="kpi-icon-badge bg-green-badge"><i class="fa fa-arrow-circle-down"></i></span>
                </div>
                <div class="kpi-qty"><?= number_format((float)$purchase_summary['pur_qty']) ?> <small style="font-size:12px;font-weight:600;color:var(--ink-muted);">Pcs</small></div>
                <div class="kpi-value val-green"><?= format_compact_currency($purchase_summary['pur_val']) ?></div>
            </div>
            <div class="kpi-footer">
                <span>Pur. Return: <?= number_format((float)$pur_ret_summary['pr_qty']) ?> Pcs</span>
                <span><?= format_compact_currency($pur_ret_summary['pr_val']) ?></span>
            </div>
        </a>

        <!-- Card 3: Sold / Stock Out -->
        <a href="<?= build_url(['movement_type' => ($movement_type_filter === 'Sale' ? 'all' : 'Sale'), 'page' => 1]) ?>"
           class="kpi-card card-out <?= $movement_type_filter === 'Sale' ? 'is-active' : '' ?>" title="Click to filter Sale movements">
            <div>
                <div class="kpi-top">
                    <span class="kpi-label">Stock Out (Sold)</span>
                    <span class="kpi-icon-badge bg-blue-badge"><i class="fa fa-shopping-cart"></i></span>
                </div>
                <div class="kpi-qty"><?= number_format((float)$sales_summary['sale_qty']) ?> <small style="font-size:12px;font-weight:600;color:var(--ink-muted);">Pcs</small></div>
                <div class="kpi-value val-blue"><?= format_compact_currency($sales_summary['sale_val']) ?></div>
            </div>
            <div class="kpi-footer">
                <span>Stock Cost: <?= format_compact_currency($sales_summary['sale_cost_val']) ?></span>
                <span>Outflow</span>
            </div>
        </a>

        <!-- Card 4: Sales Return -->
        <a href="<?= build_url(['movement_type' => ($movement_type_filter === 'Sales Return' ? 'all' : 'Sales Return'), 'page' => 1]) ?>"
           class="kpi-card card-return <?= $movement_type_filter === 'Sales Return' ? 'is-active' : '' ?>" title="Click to filter Sales Return movements">
            <div>
                <div class="kpi-top">
                    <span class="kpi-label">Sales Return (In Stock)</span>
                    <span class="kpi-icon-badge bg-amber-badge"><i class="fa fa-undo"></i></span>
                </div>
                <div class="kpi-qty"><?= number_format((float)$sales_ret_summary['ret_qty']) ?> <small style="font-size:12px;font-weight:600;color:var(--ink-muted);">Pcs</small></div>
                <div class="kpi-value val-amber"><?= format_compact_currency($sales_ret_summary['ret_val']) ?></div>
            </div>
            <div class="kpi-footer">
                <span>Stock Cost: <?= format_compact_currency($sales_ret_summary['ret_cost_val']) ?></span>
                <span>Returned</span>
            </div>
        </a>

        <!-- Card 5: Stock Adjustments -->
        <a href="<?= build_url(['movement_type' => ($movement_type_filter === 'Adjustment' ? 'all' : 'Adjustment'), 'page' => 1]) ?>"
           class="kpi-card card-adj <?= $movement_type_filter === 'Adjustment' ? 'is-active' : '' ?>" title="Click to filter Adjustment movements">
            <div>
                <div class="kpi-top">
                    <span class="kpi-label">Stock Adjustments (Net)</span>
                    <span class="kpi-icon-badge bg-aqua-badge"><i class="fa fa-sliders"></i></span>
                </div>
                <div class="kpi-qty"><?= ($adj_summary['adj_net'] >= 0 ? '+' : '') . number_format((float)$adj_summary['adj_net']) ?> <small style="font-size:12px;font-weight:600;color:var(--ink-muted);">Pcs</small></div>
                <div class="kpi-value val-aqua"><?= format_compact_currency($adj_summary['adj_val']) ?></div>
            </div>
            <div class="kpi-footer">
                <span style="color:var(--status-green);">+<?= number_format((float)$adj_summary['adj_in']) ?></span>
                <span style="color:var(--status-red);"><?= number_format((float)$adj_summary['adj_out']) ?></span>
            </div>
        </a>
    </div>

    <!-- Filters Box -->
    <div class="pos-box">
        <div class="pos-box-header">
            <h3 class="pos-box-title">
                <i class="fa fa-filter" style="color: var(--brand-blue);"></i>
                Date &amp; Product Filters
            </h3>
            <div class="date-presets">
                <?php
                $preset_labels = [
                    'all'        => 'All Time',
                    'today'      => 'Today',
                    '7days'      => 'Last 7 Days',
                    'this_month' => 'This Month',
                    'last_month' => 'Last Month',
                    'this_year'  => 'This Year'
                ];
                foreach ($preset_labels as $pkey => $plabel):
                ?>
                    <a href="<?= build_url(['date_preset' => $pkey, 'from_date' => null, 'to_date' => null, 'page' => 1]) ?>"
                       class="preset-pill <?= $date_preset === $pkey ? 'active' : '' ?>">
                        <?= $plabel ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="pos-box-body">
            <form method="get" action="" id="imrFilterForm">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_column) ?>">
                <input type="hidden" name="direction" value="<?= htmlspecialchars(strtolower($sort_direction)) ?>">
                <input type="hidden" name="date_preset" id="date_preset_input" value="<?= htmlspecialchars($date_preset) ?>">

                <div class="filter-grid">
                    <div class="filter-field">
                        <label for="search_input">Search Item (Code / Name / SKU)</label>
                        <input type="text" id="search_input" name="search" class="pos-input"
                               placeholder="e.g. IT024581 or Clutch Plate..."
                               value="<?= htmlspecialchars($raw_search) ?>">
                    </div>

                    <div class="filter-field">
                        <label for="from_date">From Date</label>
                        <input type="date" id="from_date" name="from_date" class="pos-input"
                               value="<?= htmlspecialchars($from_date) ?>" onchange="document.getElementById('date_preset_input').value='custom'">
                    </div>

                    <div class="filter-field">
                        <label for="to_date">To Date</label>
                        <input type="date" id="to_date" name="to_date" class="pos-input"
                               value="<?= htmlspecialchars($to_date) ?>" onchange="document.getElementById('date_preset_input').value='custom'">
                    </div>

                    <div class="filter-field">
                        <label for="movement_type">Movement Type</label>
                        <select id="movement_type" name="movement_type" class="pos-select">
                            <option value="all" <?= $movement_type_filter === 'all' ? 'selected' : '' ?>>All Movement Types</option>
                            <option value="Purchase" <?= $movement_type_filter === 'Purchase' ? 'selected' : '' ?>>Purchase (Stock In)</option>
                            <option value="Sale" <?= $movement_type_filter === 'Sale' ? 'selected' : '' ?>>Sale (Stock Out)</option>
                            <option value="Sales Return" <?= $movement_type_filter === 'Sales Return' ? 'selected' : '' ?>>Sales Return</option>
                            <option value="Purchase Return" <?= $movement_type_filter === 'Purchase Return' ? 'selected' : '' ?>>Purchase Return</option>
                            <option value="Adjustment" <?= $movement_type_filter === 'Adjustment' ? 'selected' : '' ?>>Adjustment</option>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="brand_id">Brand</label>
                        <select id="brand_id" name="brand_id" class="pos-select">
                            <option value="0">All Brands</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int)$b['id'] ?>" <?= $brand_id === (int)$b['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['brand_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="pos-select">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $category_id === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="stock_level">Current Stock Status</label>
                        <select id="stock_level" name="stock_level" class="pos-select">
                            <option value="all" <?= $stock_level === 'all' ? 'selected' : '' ?>>All Stock Levels</option>
                            <option value="in_stock" <?= $stock_level === 'in_stock' ? 'selected' : '' ?>>In Stock (&ge; 10)</option>
                            <option value="low_stock" <?= $stock_level === 'low_stock' ? 'selected' : '' ?>>Low Stock (1 - 9)</option>
                            <option value="out_of_stock" <?= $stock_level === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (&le; 0)</option>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="per_page">Rows Per Page</label>
                        <select id="per_page" name="per_page" class="pos-select">
                            <?php foreach ($allowed_options as $option): ?>
                                <option value="<?= $option ?>" <?= $results_per_page === $option ? 'selected' : '' ?>>
                                    <?= $option ?> Rows
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filter-actions-row">
                    <div class="active-filter-tags">
                        <?php if ($from_date !== '' || $to_date !== ''): ?>
                            <span class="filter-tag">
                                <i class="fa fa-calendar"></i>
                                Date: <?= $from_date !== '' ? date('d M Y', strtotime($from_date)) : 'Start' ?> &rarr; <?= $to_date !== '' ? date('d M Y', strtotime($to_date)) : 'Today' ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($movement_type_filter !== 'all'): ?>
                            <span class="filter-tag"><i class="fa fa-tag"></i> Type: <?= htmlspecialchars($movement_type_filter) ?></span>
                        <?php endif; ?>
                        <?php if ($raw_search !== ''): ?>
                            <span class="filter-tag"><i class="fa fa-search"></i> Search: <?= htmlspecialchars($raw_search) ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="submit" class="btn-pos btn-pos-primary">
                            <i class="fa fa-search"></i> Apply Filters
                        </button>
                        <a href="?per_page=<?= $results_per_page ?>" class="btn-pos btn-pos-default">
                            <i class="fa fa-times"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Movement Ledger Table Box -->
    <div class="pos-box" style="border-top-color: var(--brand-navy);">
        <div class="pos-box-body">
            <div class="table-meta-bar">
                <div class="info-text">
                    <?php if ($total_records > 0):
                        $start = $offset + 1;
                        $end = min($offset + $results_per_page, $total_records);
                    ?>
                        Showing <strong><?= number_format($start) ?></strong> to <strong><?= number_format($end) ?></strong> of
                        <strong><?= number_format($total_records) ?></strong> movements
                    <?php else: ?>
                        No movement records found for the selected filters.
                    <?php endif; ?>
                </div>
                <div class="info-text">
                    <i class="fa fa-info-circle" style="color:var(--brand-blue);"></i>
                    Click any column header to sort. Running Total shows exact item balance after each entry.
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('item_code') ?>'">
                                Item Code
                                <?php if ($sort_column === 'item_code'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('item_name') ?>'">
                                Item Name
                                <?php if ($sort_column === 'item_name'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th>SKU</th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('movement_date') ?>'">
                                Date
                                <?php if ($sort_column === 'movement_date'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('created_date') ?>'">
                                Created Date
                                <?php if ($sort_column === 'created_date'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('movement_type') ?>'">
                                Movement Type
                                <?php if ($sort_column === 'movement_type'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable text-right" onclick="location.href='<?= build_sort_url('movement_qty') ?>'">
                                Quantity
                                <?php if ($sort_column === 'movement_qty'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable text-right" onclick="location.href='<?= build_sort_url('movement_amount') ?>'">
                                Amount
                                <?php if ($sort_column === 'movement_amount'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable text-right" onclick="location.href='<?= build_sort_url('running_total') ?>'">
                                Running Total
                                <?php if ($sort_column === 'running_total'): ?>
                                    <span class="sort-icon"><?= $sort_direction === 'ASC' ? '&#8593;' : '&#8595;' ?></span>
                                <?php endif; ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows === 0): ?>
                            <tr>
                                <td colspan="9" class="no-records">
                                    <i class="fa fa-inbox" style="font-size:28px;color:#b0bac5;display:block;margin-bottom:8px;"></i>
                                    No inventory movements found for the current filters.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <?php
                                $qty_val = (float)$row['movement_qty'];
                                $qty_class = $qty_val < 0 ? 'negative' : 'positive';
                                $qty_prefix = $qty_val > 0 ? '+' : '';
                                $total_class = (float)$row['running_total'] < 0 ? 'negative' : 'positive';
                                $created_date = !empty($row['created_date']) ? date('d M Y', strtotime($row['created_date'])) : '-';
                                $mtype = $row['movement_type'];

                                $badge_class = 'badge-purchase';
                                if ($mtype === 'Sale') $badge_class = 'badge-sale';
                                elseif ($mtype === 'Sales Return') $badge_class = 'badge-sreturn';
                                elseif ($mtype === 'Purchase Return') $badge_class = 'badge-preturn';
                                elseif ($mtype === 'Adjustment') $badge_class = 'badge-adjustment';

                                if ($mtype === 'Adjustment' && !empty($row['adjustment_id'])) {
                                    $type_html = '<a href="./stock_adjustment/details/' . (int)$row['adjustment_id'] . '" class="badge-type ' . $badge_class . '" target="_blank" title="View Adjustment Details">' . htmlspecialchars($mtype) . ' <i class="fa fa-external-link"></i></a>';
                                } else {
                                    $type_html = '<span class="badge-type ' . $badge_class . '">' . htmlspecialchars($mtype) . '</span>';
                                }
                                ?>
                                <tr>
                                    <td data-label="Item Code"><strong><?= htmlspecialchars($row['item_code']) ?></strong></td>
                                    <td data-label="Item Name">
                                        <?= htmlspecialchars($row['item_name']) ?>
                                        <?php if (!empty($row['brand_name']) || !empty($row['category_name'])): ?>
                                            <span class="item-sub">
                                                <?= htmlspecialchars(trim(($row['brand_name'] ?? '') . (!empty($row['brand_name']) && !empty($row['category_name']) ? ' / ' : '') . ($row['category_name'] ?? ''))) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="SKU"><?= htmlspecialchars($row['sku'] ?: '-') ?></td>
                                    <td data-label="Date"><?= date('d M Y', strtotime($row['movement_date'])) ?></td>
                                    <td data-label="Created Date"><?= $created_date ?></td>
                                    <td data-label="Movement Type"><?= $type_html ?></td>
                                    <td data-label="Quantity" class="text-right <?= $qty_class ?>"><?= $qty_prefix . number_format($qty_val, 2) ?></td>
                                    <td data-label="Amount" class="text-right">&#2547; <?= number_format((float)$row['movement_amount'], 2) ?></td>
                                    <td data-label="Running Total" class="text-right <?= $total_class ?>"><strong><?= number_format((float)$row['running_total'], 2) ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <?php
                $win_start = max(1, $page - 2);
                $win_end = min($total_pages, $page + 2);
                ?>
                <ul class="pagination">
                    <li class="<?= $page <= 1 ? 'disabled' : '' ?>">
                        <?php if ($page > 1): ?>
                            <a href="<?= build_url(['page' => $page - 1]) ?>"><i class="fa fa-angle-left"></i> Prev</a>
                        <?php else: ?>
                            <span><i class="fa fa-angle-left"></i> Prev</span>
                        <?php endif; ?>
                    </li>

                    <?php if ($win_start > 1): ?>
                        <li><a href="<?= build_url(['page' => 1]) ?>">1</a></li>
                        <?php if ($win_start > 2): ?>
                            <li class="ellipsis"><span>...</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $win_start; $i <= $win_end; $i++): ?>
                        <?php if ($i === $page): ?>
                            <li class="active"><span><?= $i ?></span></li>
                        <?php else: ?>
                            <li><a href="<?= build_url(['page' => $i]) ?>"><?= $i ?></a></li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($win_end < $total_pages): ?>
                        <?php if ($win_end < $total_pages - 1): ?>
                            <li class="ellipsis"><span>...</span></li>
                        <?php endif; ?>
                        <li><a href="<?= build_url(['page' => $total_pages]) ?>"><?= number_format($total_pages) ?></a></li>
                    <?php endif; ?>

                    <li class="<?= $page >= $total_pages ? 'disabled' : '' ?>">
                        <?php if ($page < $total_pages): ?>
                            <a href="<?= build_url(['page' => $page + 1]) ?>">Next <i class="fa fa-angle-right"></i></a>
                        <?php else: ?>
                            <span>Next <i class="fa fa-angle-right"></i></span>
                        <?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
