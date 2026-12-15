<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_csr_report"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
$mysqli = new mysqli(APP_DB_HOST, APP_DB_USER, APP_DB_PASS, APP_DB_NAME);
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// --- Filter Inputs & Defaults (All via GET so pagination & exports never lose state) ---
$allowed_per_page = [20, 50, 100, 500, 1000];
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
if (!in_array($per_page, $allowed_per_page, true)) {
    $per_page = 50;
}
$current_page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);

$valid_presets = ['all', 'today', '7days', 'this_month', 'last_month', 'this_year', 'custom'];
$date_preset = isset($_GET['date_preset']) && in_array($_GET['date_preset'], $valid_presets, true) ? $_GET['date_preset'] : '';

$start_date = isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date']) ? $_GET['start_date'] : '';
$end_date   = isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date']) ? $_GET['end_date'] : '';

// Default to Last 30 Days on fresh page load (so data displays immediately without empty screen)
if ($date_preset === '' && $start_date === '' && $end_date === '') {
    $date_preset = '30days_default';
    $start_date = date('Y-m-d', strtotime('-29 days'));
    $end_date = date('Y-m-d');
} elseif ($date_preset !== '' && $date_preset !== 'custom' && $date_preset !== '30days_default') {
    $today = date('Y-m-d');
    switch ($date_preset) {
        case 'today':
            $start_date = $today;
            $end_date = $today;
            break;
        case '7days':
            $start_date = date('Y-m-d', strtotime('-6 days'));
            $end_date = $today;
            break;
        case 'this_month':
            $start_date = date('Y-m-01');
            $end_date = date('Y-m-t');
            break;
        case 'last_month':
            $start_date = date('Y-m-01', strtotime('first day of last month'));
            $end_date = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'this_year':
            $start_date = date('Y-01-01');
            $end_date = $today;
            break;
        case 'all':
        default:
            $start_date = '';
            $end_date = '';
            break;
    }
} elseif ($date_preset === '') {
    $date_preset = 'custom';
}

$customer_id = isset($_GET['customer_id']) && is_numeric($_GET['customer_id']) && (int)$_GET['customer_id'] > 0 ? (int)$_GET['customer_id'] : 0;
$raw_search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_esc = $mysqli->real_escape_string($raw_search);

$valid_pay_statuses = ['all', 'Paid', 'Partial', 'Unpaid'];
$payment_status = isset($_GET['payment_status']) && in_array($_GET['payment_status'], $valid_pay_statuses, true) ? $_GET['payment_status'] : 'all';

// Sorting
$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'sales_date';
$sort_dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'ASC' : 'DESC';
$sort_map = [
    'customer_name' => 'c.customer_name',
    'sales_code'    => 's.sales_code',
    'sales_date'    => 's.sales_date',
    'item_name'     => 'i.item_name',
    'sales_qty'     => 'si.sales_qty',
    'total_cost'    => 'si.total_cost',
    'payment_date'  => 'sp.payment_date'
];
if (!array_key_exists($sort_column, $sort_map)) {
    $sort_column = 'sales_date';
}
$order_sql = $sort_map[$sort_column] . ' ' . $sort_dir . ', s.id DESC, si.id ASC';

// --- Fetch Active Customers for Dropdown ---
$customers = [];
$cust_res = $mysqli->query("SELECT id, customer_name, mobile FROM db_customers WHERE status = 1 ORDER BY customer_name ASC");
if ($cust_res) {
    while ($crow = $cust_res->fetch_assoc()) {
        $customers[] = $crow;
    }
}

// --- Build WHERE Clause ---
$where_parts = ["1=1"];
if ($start_date !== '') {
    $where_parts[] = "s.sales_date >= '{$start_date}'";
}
if ($end_date !== '') {
    $where_parts[] = "s.sales_date <= '{$end_date}'";
}
if ($customer_id > 0) {
    $where_parts[] = "s.customer_id = {$customer_id}";
}
if ($payment_status !== 'all') {
    $ps_esc = $mysqli->real_escape_string($payment_status);
    $where_parts[] = "s.payment_status = '{$ps_esc}'";
}
if ($raw_search !== '') {
    $where_parts[] = "(c.customer_name LIKE '%{$search_esc}%' OR c.mobile LIKE '%{$search_esc}%' OR s.sales_code LIKE '%{$search_esc}%' OR i.item_name LIKE '%{$search_esc}%' OR i.item_code LIKE '%{$search_esc}%')";
}
$where_sql = implode(" AND ", $where_parts);

// Aggregated Subqueries (Prevents duplicate rows when an invoice has multiple payments or returns!)
$join_sql = "
    FROM db_sales s
    JOIN db_salesitems si ON s.id = si.sales_id
    JOIN db_items i ON si.item_id = i.id
    JOIN db_customers c ON s.customer_id = c.id
    LEFT JOIN (
        SELECT
            sales_id,
            MAX(payment_date) AS payment_date,
            GROUP_CONCAT(DISTINCT NULLIF(TRIM(payment_type), '') ORDER BY id SEPARATOR ', ') AS payment_type,
            SUM(payment) AS payment_amount,
            GROUP_CONCAT(DISTINCT NULLIF(TRIM(payment_note), '') SEPARATOR '; ') AS payment_note
        FROM db_salespayments
        GROUP BY sales_id
    ) sp ON s.id = sp.sales_id
    LEFT JOIN (
        SELECT
            sales_id,
            SUM(grand_total) AS return_amount,
            SUM(paid_amount) AS return_paid_amount
        FROM db_salesreturn
        GROUP BY sales_id
    ) sr ON s.id = sr.sales_id
";

// --- Summary KPIs Across FULL Filtered Dataset ---
$line_stats = [
    'total_records' => 0,
    'unique_customers' => 0,
    'unique_invoices' => 0,
    'total_qty' => 0,
    'total_sales_amount' => 0,
    'total_discount' => 0
];
$line_stats_sql = "
    SELECT
        COUNT(*) AS total_records,
        COUNT(DISTINCT s.customer_id) AS unique_customers,
        COUNT(DISTINCT s.id) AS unique_invoices,
        COALESCE(SUM(si.sales_qty), 0) AS total_qty,
        COALESCE(SUM(si.total_cost), 0) AS total_sales_amount,
        COALESCE(SUM(si.discount_amt), 0) AS total_discount
    FROM db_sales s
    JOIN db_salesitems si ON s.id = si.sales_id
    JOIN db_items i ON si.item_id = i.id
    JOIN db_customers c ON s.customer_id = c.id
    WHERE {$where_sql}
";
if ($res = $mysqli->query($line_stats_sql)) {
    if ($row = $res->fetch_assoc()) {
        $line_stats = $row;
    }
}

$inv_stats = [
    'total_grand_total' => 0,
    'total_paid_amount' => 0,
    'total_due_amount' => 0,
    'total_return_amount' => 0
];
$inv_stats_sql = "
    SELECT
        COALESCE(SUM(inv.grand_total), 0) AS total_grand_total,
        COALESCE(SUM(inv.paid_amount), 0) AS total_paid_amount,
        COALESCE(SUM(GREATEST(inv.grand_total - inv.paid_amount, 0)), 0) AS total_due_amount,
        COALESCE(SUM(inv.return_amount), 0) AS total_return_amount
    FROM (
        SELECT DISTINCT
            s.id,
            COALESCE(s.grand_total, 0) AS grand_total,
            COALESCE(s.paid_amount, 0) AS paid_amount,
            COALESCE(sr.return_amount, 0) AS return_amount
        FROM db_sales s
        JOIN db_salesitems si ON s.id = si.sales_id
        JOIN db_items i ON si.item_id = i.id
        JOIN db_customers c ON s.customer_id = c.id
        LEFT JOIN (
            SELECT sales_id, SUM(grand_total) AS return_amount
            FROM db_salesreturn
            GROUP BY sales_id
        ) sr ON s.id = sr.sales_id
        WHERE {$where_sql}
    ) AS inv
";
if ($res = $mysqli->query($inv_stats_sql)) {
    if ($row = $res->fetch_assoc()) {
        $inv_stats = $row;
    }
}

$total_records = (int)$line_stats['total_records'];
$total_pages = max(1, (int)ceil($total_records / $per_page));
if ($current_page > $total_pages) {
    $current_page = $total_pages;
}
$offset = max(0, ($current_page - 1) * $per_page);

// --- Select Columns ---
$select_sql = "
    SELECT
        s.id AS sales_id,
        c.id AS customer_id,
        c.customer_name,
        c.mobile,
        s.sales_code,
        s.sales_date,
        s.payment_status,
        COALESCE(s.grand_total, 0) AS invoice_grand_total,
        COALESCE(s.paid_amount, 0) AS invoice_paid_amount,
        i.item_name,
        i.item_code,
        si.description,
        COALESCE(si.sales_qty, 0) AS sales_qty,
        COALESCE(si.price_per_unit, 0) AS price_per_unit,
        COALESCE(si.total_cost, 0) AS total_cost,
        COALESCE(si.discount_amt, 0) AS discount_amt,
        sp.payment_date,
        sp.payment_type,
        COALESCE(sp.payment_amount, 0) AS payment_amount,
        sp.payment_note,
        COALESCE(sr.return_amount, 0) AS return_amount,
        COALESCE(sr.return_paid_amount, 0) AS return_paid_amount
    {$join_sql}
    WHERE {$where_sql}
    ORDER BY {$order_sql}
";

// --- Handle Full Exports (Excel / CSV) ---
if (isset($_GET['export']) && in_array($_GET['export'], ['excel', 'csv'], true)) {
    $exp_res = $mysqli->query($select_sql);
    $rows = [];
    if ($exp_res) {
        while ($er = $exp_res->fetch_assoc()) {
            $rows[] = $er;
        }
    }
    if ($_GET['export'] === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="customer_wise_sales_report_' . date('Y-m-d') . '.xls"');
        echo "\xEF\xBB\xBF";
        echo "<table border='1'>";
        echo "<tr>
                <th>Customer Name</th>
                <th>Mobile</th>
                <th>Sales Code</th>
                <th>Sales Date</th>
                <th>Payment Status</th>
                <th>Item Code</th>
                <th>Item Name</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Price Per Unit</th>
                <th>Discount Amount</th>
                <th>Total Cost</th>
                <th>Invoice Paid</th>
                <th>Payment Date</th>
                <th>Payment Type</th>
                <th>Payment Amount</th>
                <th>Payment Note</th>
                <th>Return Amount</th>
              </tr>";
        if (!empty($rows)) {
            foreach ($rows as $row) {
                echo "<tr>
                        <td>" . htmlspecialchars($row['customer_name'] ?? '') . "</td>
                        <td>" . htmlspecialchars($row['mobile'] ?? '') . "</td>
                        <td>" . htmlspecialchars($row['sales_code'] ?? '') . "</td>
                        <td>" . date('d-m-Y', strtotime($row['sales_date'])) . "</td>
                        <td>" . htmlspecialchars($row['payment_status'] ?? '') . "</td>
                        <td>" . htmlspecialchars($row['item_code'] ?? '') . "</td>
                        <td>" . htmlspecialchars($row['item_name'] ?? '') . "</td>
                        <td>" . htmlspecialchars($row['description'] ?? '') . "</td>
                        <td>" . number_format((float)$row['sales_qty'], 2, '.', '') . "</td>
                        <td>" . number_format((float)$row['price_per_unit'], 2, '.', '') . "</td>
                        <td>" . number_format((float)$row['discount_amt'], 2, '.', '') . "</td>
                        <td>" . number_format((float)$row['total_cost'], 2, '.', '') . "</td>
                        <td>" . number_format((float)$row['invoice_paid_amount'], 2, '.', '') . "</td>
                        <td>" . (!empty($row['payment_date']) ? date('d-m-Y', strtotime($row['payment_date'])) : '') . "</td>
                        <td>" . htmlspecialchars($row['payment_type'] ?? '') . "</td>
                        <td>" . number_format((float)$row['payment_amount'], 2, '.', '') . "</td>
                        <td>" . htmlspecialchars($row['payment_note'] ?? '') . "</td>
                        <td>" . number_format((float)$row['return_amount'], 2, '.', '') . "</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='18'>No data found for the selected filters.</td></tr>";
        }
        echo "</table>";
        exit;
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="customer_wise_sales_report_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, [
            'Customer Name', 'Mobile', 'Sales Code', 'Sales Date', 'Payment Status',
            'Item Code', 'Item Name', 'Description', 'Quantity', 'Price Per Unit',
            'Discount Amount', 'Total Cost', 'Invoice Paid', 'Payment Date',
            'Payment Type', 'Payment Amount', 'Payment Note', 'Return Amount'
        ]);
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['customer_name'] ?? '',
                $row['mobile'] ?? '',
                $row['sales_code'] ?? '',
                date('d-m-Y', strtotime($row['sales_date'])),
                $row['payment_status'] ?? '',
                $row['item_code'] ?? '',
                $row['item_name'] ?? '',
                $row['description'] ?? '',
                number_format((float)$row['sales_qty'], 2, '.', ''),
                number_format((float)$row['price_per_unit'], 2, '.', ''),
                number_format((float)$row['discount_amt'], 2, '.', ''),
                number_format((float)$row['total_cost'], 2, '.', ''),
                number_format((float)$row['invoice_paid_amount'], 2, '.', ''),
                !empty($row['payment_date']) ? date('d-m-Y', strtotime($row['payment_date'])) : '',
                $row['payment_type'] ?? '',
                number_format((float)$row['payment_amount'], 2, '.', ''),
                $row['payment_note'] ?? '',
                number_format((float)$row['return_amount'], 2, '.', '')
            ]);
        }
        fclose($out);
        exit;
    }
}

// --- Fetch Paginated Rows ---
$sales_data = [];
$paginated_sql = $select_sql . " LIMIT {$per_page} OFFSET {$offset}";
$result = $mysqli->query($paginated_sql);
if (!$result) {
    die("Query failed: " . $mysqli->error);
}
while ($row = $result->fetch_assoc()) {
    $sales_data[] = $row;
}

// --- URL Builder ---
function build_url($overrides = []) {
    global $start_date, $end_date, $date_preset, $customer_id, $raw_search, $payment_status, $per_page, $current_page, $sort_column, $sort_dir;
    $params = [];
    if ($start_date !== '') $params['start_date'] = $start_date;
    if ($end_date !== '') $params['end_date'] = $end_date;
    if ($date_preset !== '') $params['date_preset'] = $date_preset;
    if ($customer_id > 0) $params['customer_id'] = $customer_id;
    if ($raw_search !== '') $params['search'] = $raw_search;
    if ($payment_status !== 'all') $params['payment_status'] = $payment_status;
    $params['per_page'] = $per_page;
    $params['page'] = $current_page;
    $params['sort'] = $sort_column;
    $params['dir'] = strtolower($sort_dir);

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
    global $sort_column, $sort_dir;
    $dir = ($col === $sort_column && $sort_dir === 'ASC') ? 'desc' : 'asc';
    return build_url(['sort' => $col, 'dir' => $dir, 'page' => 1]);
}
?>
<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Wise Sales Report</title>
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
            --status-amber: #f39c12;
            --status-aqua: #00c0ef;
            --status-red: #dd4b39;
            --font-pos: 'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { max-width: 100%; overflow-x: hidden; }
        body {
            font-family: var(--font-pos);
            background: var(--bg-canvas);
            color: var(--ink-primary);
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
            padding: 15px;
        }
        .csr-page { width: 100%; max-width: 100%; margin: 0 auto; }

        .page-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        .page-header-bar h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-header-bar h1 small {
            font-size: 13px;
            font-weight: 400;
            color: var(--ink-muted);
        }
        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn-pos {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 13px;
            font-family: var(--font-pos);
            font-size: 13px;
            font-weight: 600;
            border-radius: 3px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease;
            white-space: nowrap;
        }
        .btn-pos-primary { background: var(--brand-blue); color: #fff; }
        .btn-pos-primary:hover { background: #367fa9; color: #fff; }
        .btn-pos-navy { background: var(--brand-navy); color: #fff; }
        .btn-pos-navy:hover { background: #093791; color: #fff; }
        .btn-pos-success { background: var(--status-green); color: #fff; }
        .btn-pos-success:hover { background: #008d4c; color: #fff; }
        .btn-pos-default { background: #f4f4f4; color: #444; border-color: #ddd; }
        .btn-pos-default:hover { background: #e7e7e7; }

        /* KPI Summary Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .kpi-card {
            background: var(--bg-surface);
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            border-top: 3px solid var(--brand-navy);
            padding: 13px 15px;
        }
        .kpi-card.c-navy  { border-top-color: var(--brand-navy); }
        .kpi-card.c-blue  { border-top-color: var(--brand-blue); }
        .kpi-card.c-green { border-top-color: var(--status-green); }
        .kpi-card.c-amber { border-top-color: var(--status-amber); }
        .kpi-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
        }
        .kpi-label {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--ink-muted);
            letter-spacing: 0.3px;
        }
        .kpi-icon {
            width: 32px;
            height: 32px;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 14px;
            flex-shrink: 0;
        }
        .kpi-main {
            font-size: 20px;
            font-weight: 700;
            margin: 6px 0 3px;
            font-variant-numeric: tabular-nums;
            color: var(--ink-primary);
        }
        .kpi-sub {
            font-size: 12px;
            color: var(--ink-muted);
            border-top: 1px solid var(--border-light);
            padding-top: 6px;
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* AdminLTE Box */
        .pos-box {
            background: var(--bg-surface);
            border-top: 3px solid var(--brand-blue);
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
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
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .pos-box-body { padding: 15px; }

        .date-presets {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .preset-pill {
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            border: 1px solid var(--border-color);
            background: #f8fafc;
            color: var(--ink-primary);
            text-decoration: none;
        }
        .preset-pill:hover { border-color: var(--brand-blue); color: var(--brand-blue); }
        .preset-pill.active { background: var(--brand-navy); border-color: var(--brand-navy); color: #fff; }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 2px;
        }
        .pos-input:focus, .pos-select:focus { outline: none; border-color: var(--brand-blue); }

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
        .period-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: #eef4fb;
            border: 1px solid #c9dff5;
            color: var(--brand-navy);
            border-radius: 3px;
            font-size: 12.5px;
            font-weight: 600;
        }

        /* Table */
        .table-meta-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        .info-text { font-size: 13px; color: var(--ink-muted); }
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
            font-size: 12.5px;
        }
        th, td {
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            vertical-align: middle;
        }
        th {
            background: var(--brand-navy);
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
            position: relative;
        }
        .sortable { cursor: pointer; padding-right: 20px; user-select: none; }
        .sortable:hover { background: #09358c; }
        .sort-icon { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); }
        tbody tr:nth-child(even) { background: #f9fbfd; }
        tbody tr:hover { background: #eef5fc; }
        .text-right { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .text-center { text-align: center; }

        .pay-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .pay-paid { background: #e6f7ef; color: #008d4c; border: 1px solid #b5e7cf; }
        .pay-partial { background: #fef4e6; color: #c97b00; border: 1px solid #fad9a5; }
        .pay-unpaid { background: #fdecea; color: #c0392b; border: 1px solid #f5b7b1; }
        .sub-meta { display: block; font-size: 11px; color: var(--ink-muted); }
        .no-records { text-align: center; padding: 36px 15px; color: var(--ink-muted); }

        /* Pagination */
        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            margin: 16px 0 4px;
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
        }
        .pagination li a:hover { background: #eef5fc; border-color: var(--brand-blue); }
        .pagination .active span { background: var(--brand-navy); color: #fff; border-color: var(--brand-navy); font-weight: 700; }
        .pagination .disabled span { color: #9aa5b1; background: #f8fafc; cursor: not-allowed; }
        .pagination .ellipsis span { border: none; background: transparent; color: var(--ink-muted); padding: 6px 4px; }

        .toast-msg {
            position: fixed;
            top: 16px;
            right: 16px;
            background: var(--status-green);
            color: #fff;
            padding: 10px 16px;
            border-radius: 3px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            display: none;
            z-index: 9999;
            font-weight: 600;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .pos-box { box-shadow: none; border: none; }
            .table-wrapper { overflow: visible; border: none; }
            th { background: #eee !important; color: #000 !important; border: 1px solid #000 !important; }
            td { border: 1px solid #ccc !important; }
        }
        @media (max-width: 1100px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 680px) {
            body { padding: 10px; }
            .kpi-grid, .filter-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="csr-page">
    <!-- Top Bar -->
    <div class="page-header-bar no-print">
        <div>
            <h1>
                <i class="fa fa-users" style="color: var(--brand-navy);"></i>
                Customer Wise Sales Report
                <small>Sales, Items &amp; Payment Breakdown</small>
            </h1>
        </div>
        <div class="header-actions">
            <a href="<?= build_url(['export' => 'excel', 'page' => null]) ?>" class="btn-pos btn-pos-success">
                <i class="fa fa-file-excel-o"></i> Excel
            </a>
            <a href="<?= build_url(['export' => 'csv', 'page' => null]) ?>" class="btn-pos btn-pos-primary">
                <i class="fa fa-file-text-o"></i> CSV
            </a>
            <button type="button" class="btn-pos btn-pos-navy" onclick="copyTableData()">
                <i class="fa fa-copy"></i> Copy
            </button>
            <button type="button" class="btn-pos btn-pos-default" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>

    <!-- Full-Range KPI Summary Cards -->
    <div class="kpi-grid">
        <div class="kpi-card c-navy">
            <div class="kpi-top">
                <span class="kpi-label">Total Sales Value</span>
                <span class="kpi-icon" style="background:var(--brand-navy);"><i class="fa fa-money"></i></span>
            </div>
            <div class="kpi-main">&#2547; <?= number_format((float)$line_stats['total_sales_amount'], 2) ?></div>
            <div class="kpi-sub">
                <span>Qty: <strong><?= number_format((float)$line_stats['total_qty']) ?> Pcs</strong></span>
                <span><?= number_format((int)$line_stats['total_records']) ?> Items</span>
            </div>
        </div>

        <div class="kpi-card c-blue">
            <div class="kpi-top">
                <span class="kpi-label">Customers &amp; Invoices</span>
                <span class="kpi-icon" style="background:var(--brand-blue);"><i class="fa fa-users"></i></span>
            </div>
            <div class="kpi-main"><?= number_format((int)$line_stats['unique_customers']) ?> <small style="font-size:13px;font-weight:600;color:var(--ink-muted);">Customers</small></div>
            <div class="kpi-sub">
                <span>Invoices: <strong><?= number_format((int)$line_stats['unique_invoices']) ?></strong></span>
                <span>Grand: &#2547; <?= number_format((float)$inv_stats['total_grand_total'], 0) ?></span>
            </div>
        </div>

        <div class="kpi-card c-green">
            <div class="kpi-top">
                <span class="kpi-label">Collected (Invoice Paid)</span>
                <span class="kpi-icon" style="background:var(--status-green);"><i class="fa fa-check-circle"></i></span>
            </div>
            <div class="kpi-main" style="color:var(--status-green);">&#2547; <?= number_format((float)$inv_stats['total_paid_amount'], 2) ?></div>
            <div class="kpi-sub">
                <span>Due: <strong style="color:var(--status-red);">&#2547; <?= number_format((float)$inv_stats['total_due_amount'], 2) ?></strong></span>
                <span>Invoice Basis</span>
            </div>
        </div>

        <div class="kpi-card c-amber">
            <div class="kpi-top">
                <span class="kpi-label">Discounts &amp; Returns</span>
                <span class="kpi-icon" style="background:var(--status-amber);"><i class="fa fa-undo"></i></span>
            </div>
            <div class="kpi-main" style="color:#d68400;">&#2547; <?= number_format((float)$inv_stats['total_return_amount'], 2) ?></div>
            <div class="kpi-sub">
                <span>Line Discount: <strong>&#2547; <?= number_format((float)$line_stats['total_discount'], 2) ?></strong></span>
                <span>Returned</span>
            </div>
        </div>
    </div>

    <!-- Filter Panel (GET Method) -->
    <div class="pos-box no-print">
        <div class="pos-box-header">
            <h3 class="pos-box-title">
                <i class="fa fa-filter" style="color:var(--brand-blue);"></i>
                Filter Options
            </h3>
            <div class="date-presets">
                <?php
                $presets = [
                    'all'        => 'All Time',
                    'today'      => 'Today',
                    '7days'      => 'Last 7 Days',
                    'this_month' => 'This Month',
                    'last_month' => 'Last Month',
                    'this_year'  => 'This Year'
                ];
                foreach ($presets as $pk => $pl):
                ?>
                    <a href="<?= build_url(['date_preset' => $pk, 'start_date' => null, 'end_date' => null, 'page' => 1]) ?>"
                       class="preset-pill <?= $date_preset === $pk ? 'active' : '' ?>">
                        <?= $pl ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="pos-box-body">
            <form method="get" action="" id="csrFilterForm">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_column) ?>">
                <input type="hidden" name="dir" value="<?= htmlspecialchars(strtolower($sort_dir)) ?>">
                <input type="hidden" name="date_preset" id="date_preset_input" value="<?= htmlspecialchars($date_preset) ?>">

                <div class="filter-grid">
                    <div class="filter-field">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="pos-input"
                               value="<?= htmlspecialchars($start_date) ?>" onchange="document.getElementById('date_preset_input').value='custom'">
                    </div>

                    <div class="filter-field">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="pos-input"
                               value="<?= htmlspecialchars($end_date) ?>" onchange="document.getElementById('date_preset_input').value='custom'">
                    </div>

                    <div class="filter-field">
                        <label for="customer_id">Customer</label>
                        <select id="customer_id" name="customer_id" class="pos-select">
                            <option value="0">All Customers</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $customer_id === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['customer_name'] . (!empty($c['mobile']) ? ' (' . $c['mobile'] . ')' : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="search_input">Search (Customer / Invoice / Item)</label>
                        <input type="text" id="search_input" name="search" class="pos-input"
                               placeholder="Customer name, SL code, item code..."
                               value="<?= htmlspecialchars($raw_search) ?>">
                    </div>

                    <div class="filter-field">
                        <label for="payment_status">Payment Status</label>
                        <select id="payment_status" name="payment_status" class="pos-select">
                            <option value="all" <?= $payment_status === 'all' ? 'selected' : '' ?>>All Payment Status</option>
                            <option value="Paid" <?= $payment_status === 'Paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="Partial" <?= $payment_status === 'Partial' ? 'selected' : '' ?>>Partial</option>
                            <option value="Unpaid" <?= $payment_status === 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="per_page">Rows Per Page</label>
                        <select id="per_page" name="per_page" class="pos-select">
                            <?php foreach ($allowed_per_page as $opt): ?>
                                <option value="<?= $opt ?>" <?= $per_page === $opt ? 'selected' : '' ?>><?= $opt ?> Rows</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filter-actions-row">
                    <div>
                        <span class="period-badge">
                            <i class="fa fa-calendar"></i>
                            Period: <?= $start_date !== '' ? date('d M Y', strtotime($start_date)) : 'Beginning' ?> &rarr; <?= $end_date !== '' ? date('d M Y', strtotime($end_date)) : 'Today' ?>
                        </span>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="submit" class="btn-pos btn-pos-primary">
                            <i class="fa fa-search"></i> Generate Report
                        </button>
                        <a href="?date_preset=all" class="btn-pos btn-pos-default">
                            <i class="fa fa-refresh"></i> Show All Time
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="pos-box" style="border-top-color: var(--brand-navy);">
        <div class="pos-box-body">
            <div class="table-meta-bar">
                <div class="info-text">
                    <?php if ($total_records > 0):
                        $start_row = $offset + 1;
                        $end_row = min($offset + $per_page, $total_records);
                    ?>
                        Showing <strong><?= number_format($start_row) ?></strong> to <strong><?= number_format($end_row) ?></strong> of
                        <strong><?= number_format($total_records) ?></strong> records
                    <?php else: ?>
                        No sales records found for this filter.
                    <?php endif; ?>
                </div>
                <div class="info-text no-print">
                    <i class="fa fa-info-circle" style="color:var(--brand-blue);"></i>
                    Invoice payments &amp; returns are aggregated per invoice (no duplicate rows).
                </div>
            </div>

            <div class="table-wrapper">
                <table id="csrDataTable">
                    <thead>
                        <tr>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('customer_name') ?>'">
                                Customer
                                <?php if ($sort_column === 'customer_name'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('sales_code') ?>'">
                                Invoice
                                <?php if ($sort_column === 'sales_code'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('sales_date') ?>'">
                                Sales Date
                                <?php if ($sort_column === 'sales_date'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('item_name') ?>'">
                                Item
                                <?php if ($sort_column === 'item_name'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th>Description</th>
                            <th class="sortable text-right" onclick="location.href='<?= build_sort_url('sales_qty') ?>'">
                                Qty
                                <?php if ($sort_column === 'sales_qty'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Discount</th>
                            <th class="sortable text-right" onclick="location.href='<?= build_sort_url('total_cost') ?>'">
                                Line Total
                                <?php if ($sort_column === 'total_cost'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="text-center">Status</th>
                            <th class="sortable" onclick="location.href='<?= build_sort_url('payment_date') ?>'">
                                Payment Info
                                <?php if ($sort_column === 'payment_date'): ?><span class="sort-icon"><?= $sort_dir === 'ASC' ? '&#8593;' : '&#8595;' ?></span><?php endif; ?>
                            </th>
                            <th class="text-right">Invoice Paid</th>
                            <th class="text-right">Return Amt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales_data)): ?>
                            <tr>
                                <td colspan="13" class="no-records">
                                    <i class="fa fa-inbox" style="font-size:26px;color:#b0bac5;display:block;margin-bottom:8px;"></i>
                                    No sales data found for this date range. Try selecting <strong>All Time</strong> or another date range.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales_data as $row): ?>
                                <?php
                                $ps = $row['payment_status'] ?? 'Unpaid';
                                $pbadge = 'pay-unpaid';
                                if (strcasecmp($ps, 'Paid') === 0) $pbadge = 'pay-paid';
                                elseif (strcasecmp($ps, 'Partial') === 0) $pbadge = 'pay-partial';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row['customer_name'] ?? '') ?></strong>
                                        <?php if (!empty($row['mobile'])): ?>
                                            <span class="sub-meta"><?= htmlspecialchars($row['mobile']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($row['sales_code'] ?? '') ?></strong></td>
                                    <td style="white-space:nowrap;"><?= date('d M Y', strtotime($row['sales_date'])) ?></td>
                                    <td>
                                        <?= htmlspecialchars($row['item_name'] ?? '') ?>
                                        <span class="sub-meta">Code: <?= htmlspecialchars($row['item_code'] ?? '') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($row['description'] ?? '') ?: '-' ?></td>
                                    <td class="text-right"><strong><?= number_format((float)$row['sales_qty'], 2) ?></strong></td>
                                    <td class="text-right">&#2547; <?= number_format((float)$row['price_per_unit'], 2) ?></td>
                                    <td class="text-right">&#2547; <?= number_format((float)$row['discount_amt'], 2) ?></td>
                                    <td class="text-right"><strong>&#2547; <?= number_format((float)$row['total_cost'], 2) ?></strong></td>
                                    <td class="text-center"><span class="pay-badge <?= $pbadge ?>"><?= htmlspecialchars($ps) ?></span></td>
                                    <td>
                                        <?php if (!empty($row['payment_date'])): ?>
                                            <?= date('d M Y', strtotime($row['payment_date'])) ?>
                                            <span class="sub-meta"><?= htmlspecialchars($row['payment_type'] ?? '') ?><?= !empty($row['payment_note']) ? ' - ' . htmlspecialchars($row['payment_note']) : '' ?></span>
                                        <?php else: ?>
                                            <span class="sub-meta">No payment</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">&#2547; <?= number_format((float)$row['invoice_paid_amount'], 2) ?></td>
                                    <td class="text-right">&#2547; <?= number_format((float)$row['return_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <?php
                $win_start = max(1, $current_page - 2);
                $win_end = min($total_pages, $current_page + 2);
                ?>
                <ul class="pagination no-print">
                    <li class="<?= $current_page <= 1 ? 'disabled' : '' ?>">
                        <?php if ($current_page > 1): ?>
                            <a href="<?= build_url(['page' => $current_page - 1]) ?>"><i class="fa fa-angle-left"></i> Prev</a>
                        <?php else: ?>
                            <span><i class="fa fa-angle-left"></i> Prev</span>
                        <?php endif; ?>
                    </li>
                    <?php if ($win_start > 1): ?>
                        <li><a href="<?= build_url(['page' => 1]) ?>">1</a></li>
                        <?php if ($win_start > 2): ?><li class="ellipsis"><span>...</span></li><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $win_start; $i <= $win_end; $i++): ?>
                        <?php if ($i === $current_page): ?>
                            <li class="active"><span><?= $i ?></span></li>
                        <?php else: ?>
                            <li><a href="<?= build_url(['page' => $i]) ?>"><?= $i ?></a></li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($win_end < $total_pages): ?>
                        <?php if ($win_end < $total_pages - 1): ?><li class="ellipsis"><span>...</span></li><?php endif; ?>
                        <li><a href="<?= build_url(['page' => $total_pages]) ?>"><?= number_format($total_pages) ?></a></li>
                    <?php endif; ?>
                    <li class="<?= $current_page >= $total_pages ? 'disabled' : '' ?>">
                        <?php if ($current_page < $total_pages): ?>
                            <a href="<?= build_url(['page' => $current_page + 1]) ?>">Next <i class="fa fa-angle-right"></i></a>
                        <?php else: ?>
                            <span>Next <i class="fa fa-angle-right"></i></span>
                        <?php endif; ?>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="toast-msg" id="toastMsg">Copied to clipboard!</div>

<script>
function copyTableData() {
    const table = document.getElementById('csrDataTable');
    if (!table) return;
    const lines = [];
    const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText.replace(/[\u2191\u2193]/g, '').trim());
    lines.push(headers.join('\t'));
    table.querySelectorAll('tbody tr').forEach(tr => {
        const cols = Array.from(tr.querySelectorAll('td')).map(td => td.innerText.replace(/\s+/g, ' ').trim());
        lines.push(cols.join('\t'));
    });
    navigator.clipboard.writeText(lines.join('\n')).then(() => {
        const t = document.getElementById('toastMsg');
        t.style.display = 'block';
        setTimeout(() => { t.style.display = 'none'; }, 2500);
    });
}
</script>
</body>
</html>
