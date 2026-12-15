<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_info_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
 $host = APP_DB_HOST;
 $user = APP_DB_USER;
 $password = APP_DB_PASS;
 $database = APP_DB_NAME;

// Initialize database connection with error handling
try {
    $mysqli = new mysqli($host, $user, $password, $database);
    if ($mysqli->connect_error) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }
} catch (Exception $e) {
    die("Connection error: " . $e->getMessage());
}

// Set secure session parameters
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// Set per-page options
 $allowedPerPage = [20, 50, 100, 500, 1000];
 $perPage = isset($_GET['per_page']) && in_array((int)$_GET['per_page'], $allowedPerPage) ? (int)$_GET['per_page'] : 50;

// Security functions
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Highlight search term function
function highlightSearchTerm($text, $searchTerms) {
    if (empty($searchTerms)) {
        return $text; // Already sanitized
    }
    
    foreach ($searchTerms as $term) {
        $text = preg_replace(
            '/(' . preg_quote($term, '/') . ')/iu',
            '<span class="highlight">$1</span>',
            $text
        );
    }
    
    return $text;
}

// Fetch filter options with prepared statements
function fetchFilterOptions($mysqli, $table, $idField, $nameField) {
    $options = [];
    $query = "SELECT $idField, $nameField FROM $table ORDER BY $nameField";
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $options[] = $row;
        }
        $stmt->close();
    }
    return $options;
}

 $brands = fetchFilterOptions($mysqli, 'db_brands', 'id', 'brand_name');
 $categories = fetchFilterOptions($mysqli, 'db_category', 'id', 'category_name');
 $units = fetchFilterOptions($mysqli, 'db_units', 'id', 'unit_name');

// Define search fields for dropdown
 $searchFields = [
    'all' => 'All Fields',
    'item_code' => 'Item Code',
    'item_name' => 'Item Name',
    'sku' => 'SKU',
    'brand_name' => 'Brand',
    'category_name' => 'Category',
    'unit_name' => 'Unit',
    'description' => 'Description'
];

// Process search parameters
 $searchTerm = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
 $searchField = isset($_GET['search_field']) && array_key_exists($_GET['search_field'], $searchFields) ? $_GET['search_field'] : 'all';
 $minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
 $maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 99999999999;
 $sortColumn = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'item_code';
 $sortOrder = (isset($_GET['sort_order']) && $_GET['sort_order'] === 'DESC') ? 'DESC' : 'ASC';
 $brand = isset($_GET['brand']) && is_numeric($_GET['brand']) ? (int)$_GET['brand'] : null;
 $category = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
 $unit = isset($_GET['unit']) && is_numeric($_GET['unit']) ? (int)$_GET['unit'] : null;
 $stockStatus = isset($_GET['stock_status']) && in_array($_GET['stock_status'], ['all', 'high', 'medium', 'out']) ? $_GET['stock_status'] : 'all';
 $page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
 $offset = ($page - 1) * $perPage;

// Quick summary counts for stock level pills
 $stockCounts = ['total_count' => 0, 'high_count' => 0, 'medium_count' => 0, 'out_count' => 0];
 $countsQuery = "
SELECT 
    COUNT(*) as total_count,
    SUM(CASE WHEN stock >= 10 THEN 1 ELSE 0 END) as high_count,
    SUM(CASE WHEN stock > 0 AND stock < 10 THEN 1 ELSE 0 END) as medium_count,
    SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) as out_count
FROM (
    SELECT (COALESCE(purchased.total_purchased, 0) - COALESCE(sold.total_sold, 0) 
            + COALESCE(sales_return.total_sales_return, 0) - COALESCE(purchase_return.total_purchase_return, 0)
            + COALESCE(adj.total_adjustment, 0)) AS stock
    FROM db_items i
    LEFT JOIN (SELECT item_id, SUM(purchase_qty) AS total_purchased FROM db_purchaseitems GROUP BY item_id) purchased ON i.id = purchased.item_id
    LEFT JOIN (SELECT item_id, SUM(sales_qty) AS total_sold FROM db_salesitems GROUP BY item_id) sold ON i.id = sold.item_id
    LEFT JOIN (SELECT item_id, SUM(return_qty) AS total_sales_return FROM db_salesitemsreturn GROUP BY item_id) sales_return ON i.id = sales_return.item_id
    LEFT JOIN (SELECT item_id, SUM(return_qty) AS total_purchase_return FROM db_purchaseitemsreturn GROUP BY item_id) purchase_return ON i.id = purchase_return.item_id
    LEFT JOIN (SELECT item_id, SUM(adjustment_qty) AS total_adjustment FROM db_stockadjustmentitems WHERE status = 1 GROUP BY item_id) adj ON i.id = adj.item_id
    WHERE i.status = 1
) as stock_counts";
 $countsRes = $mysqli->query($countsQuery);
if ($countsRes && $rowCounts = $countsRes->fetch_assoc()) {
    $stockCounts = $rowCounts;
}

// Define sortable columns
 $columns = [
    "item_code" => "Item Code",
    "item_name" => "Item Name",
    "sku" => "SKU",
    "mrp" => "MRP",
    "stock" => "Stock",
    "brand_name" => "Brand Name",
    "category_name" => "Category",
    "unit_name" => "Unit",
    "description" => "Description"
];

if (!array_key_exists($sortColumn, $columns)) {
    $sortColumn = 'item_code';
}

// Parse advanced search terms
 $includeWords = [];
 $excludeWords = [];
 $orGroups = [];
 $quotedPhrases = [];
 $highlightTerms = [];

if (!empty($searchTerm)) {
    // Quoted phrases
    preg_match_all('/"([^"]+)"/', $searchTerm, $matches);
    foreach ($matches[1] as $phrase) {
        $quotedPhrases[] = $mysqli->real_escape_string($phrase);
        $highlightTerms[] = $phrase;
    }
    $searchTerm = preg_replace('/"([^"]+)"/', '', $searchTerm);

    $tokens = preg_split('/\s+/', $searchTerm);
    foreach ($tokens as $token) {
        if ($token === '') continue;

        if (strtoupper($token) === 'OR') {
            $orGroups[] = array_pop($includeWords);
            continue;
        }

        if (strpos($token, '..') !== false && preg_match('/^(\d+)\.\.(\d+)$/', $token, $range)) {
            $min = (float)$range[1];
            $max = (float)$range[2];
            $minPrice = max($minPrice, $min);
            $maxPrice = min($maxPrice, $max);
        } elseif ($token[0] === '-') {
            $excludeWords[] = $mysqli->real_escape_string(substr($token, 1));
        } else {
            $includeWords[] = $mysqli->real_escape_string($token);
            $highlightTerms[] = $token;
        }
    }

    if (!empty($orGroups)) {
        $lastWord = end($includeWords);
        $orGroups[] = $lastWord;
        $highlightTerms = array_merge($highlightTerms, $orGroups);
    }
}

// Build search conditions based on selected field
function buildSearchCondition($field, $term, &$params, &$types) {
    $conditions = [];
    
    switch ($field) {
        case 'item_code':
            $conditions[] = "i.item_code LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'item_name':
            $conditions[] = "i.item_name LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'sku':
            $conditions[] = "i.sku LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'brand_name':
            $conditions[] = "b.brand_name LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'category_name':
            $conditions[] = "c.category_name LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'unit_name':
            $conditions[] = "u.unit_name LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'description':
            $conditions[] = "i.description LIKE CONCAT('%', ?, '%')";
            $params[] = $term;
            $types .= 's';
            break;
        case 'all':
        default:
            $conditions[] = "(i.item_name LIKE CONCAT('%', ?, '%') OR i.item_code LIKE CONCAT('%', ?, '%') OR i.sku LIKE CONCAT('%', ?, '%') OR b.brand_name LIKE CONCAT('%', ?, '%') OR c.category_name LIKE CONCAT('%', ?, '%') OR u.unit_name LIKE CONCAT('%', ?, '%') OR i.description LIKE CONCAT('%', ?, '%'))";
            $params = array_merge($params, [$term, $term, $term, $term, $term, $term, $term]);
            $types .= 'sssssss';
            break;
    }
    
    return $conditions;
}

// Build main query with prepared statements
 $sql = "
SELECT 
    i.id AS item_id,
    i.item_code,
    i.item_name,
    i.sku,
    COALESCE(NULLIF(i.mrp, 0), i.sales_price, i.price) AS price,
    COALESCE(purchased.total_purchased, 0) AS purchased_qty,
    COALESCE(sold.total_sold, 0) AS sold_qty,
    COALESCE(sales_return.total_sales_return, 0) AS sales_return_qty,
    COALESCE(purchase_return.total_purchase_return, 0) AS purchase_return_qty,
    COALESCE(adj.total_adjustment, 0) AS adjusted_qty,
    (COALESCE(purchased.total_purchased, 0) - COALESCE(sold.total_sold, 0) 
     + COALESCE(sales_return.total_sales_return, 0) - COALESCE(purchase_return.total_purchase_return, 0)
     + COALESCE(adj.total_adjustment, 0)) AS stock,
    b.brand_name,
    c.category_name,
    u.unit_name,
    i.description
FROM db_items i
LEFT JOIN db_brands b ON i.brand_id = b.id
LEFT JOIN db_category c ON i.category_id = c.id
LEFT JOIN db_units u ON i.unit_id = u.id
LEFT JOIN (
    SELECT item_id, SUM(purchase_qty) AS total_purchased
    FROM db_purchaseitems
    WHERE purchase_id IS NOT NULL
    GROUP BY item_id
) purchased ON i.id = purchased.item_id
LEFT JOIN (
    SELECT item_id, SUM(sales_qty) AS total_sold
    FROM db_salesitems
    GROUP BY item_id
) sold ON i.id = sold.item_id
LEFT JOIN (
    SELECT item_id, SUM(return_qty) AS total_sales_return
    FROM db_salesitemsreturn
    GROUP BY item_id
) sales_return ON i.id = sales_return.item_id
LEFT JOIN (
    SELECT item_id, SUM(return_qty) AS total_purchase_return
    FROM db_purchaseitemsreturn
    GROUP BY item_id
) purchase_return ON i.id = purchase_return.item_id
LEFT JOIN (
    SELECT item_id, SUM(adjustment_qty) AS total_adjustment
    FROM db_stockadjustmentitems
    WHERE status = 1
    GROUP BY item_id
) adj ON i.id = adj.item_id
WHERE 1=1
AND i.status = 1
AND i.mrp >= ?
AND i.mrp <= ?
";

 $params = [$minPrice, $maxPrice];
 $types = 'dd';

// Add search conditions based on selected field
 $searchConditions = [];

foreach ($quotedPhrases as $phrase) {
    $conditions = buildSearchCondition($searchField, $phrase, $params, $types);
    $searchConditions = array_merge($searchConditions, $conditions);
}

foreach ($includeWords as $word) {
    $conditions = buildSearchCondition($searchField, $word, $params, $types);
    $searchConditions = array_merge($searchConditions, $conditions);
}

if (!empty($searchConditions)) {
    $sql .= " AND " . implode(' AND ', $searchConditions);
}

if (!empty($orGroups)) {
    $orConditions = [];
    foreach ($orGroups as $word) {
        $tempParams = [];
        $tempTypes = '';
        $conditions = buildSearchCondition($searchField, $word, $tempParams, $tempTypes);
        $orConditions = array_merge($orConditions, $conditions);
        $params = array_merge($params, $tempParams);
        $types .= $tempTypes;
    }
    $sql .= " AND (" . implode(' OR ', $orConditions) . ")";
}

foreach ($excludeWords as $word) {
    $excludeConditions = [];
    switch ($searchField) {
        case 'item_code':
            $excludeConditions[] = "i.item_code NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'item_name':
            $excludeConditions[] = "i.item_name NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'sku':
            $excludeConditions[] = "i.sku NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'brand_name':
            $excludeConditions[] = "b.brand_name NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'category_name':
            $excludeConditions[] = "c.category_name NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'unit_name':
            $excludeConditions[] = "u.unit_name NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'description':
            $excludeConditions[] = "i.description NOT LIKE CONCAT('%', ?, '%')";
            $params[] = $word;
            $types .= 's';
            break;
        case 'all':
        default:
            $excludeConditions[] = "(i.item_name NOT LIKE CONCAT('%', ?, '%') AND i.item_code NOT LIKE CONCAT('%', ?, '%') AND i.sku NOT LIKE CONCAT('%', ?, '%') AND b.brand_name NOT LIKE CONCAT('%', ?, '%') AND c.category_name NOT LIKE CONCAT('%', ?, '%') AND u.unit_name NOT LIKE CONCAT('%', ?, '%') AND i.description NOT LIKE CONCAT('%', ?, '%'))";
            $params = array_merge($params, [$word, $word, $word, $word, $word, $word, $word]);
            $types .= 'sssssss';
            break;
    }
    $sql .= " AND " . implode(' AND ', $excludeConditions);
}

// Brand filter
if ($brand !== null) {
    $sql .= " AND i.brand_id = ?";
    $params[] = $brand;
    $types .= 'i';
}

// Category filter
if ($category !== null) {
    $sql .= " AND i.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

// Unit filter
if ($unit !== null) {
    $sql .= " AND i.unit_id = ?";
    $params[] = $unit;
    $types .= 'i';
}

// Stock status filter (HAVING clause)
if ($stockStatus === 'high') {
    $sql .= " HAVING stock >= 10 ";
} elseif ($stockStatus === 'medium') {
    $sql .= " HAVING stock > 0 AND stock < 10 ";
} elseif ($stockStatus === 'out') {
    $sql .= " HAVING stock <= 0 ";
}

// Count total results for pagination
 $countSql = "SELECT COUNT(*) AS total FROM ($sql) AS count_table";
 $totalResults = 0;
if ($stmt = $mysqli->prepare($countSql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $totalResults = $result->fetch_assoc()['total'];
    $stmt->close();
}

// Add sorting and pagination
 $sql .= " ORDER BY $sortColumn $sortOrder LIMIT ? OFFSET ?";
 $params = array_merge($params, [$perPage, $offset]);
 $types .= 'ii';

// Execute main query
 $result = null;
if ($stmt = $mysqli->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
    <title>Advanced Inventory Search</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #06ffa5;
            --info: #00b4d8;
            --warning: #ffbe0b;
            --danger: #ff006e;
            --light: #f8f9fa;
            --dark: #212529;
            --highlight: #ffd60a;
            --bg-primary: #ffffff;
            --bg-secondary: #ecf0f5;
            --bg-tertiary: #e9ecef;
            --text-primary: #212529;
            --text-secondary: #6c757d;
            --text-3rd: #ccc;
            --text-muted: #adb5bd;
            --border-color: #dee2e6;
            --shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --base-font-size: 16px;
        }

        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }

        [data-theme="dark"] {
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --secondary: #9f7aea;
            --success: #48bb78;
            --info: #4299e1;
            --warning: #ed8936;
            --danger: #f56565;
            --bg-primary: #1a202c;
            --bg-secondary: #2d3748;
            --bg-tertiary: #4a5568;
            --text-primary: #f7fafc;
            --text-secondary: #e2e8f0;
            --text-muted: #a0aec0;
            --border-color: #4a5568;
            --shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.3);
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 1rem 3rem rgba(0, 0, 0, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #ecf0f5 !important;
            color: var(--text-primary);
            transition: var(--transition);
            min-height: 100vh;
            padding: 12px 15px 80px 15px !important;
            font-size: var(--base-font-size);
            overflow-y: auto;
        }

        .container, .container-fluid {
            max-width: 100% !important;
            width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin: 0 !important;
        }

        /* Control Buttons Container */
        .control-buttons-bar {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        /* Theme Toggle Button */
        .theme-toggle {
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 50px;
            padding: 6px 14px;
            color: white;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: var(--transition);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .theme-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(-1px);
        }

        .theme-toggle:active {
            transform: translateY(0);
        }

        /* Text Size Controls */
        .text-size-controls {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 50px;
            padding: 3px 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .text-size-btn {
            background: transparent;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            transition: var(--transition);
            font-size: 12px;
        }

        .text-size-btn:hover {
            background: rgba(255, 255, 255, 0.35);
            color: white;
            transform: scale(1.1);
        }

        .text-size-btn:active {
            transform: scale(0.95);
        }

        .text-size-btn.active {
            background: #ffffff;
            color: #4f46e5;
            font-weight: bold;
        }

        /* Stock Filter Quick Pills */
        .stock-filter-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .stock-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 50px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .stock-pill:hover {
            color: var(--text-primary);
            border-color: var(--primary);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
        }

        .stock-pill.active {
            background: var(--primary);
            color: #ffffff !important;
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
        }

        .stock-pill-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .stock-pill-badge {
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(0, 0, 0, 0.08);
            color: inherit;
        }

        .stock-pill.active .stock-pill-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }

        /* Copy feedback styles */
        .copy-feedback {
            position: absolute;
            background: var(--success);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 1000;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .copy-feedback.show {
            opacity: 1;
        }

        .clickable-cell {
            cursor: pointer;
            position: relative;
            transition: background-color 0.2s ease;
        }

        .clickable-cell:hover {
            background-color: var(--bg-secondary);
        }

        .clickable-cell:active {
            background-color: var(--bg-tertiary);
        }

        /* Mobile card copy styles */
        .clickable-item {
            cursor: pointer;
            position: relative;
            transition: background-color 0.2s ease;
            padding: 2px 4px;
            border-radius: 4px;
            display: inline-block;
        }

        .clickable-item:hover {
            background-color: var(--bg-secondary);
        }

        .clickable-item:active {
            background-color: var(--bg-tertiary);
        }

        /* Search Card */
        .search-card {
            background: var(--bg-primary);
            border-radius: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            overflow: hidden;
            transition: var(--transition);
            border: 1px solid var(--border-color);
        }

        .search-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 25px;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            pointer-events: none;
        }

        .card-header h5 {
            position: relative;
            z-index: 1;
            margin: 0;
            font-weight: 600;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-body {
            padding: 30px;
            background: var(--bg-primary);
        }

        /* Form Controls */
        .form-control, .form-select {
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 15px;
            transition: var(--transition);
        }

        .form-control:focus, .form-select:focus {
            background: var(--bg-primary);
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
            color: var(--text-primary);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 15px;
            transition: var(--transition);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .search-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.3);
        }

        .reset-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }

        .reset-btn:hover {
            background: var(--border-color);
            transform: translateY(-2px);
        }

        .export-btn {
            background: linear-gradient(135deg, var(--success), #00c896);
            color: white;
        }

        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(6, 255, 165, 0.3);
        }

        /* Search Input Group */
        .search-input-group {
            position: relative;
        }

        .search-field-select {
            border-right: none;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            background: var(--bg-secondary);
        }

        .search-input {
            border-left: none;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            background: var(--bg-secondary);
        }

        .search-clear {
            position: absolute;
            right: 50px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-muted);
            z-index: 10;
            transition: var(--transition);
        }

        .search-clear:hover {
            color: var(--text-primary);
        }

        /* Suggestions Box */
        .suggestion-box {
            position: absolute;
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            z-index: 1000;
            list-style: none;
            padding: 0;
            margin: 0;
            max-height: 250px;
            overflow-y: auto;
            width: 100%;
            border-radius: 0 0 12px 12px;
            box-shadow: var(--shadow-lg);
            top: 100%;
        }

        .suggestion-item {
            padding: 12px 16px;
            cursor: pointer;
            border-bottom: 1px solid var(--border-color);
            transition: var(--transition);
            color: var(--text-primary);
        }

        .suggestion-item:hover {
            background: var(--bg-secondary);
            padding-left: 20px;
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        /* Table */
        .table-responsive {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            background: var(--bg-primary);
            margin-bottom: 30px;
            border: 1px solid var(--border-color);
        }

        .table {
            margin-bottom: 0;
            background: var(--bg-primary);
            color: var(--text-primary);
        }

        .table th {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 18px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }

        .table td {
            padding: 16px 18px;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            background: var(--bg-primary);
        }

        .table tbody tr {
            transition: var(--transition);
        }

        .table tbody tr:hover {
            background: var(--bg-secondary);
            transform: scale(1.01);
        }

        /* Dark mode table styling */
        [data-theme="dark"] .table {
            background-color: var(--bg-primary);
            color: var(--text-primary);
        }

        [data-theme="dark"] .table th {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }

        [data-theme="dark"] .table td {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .table tbody tr:hover {
            background-color: var(--bg-secondary);
        }

        [data-theme="dark"] .table-responsive {
            background-color: var(--bg-primary);
            border: 1px solid var(--border-color);
        }

        /* Dark mode pagination */
        [data-theme="dark"] .page-link {
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .page-link:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }

        [data-theme="dark"] .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        /* Highlight */
        .highlight {
            background: var(--highlight);
            color: var(--dark);
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 700;
            box-shadow: 0 2px 4px rgba(255, 214, 10, 0.3);
        }

        /* Badges */
        .badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-stock {
            background: linear-gradient(135deg, var(--success), #00c896);
            color: white;
        }

        .badge-out-of-stock {
            background: linear-gradient(135deg, var(--danger), #e53e3e);
            color: white;
        }

        .badge-low-stock {
            background: linear-gradient(135deg, var(--warning), #dd6b20);
            color: white;
        }

        /* Pagination */
        .pagination {
            margin-bottom: 0;
        }

        .page-link {
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            color: var(--text-primary);
            padding: 10px 16px;
            margin: 0 4px;
            border-radius: 10px;
            transition: var(--transition);
        }

        .page-link:hover {
            background: var(--bg-secondary);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-color: var(--primary);
            color: white;
        }

        /* Result Count */
        .result-count {
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
        }

        /* Enhanced Mobile Card View */
        .mobile-card-view {
            display: none; /* Hidden by default */
        }

        @media (max-width: 768px) {
            .mobile-card-view {
                display: block; /* Show only on mobile */
                margin-bottom: 80px; /* Space for bottom navigation */
            }
            
            .item-card {
                background: var(--bg-primary);
                border-radius: 15px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: var(--shadow);
                transition: var(--transition);
                border: 1px solid var(--border-color);
                position: relative;
                overflow: hidden;
            }
            
            .item-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 4px;
                background: linear-gradient(90deg, var(--primary), var(--secondary));
            }
            
            .item-card:hover {
                transform: translateY(-5px);
                box-shadow: var(--shadow-lg);
            }
            
            .item-card .item-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 15px;
            }
            
            .item-card .item-info {
                flex: 1;
            }
            
            .item-card .item-name {
                font-weight: 700;
                font-size: 1.1rem;
                margin-bottom: 5px;
                color: var(--primary);
                line-height: 1.3;
            }
            
            .item-card .item-code {
                color: var(--text-secondary);
                font-size: 13px;
                margin-bottom: 0;
            }
            
            .item-card .item-actions {
                margin-left: 10px;
            }
            
            .item-card .item-details {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
                margin-top: 15px;
            }
            
            .item-card .item-detail {
                background: var(--bg-secondary);
                border-radius: 10px;
                padding: 12px;
                text-align: center;
                transition: var(--transition);
            }
            
            .item-card .item-detail:hover {
                background: var(--bg-tertiary);
                transform: scale(1.02);
            }
            
            .item-card .item-detail-label {
                font-size: 11px;
                color: var(--text-muted);
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 5px;
                font-weight: 600;
            }
            
            .item-card .item-detail-value {
                font-weight: 700;
                font-size: 15px;
                color: var(--text-primary);
            }
            
            .item-card .item-detail-value .badge {
                font-size: 11px;
                padding: 4px 8px;
            }
            
            .item-card .item-description {
                margin-top: 15px;
                padding: 12px;
                background: var(--bg-secondary);
                border-radius: 8px;
                font-size: 13px;
                color: var(--text-secondary);
                line-height: 1.4;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            
            .item-card .item-footer {
                margin-top: 15px;
                padding-top: 15px;
                border-top: 1px solid var(--border-color);
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .item-card .item-brand {
                font-size: 13px;
                color: var(--text-secondary);
            }
            
            .item-card .item-category {
                font-size: 12px;
                color: var(--text-muted);
                background: var(--bg-tertiary);
                padding: 2px 8px;
                border-radius: 12px;
            }
        }

        /* Extra small mobile adjustments */
        @media (max-width: 480px) {
            .item-card {
                padding: 15px;
                margin-bottom: 15px;
            }
            
            .item-card .item-name {
                font-size: 1rem;
            }
            
            .item-card .item-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .item-card .item-detail {
                padding: 10px;
            }
            
            .item-card .item-detail-value {
                font-size: 14px;
            }
        }

        /* Large mobile adjustments */
        @media (min-width: 481px) and (max-width: 768px) {
            .item-card .item-details {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Mobile-specific improvements */
        @media (max-width: 768px) {
            /* Hide desktop table completely */
            .table-responsive {
                display: none;
            }
            
            /* Improve search card spacing */
            .search-card {
                margin-bottom: 15px;
            }
            
            .card-body {
                padding: 15px;
            }
            
            /* Better form spacing */
            .form-label {
                margin-bottom: 5px;
                font-size: 13px;
            }
            
            .form-control, .form-select {
                padding: 10px 12px;
                font-size: 14px;
            }
            
            /* Improve button sizing */
            .btn {
                padding: 8px 16px;
                font-size: 14px;
            }
            
            /* Better pagination for mobile */
            .pagination {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .page-link {
                padding: 8px 12px;
                margin: 2px;
                font-size: 14px;
            }
            
            /* Result count improvements */
            .result-count {
                font-size: 13px;
                text-align: center;
                margin-bottom: 15px;
            }
            
            /* Sticky search improvements */
            .sticky-search {
                position: sticky;
                top: 0;
                z-index: 100;
                background: var(--bg-secondary);
                padding: 10px 0;
                box-shadow: var(--shadow);
            }
        }

        /* Touch-friendly improvements */
        @media (hover: none) and (pointer: coarse) {
            .item-card {
                margin-bottom: 20px;
            }
            
            .item-card:active {
                transform: scale(0.98);
            }
            
            .clickable-item:active {
                background-color: var(--bg-tertiary);
            }
            
            .item-detail:active {
                background-color: var(--bg-tertiary);
            }
        }

        /* Mobile Navigation */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-primary);
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: flex;
            justify-content: space-around;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
        }

        .bottom-nav a {
            text-align: center;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 12px;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }

        .bottom-nav a:hover {
            color: var(--primary);
            transform: translateY(-2px);
        }

        .bottom-nav a.active {
            color: var(--primary);
        }

        .bottom-nav i {
            font-size: 20px;
        }

        /* Details Modal - Fixed Dark Mode Issue */
        .modal-content {
            background: var(--bg-primary);
            border: none;
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            color: var(--text-primary);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 20px 20px 0 0;
            padding: 20px 25px;
        }

        .modal-body {
            padding: 25px;
            background: var(--bg-primary);
            color: var(--text-primary);
        }

        .modal-footer {
            background: var(--bg-secondary);
            border: none;
            border-radius: 0 0 20px 20px;
            padding: 20px 25px;
            color: var(--text-primary);
        }

        .modal h6 {
            color: var(--text-primary);
        }

        .modal .table {
            color: var(--text-primary);
        }

        .modal .table th {
            color: var(--text-primary);
            background: var(--bg-secondary);
        }

        .modal .table td {
            color: var(--text-primary);
        }

        .modal .bg-light {
            background: var(--bg-secondary) !important;
            color: var(--text-primary);
        }

        /* Status Indicator */
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }

        .status-active {
            background: var(--success);
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(72, 187, 120, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(72, 187, 120, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(72, 187, 120, 0);
            }
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
        }

        .loading-spinner.active {
            display: block;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--border-color);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .mobile-hidden {
                display: none !important;
            }
            
            .control-buttons {
                top: 10px;
                right: 10px;
            }
            
            .theme-toggle {
                padding: 10px 16px;
                font-size: 12px;
            }
            
            .text-size-controls {
                padding: 6px;
            }
            
            .text-size-btn {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            
            .search-card {
                margin-bottom: 20px;
            }
            
            .card-header {
                padding: 20px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .btn {
                padding: 10px 16px;
                font-size: 14px;
            }
            
            .table-responsive {
                font-size: 14px;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        /* Sticky Search for Mobile */
        @media (max-width: 768px) {
            .sticky-search {
                position: sticky;
                top: 0;
                z-index: 100;
                background: var(--bg-secondary);
                padding: 10px 0;
                box-shadow: var(--shadow);
            }
        }
    </style>
</head>
<body class="notranslate">
    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
    </div>

    <div class="container-fluid px-0 py-1">
        <!-- Mobile Search Bar -->
        <div class="sticky-search d-md-none">
            <div class="search-card fade-in">
                <div class="card-body py-3">
                    <form method="get" id="mobileSearchForm">
                        <div class="search-input-group mb-3">
                            <div class="input-group">
                                <select class="form-select search-field-select" name="search_field" style="max-width: 120px;">
                                    <?php foreach ($searchFields as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $searchField === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" class="form-control search-input" id="mobileSearch" name="search" 
                                       placeholder="Search items..." value="<?= $searchTerm ?>">
                                <ul class="suggestion-box" id="mobileSuggestions" style="display: none;"></ul>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn search-btn">
                                    <i class="fas fa-search"></i>
                                </button>
                                <a href="?" class="btn reset-btn">
                                    <i class="fas fa-sync-alt"></i>
                                </a>
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <select class="form-select form-select-sm" id="mobilePerPage" name="per_page" style="width: auto;">
                                    <?php foreach ($allowedPerPage as $option): ?>
                                        <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                                            <?= $option ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn export-btn" id="mobileExportBtn">
                                    <i class="fas fa-file-export"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Desktop Search Card -->
        <div class="search-card d-none d-md-block fade-in">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-white"><i class="fas fa-search me-2"></i> Advanced Inventory Search</h5>
                <div class="control-buttons-bar">
                    <button class="theme-toggle" id="themeToggle" type="button" title="Toggle Dark/Light Mode">
                        <i class="fas fa-moon" id="themeIcon"></i>
                        <span id="themeText">Dark</span>
                    </button>
                    <div class="text-size-controls">
                        <button class="text-size-btn" id="textDecrease" type="button" title="Decrease font size">-</button>
                        <button class="text-size-btn active" id="textReset" type="button" title="Reset font size">A</button>
                        <button class="text-size-btn" id="textIncrease" type="button" title="Increase font size">+</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="get" id="desktopSearchForm" class="row g-4">
                    <div class="col-lg-5">
                        <label for="search" class="form-label">Search Terms</label>
                        <div class="search-input-group">
                            <div class="input-group">
                                <select class="form-select search-field-select" name="search_field" style="max-width: 180px;">
                                    <?php foreach ($searchFields as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $searchField === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" class="form-control search-input" id="search" name="search" 
                                       placeholder='Search: "clutch plate" -old OR new 100..200' value="<?= $searchTerm ?>">
                                <ul class="suggestion-box" id="suggestions" style="display: none;"></ul>
                                <span class="search-clear" id="searchClear">
                                    <i class="fas fa-times"></i>
                                </span>
                            </div>
                            <div class="form-text mt-2">
                                <i class="fas fa-info-circle"></i> Use quotes for exact phrases, - to exclude, OR for alternatives, 100..200 for price range
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2">
                        <label for="min_price" class="form-label">Min Price</label>
                        <div class="input-group">
                            <span class="input-group-text">&#2547;</span>
                            <input type="number" class="form-control" id="min_price" name="min_price" 
                                   placeholder="0" step="0.01" value="<?= $minPrice ?>">
                        </div>
                    </div>
                    
                    <div class="col-lg-2">
                        <label for="max_price" class="form-label">Max Price</label>
                        <div class="input-group">
                            <span class="input-group-text">&#2547;</span>
                            <input type="number" class="form-control" id="max_price" name="max_price" 
                                   placeholder="999999" step="0.01" value="<?= $maxPrice ?>">
                        </div>
                    </div>
                    
                    <div class="col-lg-3">
                        <label for="brand" class="form-label">Brand</label>
                        <select class="form-select" id="brand" name="brand">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= $b['id'] ?>" <?= $brand === $b['id'] ? 'selected' : '' ?>>
                                    <?= $b['brand_name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-lg-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $category === $c['id'] ? 'selected' : '' ?>>
                                    <?= $c['category_name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-lg-3">
                        <label for="unit" class="form-label">Unit</label>
                        <select class="form-select" id="unit" name="unit">
                            <option value="">All Units</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= $unit === $u['id'] ? 'selected' : '' ?>>
                                    <?= $u['unit_name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-lg-3">
                        <label for="stock_status" class="form-label">Stock Status</label>
                        <select class="form-select" id="stock_status" name="stock_status">
                            <option value="all" <?= $stockStatus === 'all' ? 'selected' : '' ?>>All Stock Status</option>
                            <option value="high" <?= $stockStatus === 'high' ? 'selected' : '' ?>>High / In Stock (&#8805;10)</option>
                            <option value="medium" <?= $stockStatus === 'medium' ? 'selected' : '' ?>>Medium / Low Stock (&lt;10)</option>
                            <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock (&le;0)</option>
                        </select>
                    </div>

                    <div class="col-lg-3">
                        <label for="per_page" class="form-label">Per Page</label>
                        <select class="form-select" id="per_page" name="per_page">
                            <?php foreach ($allowedPerPage as $option): ?>
                                <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                                    <?= $option ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn search-btn">
                                    <i class="fas fa-search me-2"></i> Search
                                </button>
                                <a href="?" class="btn reset-btn">
                                    <i class="fas fa-sync-alt me-2"></i> Reset
                                </a>
                            </div>
                            <?php if ($result && $result->num_rows > 0): ?>
                            <div>
                                <button type="button" class="btn export-btn" id="exportBtn">
                                    <i class="fas fa-file-export me-2"></i> Export
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($result): ?>
            <!-- Stock Filter Quick Pills -->
            <div class="stock-filter-pills fade-in">
                <?php
                $pillParams = $_GET;
                unset($pillParams['page']);
                ?>
                <a href="?<?= http_build_query(array_merge($pillParams, ['stock_status' => 'all'])) ?>" 
                   class="stock-pill <?= ($stockStatus === 'all') ? 'active' : '' ?>">
                    <span class="stock-pill-dot" style="background: #64748b;"></span>
                    <span>All Stock</span>
                    <span class="stock-pill-badge"><?= number_format($stockCounts['total_count']) ?></span>
                </a>
                <a href="?<?= http_build_query(array_merge($pillParams, ['stock_status' => 'high'])) ?>" 
                   class="stock-pill <?= ($stockStatus === 'high') ? 'active' : '' ?>">
                    <span class="stock-pill-dot" style="background: #10b981;"></span>
                    <span>High / In Stock (&#8805;10)</span>
                    <span class="stock-pill-badge" style="<?= ($stockStatus === 'high') ? '' : 'background: rgba(16, 185, 129, 0.15); color: #059669;' ?>"><?= number_format($stockCounts['high_count']) ?></span>
                </a>
                <a href="?<?= http_build_query(array_merge($pillParams, ['stock_status' => 'medium'])) ?>" 
                   class="stock-pill <?= ($stockStatus === 'medium') ? 'active' : '' ?>">
                    <span class="stock-pill-dot" style="background: #f59e0b;"></span>
                    <span>Medium / Low (&lt;10)</span>
                    <span class="stock-pill-badge" style="<?= ($stockStatus === 'medium') ? '' : 'background: rgba(245, 158, 11, 0.15); color: #d97706;' ?>"><?= number_format($stockCounts['medium_count']) ?></span>
                </a>
                <a href="?<?= http_build_query(array_merge($pillParams, ['stock_status' => 'out'])) ?>" 
                   class="stock-pill <?= ($stockStatus === 'out') ? 'active' : '' ?>">
                    <span class="stock-pill-dot" style="background: #ef4444;"></span>
                    <span>Out of Stock (&le;0)</span>
                    <span class="stock-pill-badge" style="<?= ($stockStatus === 'out') ? '' : 'background: rgba(239, 68, 68, 0.15); color: #dc2626;' ?>"><?= number_format($stockCounts['out_count']) ?></span>
                </a>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
                <div class="result-count">
                    <i class="fas fa-chart-bar me-2"></i>
                    Showing <strong><?= ($offset + 1) ?>-<?= min($offset + $perPage, $totalResults) ?></strong> of 
                    <strong><?= number_format($totalResults) ?></strong> results
                    <?php if ($searchField !== 'all'): ?>
                        <span class="ms-2"><i class="fas fa-filter text-primary"></i> Searching in: <?= $searchFields[$searchField] ?></span>
                    <?php endif; ?>
                    <span class="ms-2"><i class="fas fa-check-circle text-success"></i> Only active items</span>
                </div>
                <?php if ($totalResults > $perPage): ?>
                <nav>
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min(ceil($totalResults / $perPage), $page + 2); $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < ceil($totalResults / $perPage)): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
            
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block fade-in">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <?php foreach ($columns as $dbColumn => $displayName): ?>
                                <?php if ($dbColumn === 'unit_name'): ?>
                                    <th class="mobile-hidden"><?= $displayName ?></th>
                                <?php else: ?>
                                    <th>
                                        <?php
                                        $nextOrder = ($sortColumn === $dbColumn && $sortOrder === 'ASC') ? 'DESC' : 'ASC';
                                        $currentParams = $_GET;
                                        $currentParams['sort_by'] = $dbColumn;
                                        $currentParams['sort_order'] = $nextOrder;
                                        ?>
                                        <a href="?<?= http_build_query($currentParams) ?>" style="color: white; text-decoration: none;">
                                            <?= $displayName ?>
                                            <?php if ($sortColumn === $dbColumn): ?>
                                                <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?> ms-1"></i>
                                            <?php endif; ?>
                                        </a>
                                    </th>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <th class="text-center"><i class="fas fa-cog"></i></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="clickable-cell" onclick="copyToClipboard(this, '<?= htmlspecialchars($row['item_code'], ENT_QUOTES, 'UTF-8') ?>')">
                                        <?= highlightSearchTerm(htmlspecialchars($row['item_code'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                                    </td>
                                    <td class="clickable-cell" onclick="copyToClipboard(this, '<?= htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8') ?>')">
                                        <a href='./imr.php?per_page=50&search=<?= urlencode($row["item_name"]) ?>' class="text-decoration-none">
    <?= highlightSearchTerm(htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
</a>
                                    </td>
                                    <td class="mobile-hidden clickable-cell" onclick="copyToClipboard(this, '<?= htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8') ?>')">
                                        <?= highlightSearchTerm(htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                                    </td>
                                    <td><strong>&#2547;&nbsp;<?= number_format($row['price'], 2) ?></strong></td>
                                    <td>
                                        <?php 
                                        $stockClass = 'badge-stock';
                                        if ($row['stock'] <= 0) {
                                            $stockClass = 'badge-out-of-stock';
                                        } elseif ($row['stock'] < 10) {
                                            $stockClass = 'badge-low-stock';
                                        }
                                        ?>
                                        <span class="badge rounded-pill <?= $stockClass ?>">
                                            <?= number_format($row['stock']) ?>
                                        </span>
                                    </td>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></td>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></td>
                                    <td class="mobile-hidden"><?= highlightSearchTerm(htmlspecialchars($row['unit_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></td>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary details-btn" 
                                                data-bs-toggle="modal" data-bs-target="#detailsModal"
                                                data-item='<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= count($columns) + 1 ?>" class="text-center py-5">
                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No items found</h5>
                                    <p class="text-muted">Try adjusting your search filters</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile Card View -->
            <div class="mobile-card-view">
                <?php if ($result->num_rows > 0): ?>
                    <?php 
                    // Reset result pointer for card view
                    $result->data_seek(0);
                    while ($row = $result->fetch_assoc()): 
                    ?>
                        <div class="item-card fade-in">
                            <div class="item-header">
                                <div class="item-info">
                                    <div class="item-name clickable-item" onclick="copyToClipboard(this, '<?= htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8') ?>')">
                                        <a href='./imr.php?per_page=50&search=<?= urlencode($row["item_name"]) ?>' class="text-decoration-none">
    <?= highlightSearchTerm(htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
</a>
                                    </div>
                                    <div class="item-code clickable-item" onclick="copyToClipboard(this, 'SKU: <?= htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8') ?>')">
                                        SKU: <?= highlightSearchTerm(htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                                    </div>
                                </div>
                                <div class="item-actions">
                                    <button class="btn btn-sm btn-outline-primary details-btn" 
                                            data-bs-toggle="modal" data-bs-target="#detailsModal"
                                            data-item='<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>'>
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="item-details">
                                <div class="item-detail">
                                    <div class="item-detail-label">Price</div>
                                    <div class="item-detail-value">&#2547;&nbsp;<?= number_format($row['price'], 2) ?></div>
                                </div>
                                <div class="item-detail">
                                    <div class="item-detail-label">Stock</div>
                                    <div class="item-detail-value">
                                        <?php 
                                        $stockClass = 'badge-stock';
                                        if ($row['stock'] <= 0) {
                                            $stockClass = 'badge-out-of-stock';
                                        } elseif ($row['stock'] < 10) {
                                            $stockClass = 'badge-low-stock';
                                        }
                                        ?>
                                        <span class="badge rounded-pill <?= $stockClass ?>">
                                            <?= number_format($row['stock']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="item-detail">
                                    <div class="item-detail-label">Brand</div>
                                    <div class="item-detail-value"><?= highlightSearchTerm(htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></div>
                                </div>
                                <div class="item-detail">
                                    <div class="item-detail-label">Unit</div>
                                    <div class="item-detail-value"><?= highlightSearchTerm(htmlspecialchars($row['unit_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?></div>
                                </div>
                            </div>
                            
                            <?php if (!empty($row['description'])): ?>
                            <div class="item-description">
                                <?= highlightSearchTerm(htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="item-footer">
                                <div class="item-brand">
                                    <i class="fas fa-tag me-1"></i>
                                    <?= highlightSearchTerm(htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                                </div>
                                <div class="item-category">
                                    <?= highlightSearchTerm(htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8'), $highlightTerms) ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-5 fade-in">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No items found</h5>
                        <p class="text-muted">Try adjusting your search filters</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Mobile Bottom Navigation -->
    <div class="bottom-nav d-md-none">
        <a href="#" class="active">
            <i class="fas fa-search"></i>
            <span>Search</span>
        </a>
        <a href="#">
            <i class="fas fa-plus-circle"></i>
            <span>Add Item</span>
        </a>
        <a href="#">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
        <a href="#">
            <i class="fas fa-user"></i>
            <span>Account</span>
        </a>
    </div>
    
    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i> Item Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
        // Copy to clipboard function
        function copyToClipboard(element, text) {
            // Create a temporary textarea element
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            
            // Select and copy the text
            textarea.select();
            document.execCommand('copy');
            
            // Remove the temporary element
            document.body.removeChild(textarea);
            
            // Show feedback
            showCopyFeedback(element);
        }

        // Show copy feedback
        function showCopyFeedback(element) {
            // Create feedback element
            const feedback = document.createElement('div');
            feedback.className = 'copy-feedback';
            feedback.textContent = 'Copied!';
            
            // Position the feedback
            const rect = element.getBoundingClientRect();
            feedback.style.left = rect.left + (rect.width / 2) - 30 + 'px';
            feedback.style.top = rect.top - 30 + 'px';
            
            // Add to document
            document.body.appendChild(feedback);
            
            // Show the feedback
            setTimeout(() => {
                feedback.classList.add('show');
            }, 10);
            
            // Hide and remove after 1.5 seconds
            setTimeout(() => {
                feedback.classList.remove('show');
                setTimeout(() => {
                    if (feedback.parentNode) {
                        feedback.parentNode.removeChild(feedback);
                    }
                }, 300);
            }, 1500);
        }

        // Mobile-specific enhancements
        if (window.innerWidth <= 768) {
            // Add touch feedback for mobile
            document.querySelectorAll('.item-card').forEach(card => {
                card.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.98)';
                });
                
                card.addEventListener('touchend', function() {
                    this.style.transform = '';
                });
            });
            
            // Improve scroll performance
            let scrollTimeout;
            window.addEventListener('scroll', function() {
                if (scrollTimeout) {
                    clearTimeout(scrollTimeout);
                }
                
                scrollTimeout = setTimeout(function() {
                    // Add any scroll-based optimizations here
                }, 100);
            });
        }

        // Dynamic viewport height fix for mobile
        function setViewportHeight() {
            const vh = window.innerHeight * 0.01;
            document.documentElement.style.setProperty('--vh', `${vh}px`);
        }

        // Set on load and resize
        setViewportHeight();
        window.addEventListener('resize', setViewportHeight);
        window.addEventListener('orientationchange', setViewportHeight);

        // Theme Toggle Functionality
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');
        const html = document.documentElement;
        
        // Check for saved theme preference or default to light
        const currentTheme = localStorage.getItem('theme') || 'light';
        if (currentTheme === 'dark') {
            html.setAttribute('data-theme', 'dark');
            themeIcon.className = 'fas fa-sun';
            themeText.textContent = 'Light';
        }
        
        themeToggle.addEventListener('click', () => {
            const theme = html.getAttribute('data-theme');
            if (theme === 'dark') {
                html.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                themeIcon.className = 'fas fa-moon';
                themeText.textContent = 'Dark';
            } else {
                html.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                themeIcon.className = 'fas fa-sun';
                themeText.textContent = 'Light';
            }
        });
        
        // Text Size Controls
        const textDecrease = document.getElementById('textDecrease');
        const textIncrease = document.getElementById('textIncrease');
        const textReset = document.getElementById('textReset');
        const root = document.documentElement;
        
        // Get saved text size or default to 16px
        let currentSize = parseInt(localStorage.getItem('textSize')) || 16;
        root.style.setProperty('--base-font-size', currentSize + 'px');
        
        function updateTextSizeButtons() {
            // Remove active class from all buttons
            textDecrease.classList.remove('active');
            textIncrease.classList.remove('active');
            textReset.classList.remove('active');
            
            // Add active class to reset button if at default size
            if (currentSize === 16) {
                textReset.classList.add('active');
            }
        }
        
        updateTextSizeButtons();
        
        textDecrease.addEventListener('click', () => {
            if (currentSize > 12) {
                currentSize -= 2;
                root.style.setProperty('--base-font-size', currentSize + 'px');
                localStorage.setItem('textSize', currentSize);
                updateTextSizeButtons();
            }
        });
        
        textIncrease.addEventListener('click', () => {
            if (currentSize < 24) {
                currentSize += 2;
                root.style.setProperty('--base-font-size', currentSize + 'px');
                localStorage.setItem('textSize', currentSize);
                updateTextSizeButtons();
            }
        });
        
        textReset.addEventListener('click', () => {
            currentSize = 16;
            root.style.setProperty('--base-font-size', currentSize + 'px');
            localStorage.setItem('textSize', currentSize);
            updateTextSizeButtons();
        });
        
        // Loading Spinner
        function showLoading() {
            document.getElementById('loadingSpinner').classList.add('active');
        }
        
        function hideLoading() {
            document.getElementById('loadingSpinner').classList.remove('active');
        }
        
        // Search suggestions functionality
        const searchInputs = document.querySelectorAll("#search, #mobileSearch");
        const suggestionBoxes = document.querySelectorAll("#suggestions, #mobileSuggestions");
        
        searchInputs.forEach((searchInput, index) => {
            const suggestionBox = suggestionBoxes[index];
            let timeout;
            
            searchInput.addEventListener("input", function () {
                clearTimeout(timeout);
                const term = this.value.trim();
                if (term.length < 2) {
                    suggestionBox.style.display = "none";
                    return;
                }

                timeout = setTimeout(() => {
                    const searchField = document.querySelector(`select[name="search_field"]`).value;
                    fetch(`suggest.php?term=${encodeURIComponent(term)}&field=${encodeURIComponent(searchField)}`)
                        .then(res => res.json())
                        .then(data => {
                            suggestionBox.innerHTML = "";
                            if (data.length === 0) {
                                suggestionBox.style.display = "none";
                                return;
                            }

                            data.forEach(item => {
                                const li = document.createElement("li");
                                li.className = "suggestion-item";
                                li.textContent = item;
                                li.addEventListener("click", () => {
                                    searchInput.value = item;
                                    suggestionBox.style.display = "none";
                                });
                                suggestionBox.appendChild(li);
                            });

                            suggestionBox.style.display = "block";
                        })
                        .catch(error => {
                            console.error('Error fetching suggestions:', error);
                        });
                }, 200);
            });

            document.addEventListener("click", function (e) {
                if (!suggestionBox.contains(e.target) && e.target !== searchInput) {
                    suggestionBox.style.display = "none";
                }
            });
        });
        
        // Details modal functionality
        document.querySelectorAll('.details-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const item = JSON.parse(this.getAttribute('data-item'));
                const modalContent = document.getElementById('modalContent');
                
                let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-3"><i class="fas fa-box me-2"></i> Basic Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Item Code:</th>
                                    <td><strong>${item.item_code}</strong></td>
                                </tr>
                                <tr>
                                    <th>Item Name:</th>
                                    <td>${item.item_name}</td>
                                </tr>
                                <tr>
                                    <th>SKU:</th>
                                    <td>${item.sku || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Price:</th>
                                    <td><strong>&#2547;&nbsp;${parseFloat(item.price).toFixed(2)}</strong></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        <span class="status-indicator status-active"></span>
                                        Active
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-3"><i class="fas fa-tags me-2"></i> Classification</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Brand:</th>
                                    <td>${item.brand_name}</td>
                                </tr>
                                <tr>
                                    <th>Category:</th>
                                    <td>${item.category_name}</td>
                                </tr>
                                <tr>
                                    <th>Unit:</th>
                                    <td>${item.unit_name || 'N/A'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h6 class="mb-3"><i class="fas fa-warehouse me-2"></i> Stock Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Current Stock:</th>
                                    <td><strong>${parseInt(item.stock)}</strong></td>
                                </tr>
                                <tr>
                                    <th>Total Purchased:</th>
                                    <td>${parseInt(item.purchased_qty)}</td>
                                </tr>
                                <tr>
                                    <th>Total Sold:</th>
                                    <td>${parseInt(item.sold_qty)}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-3"><i class="fas fa-exchange-alt me-2"></i> Adjustments</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Sales Returns:</th>
                                    <td>${parseInt(item.sales_return_qty)}</td>
                                </tr>
                                <tr>
                                    <th>Purchase Returns:</th>
                                    <td>${parseInt(item.purchase_return_qty)}</td>
                                </tr>
                                <tr>
                                    <th>Adjustments:</th>
                                    <td>${parseInt(item.adjusted_qty)}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h6 class="mb-3"><i class="fas fa-file-alt me-2"></i> Description</h6>
                        <div class="p-3 bg-light rounded">
                            ${item.description || 'No description available'}
                        </div>
                    </div>
                `;
                
                modalContent.innerHTML = html;
            });
        });
        
        // Export functionality
        document.getElementById('exportBtn')?.addEventListener('click', function() {
            showLoading();
            setTimeout(() => {
                const table = document.querySelector('table');
                const workbook = XLSX.utils.table_to_book(table);
                XLSX.writeFile(workbook, 'inventory_search_results.xlsx');
                hideLoading();
            }, 500);
        });
        
        // Mobile export functionality
        document.getElementById('mobileExportBtn')?.addEventListener('click', function() {
            showLoading();
            setTimeout(() => {
                const tempTable = document.createElement('table');
                tempTable.innerHTML = document.querySelector('table').innerHTML;
                const workbook = XLSX.utils.table_to_book(tempTable);
                XLSX.writeFile(workbook, 'inventory_search_results.xlsx');
                hideLoading();
            }, 500);
        });
        
        // Search clear functionality
        document.getElementById('searchClear')?.addEventListener('click', function() {
            document.getElementById('search').value = '';
        });
        
        // Form submission with loading
        document.getElementById('desktopSearchForm')?.addEventListener('submit', showLoading);
        document.getElementById('mobileSearchForm')?.addEventListener('submit', showLoading);
        
        // Sync per-page selects between desktop and mobile
        document.getElementById('per_page')?.addEventListener('change', function() {
            const mobileSelect = document.getElementById('mobilePerPage');
            if (mobileSelect) mobileSelect.value = this.value;
        });

        document.getElementById('mobilePerPage')?.addEventListener('change', function() {
            const desktopSelect = document.getElementById('per_page');
            if (desktopSelect) desktopSelect.value = this.value;
        });
        
        // Add fade-in animation to elements
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });
        
        // Add tooltip for clickable cells
        document.addEventListener('DOMContentLoaded', function() {
            // Add tooltips to clickable cells
            const clickableCells = document.querySelectorAll('.clickable-cell');
            clickableCells.forEach(cell => {
                cell.title = 'Click to copy';
            });
            
            // Add tooltips to clickable items
            const clickableItems = document.querySelectorAll('.clickable-item');
            clickableItems.forEach(item => {
                item.title = 'Click to copy';
            });
        });
    </script>
</body>
</html>
<?php
// Close database connection
if (isset($stmt)) $stmt->close();
 $mysqli->close();
?>