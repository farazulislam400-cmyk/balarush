<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_purchase_history"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
 $host = APP_DB_HOST;
 $user = APP_DB_USER;
 $password = APP_DB_PASS;
 $database = APP_DB_NAME;

 $mysqli = new mysqli($host, $user, $password, $database);
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Get search and sort parameters from URL
 $search = isset($_GET['search']) ? $mysqli->real_escape_string(trim($_GET['search'])) : '';
 $sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'purchase_date';
 $sort_order = isset($_GET['order']) && strtolower($_GET['order']) === 'asc' ? 'ASC' : 'DESC';

 $allowed_sort_columns = ['item_code', 'item_name', 'sku', 'purchase_date', 'purchase_qty'];
if (!in_array($sort_column, $allowed_sort_columns)) {
    $sort_column = 'purchase_date';
}

 $where = "";
if ($search !== '') {
    $where = "AND (i.item_code LIKE '%$search%' OR i.item_name LIKE '%$search%' OR i.sku LIKE '%$search%')";
}

 $query = "
SELECT 
    i.item_code,
    i.item_name,
    i.sku,
    p.purchase_date,
    pi.purchase_qty,
    pi.price_per_unit,
    s.supplier_name
FROM db_purchaseitems pi
JOIN db_items i ON pi.item_id = i.id
JOIN db_purchase p ON pi.purchase_id = p.id
JOIN db_suppliers s ON p.supplier_id = s.id
WHERE pi.purchase_qty > 0
 $where
ORDER BY $sort_column $sort_order
";

 $result = $mysqli->query($query);
if (!$result) {
    die("Query Error: " . $mysqli->error);
}

function sortUrl($column, $currentSort, $currentOrder, $search) {
    $order = 'asc';
    if ($column === $currentSort && strtolower($currentOrder) === 'asc') {
        $order = 'desc';
    }
    $url = "?sort=$column&order=$order";
    if ($search !== '') {
        $url .= "&search=" . urlencode($search);
    }
    return $url;
}

// Function to format date to DD MMM YYYY
function formatDate($dateString) {
    if (empty($dateString)) return '';
    $date = new DateTime($dateString);
    return $date->format('d M Y');
}
?>

<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8" />
    <meta name="google" content="notranslate">
    <title>Item Purchase History</title>
    <style>
        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }
        body {
            font-family: Arial, sans-serif;
            background: #ecf0f5;
            padding: 15px;
            margin: 0;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        form.search-form {
            text-align: center;
            margin-bottom: 20px;
        }
        input[type="text"] {
            padding: 7px;
            width: 300px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            padding: 7px 14px;
            font-size: 16px;
            cursor: pointer;
            background-color: #007bff;
            border: none;
            color: white;
            border-radius: 4px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 0;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-radius: 4px;
            overflow: hidden;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th a {
            color: white;
            text-decoration: none;
            display: block;
            user-select: none;
        }
        th {
            background: #007bff;
            cursor: pointer;
            user-select: none;
        }
        tr:nth-child(even) {
            background-color: #f4f4f4;
        }
        .price {
            color: #28a745;
            font-weight: bold;
        }
        @media (max-width: 600px) {
            table, thead, tbody, th, td, tr { 
                display: block; 
            }
            thead tr {
                display: none;
            }
            tr {
                margin-bottom: 15px;
            }
            td {
                border: none;
                position: relative;
                padding-left: 50%;
                text-align: right;
            }
            td::before {
                position: absolute;
                top: 12px;
                left: 12px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                font-weight: bold;
                text-align: left;
            }
            td:nth-of-type(1)::before { content: "Item Code"; }
            td:nth-of-type(2)::before { content: "Item Name"; }
            td:nth-of-type(3)::before { content: "SKU"; }
            td:nth-of-type(4)::before { content: "Purchase Date"; }
            td:nth-of-type(5)::before { content: "Quantity"; }
            td:nth-of-type(6)::before { content: "Unit Price"; }
            td:nth-of-type(7)::before { content: "Supplier"; }
        }
    </style>
</head>
<body>

<h2>Item Purchase History</h2>

<form method="get" class="search-form" action="">
    <input type="text" name="search" placeholder="Search item code, name or SKU..." value="<?= htmlspecialchars($search) ?>" />
    <button type="submit">Search</button>
</form>

<table>
    <thead>
        <tr>
            <th><a href="<?= sortUrl('item_code', $sort_column, $sort_order, $search) ?>">Item Code</a></th>
            <th><a href="<?= sortUrl('item_name', $sort_column, $sort_order, $search) ?>">Item Name</a></th>
            <th><a href="<?= sortUrl('sku', $sort_column, $sort_order, $search) ?>">SKU</a></th>
            <th><a href="<?= sortUrl('purchase_date', $sort_column, $sort_order, $search) ?>">Purchase Date</a></th>
            <th><a href="<?= sortUrl('purchase_qty', $sort_column, $sort_order, $search) ?>">Quantity</a></th>
            <th>Unit Price</th>
            <th>Supplier</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows === 0): ?>
            <tr><td colspan="7" style="text-align:center;">No records found.</td></tr>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['item_code']) ?></td>
                    <td><?= htmlspecialchars($row['item_name']) ?></td>
                    <td><?= htmlspecialchars($row['sku']) ?></td>
                    <td><?= formatDate($row['purchase_date']) ?></td>
                    <td><?= number_format($row['purchase_qty'], 2) ?></td>
                    <td class="price"><?= number_format($row['price_per_unit'], 2) ?></td>
                    <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php $mysqli->close(); ?>

</body>
</html>