<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_search_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Configuration - move these to a separate config file in production
require_once 'config.php'; // Suggested: create this file outside web root
// Initialize database connection
 $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
if ($mysqli->connect_errno) {
    error_log("Database connection failed: " . $mysqli->connect_error);
    die("System temporarily unavailable. Please try again later.");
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
// Highlight search term function - MODIFIED TO NOT SPLIT BY SPACES
function highlightSearchTerm($text, $search) {
    if (empty(trim($search))) {
        return $text; // Already sanitized
    }
    
    // Use the entire search term as a whole, don't split by spaces
    $text = preg_replace(
        '/(' . preg_quote($search, '/') . ')/iu',
        '<span class="highlight">$1</span>',
        $text
    );
    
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
 $units = fetchFilterOptions($mysqli, 'db_units', 'id', 'unit_name'); // Added units fetch

// Process search parameters
 $search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
 $brand = isset($_GET['brand']) && is_numeric($_GET['brand']) ? (int)$_GET['brand'] : null;
 $category = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
 $unit = isset($_GET['unit']) && is_numeric($_GET['unit']) ? (int)$_GET['unit'] : null; // Added unit parameter
 $page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
 $offset = ($page - 1) * $perPage;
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
    u.unit_name,  -- Added unit_name
    i.description
FROM db_items i
LEFT JOIN db_brands b ON i.brand_id = b.id
LEFT JOIN db_category c ON i.category_id = c.id
LEFT JOIN db_units u ON i.unit_id = u.id  -- Added unit join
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
AND i.status = 1  -- Added condition to only show active items
";
 $params = [];
 $types = '';
// Search conditions - MODIFIED TO INCLUDE BRAND, CATEGORY AND UNIT
if (!empty($search)) {
    $words = array_filter(explode(' ', $search));
    $searchConditions = [];
    foreach ($words as $word) {
        $searchConditions[] = "(i.item_code LIKE CONCAT('%', ?, '%') OR i.item_name LIKE CONCAT('%', ?, '%') OR i.sku LIKE CONCAT('%', ?, '%') OR b.brand_name LIKE CONCAT('%', ?, '%') OR c.category_name LIKE CONCAT('%', ?, '%') OR u.unit_name LIKE CONCAT('%', ?, '%'))";
        $params = array_merge($params, [$word, $word, $word, $word, $word, $word]);
        $types .= 'ssssss';
    }
    if (!empty($searchConditions)) {
        $sql .= " AND (" . implode(' AND ', $searchConditions) . ")";
    }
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
// Unit filter - Added
if ($unit !== null) {
    $sql .= " AND i.unit_id = ?";
    $params[] = $unit;
    $types .= 'i';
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
 $sql .= " ORDER BY i.item_code ASC LIMIT ? OFFSET ?";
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Inventory Search</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2451d3;
            --secondary: #858796;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
            --highlight: #dba702; /* Highlight color */
        }
        
        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }
        
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #ecf0f5 !important;
            color: #333;
            padding: 12px 15px 40px 15px !important;
            margin: 0 !important;
        }
        
        .container, .container-fluid {
            max-width: 100% !important;
            width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin: 0 !important;
        }
        
        .search-card {
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
            background: #ffffff;
            border: 1px solid #d2d6de;
        }
        
        .card-header {
            background-color: var(--primary);
            color: white;
            border-radius: 4px 4px 0 0 !important;
        }
        
        .highlight {
            background-color: var(--highlight);
            font-weight: bold;
            padding: 0.1em 0.2em;
            border-radius: 3px;
            color: #000; /* Text color for highlighted text */
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table th {
            background-color: var(--primary);
            color: white;
            border-bottom: none;
        }
        
        .table td, .table th {
            vertical-align: middle;
            padding: 0.75rem 1rem;
        }
        
        .badge-stock {
            background-color: var(--success);
            color: white;
        }
        
        .badge-out-of-stock {
            background-color: var(--danger);
            color: white;
        }
        
        .badge-low-stock {
            background-color: var(--warning);
            color: white;
        }
        
        .search-btn {
            background-color: var(--primary);
            border: none;
        }
        
        .search-btn:hover {
            background-color: #3a5bc7;
        }
        
        .reset-btn {
            background-color: var(--secondary);
            border: none;
        }
        
        .reset-btn:hover {
            background-color: #6c757d;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .pagination .page-link {
            color: var(--primary);
        }
        
        .result-count {
            color: var(--secondary);
            font-size: 0.9rem;
        }
        
        .export-btn {
            background-color: var(--success);
            border: none;
            color:#fff;
        }
        
        .export-btn:hover {
            background-color: #17a673;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        
        .status-active {
            background-color: var(--success);
        }
        
        .status-inactive {
            background-color: var(--danger);
        }
        
        /* Mobile Optimizations */
        @media (max-width: 768px) {
            .mobile-hidden {
                display: none;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .card {
                margin-bottom: 15px;
            }
            
            .btn {
                padding: 0.5rem 0.75rem;
                font-size: 0.9rem;
            }
            
            .form-control, .form-select {
                font-size: 1rem;
                padding: 0.75rem;
            }
            
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .page-link {
                padding: 0.5rem 0.75rem;
                margin: 0.2rem;
            }
            
            /* Mobile navigation */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background-color: white;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
                z-index: 1000;
                display: flex;
                justify-content: space-around;
                padding: 10px 0;
            }
            
            .bottom-nav a {
                text-align: center;
                color: var(--dark);
                text-decoration: none;
                font-size: 0.8rem;
            }
            
            .bottom-nav i {
                display: block;
                font-size: 1.5rem;
                margin-bottom: 5px;
            }
            
            .bottom-nav a.active {
                color: var(--primary);
            }
            
            /* Card view for mobile */
            .item-card {
                border: 1px solid #ddd;
                border-radius: 10px;
                padding: 15px;
                margin-bottom: 15px;
                background-color: white;
                box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            }
            
            .item-card .item-name {
                font-weight: bold;
                margin-bottom: 10px;
                font-size: 1.1rem;
            }
            
            .item-card .item-code {
                color: var(--secondary);
                font-size: 0.9rem;
            }
            
            .item-card .item-details {
                display: flex;
                justify-content: space-between;
                margin-top: 10px;
            }
            
            .item-card .item-detail {
                text-align: center;
            }
            
            .item-card .item-detail-label {
                font-size: 0.75rem;
                color: var(--secondary);
            }
            
            .item-card .item-detail-value {
                font-weight: bold;
            }
            
            .item-card .item-actions {
                margin-top: 10px;
                text-align: right;
            }
            
            /* Search bar improvements */
            .search-input-group {
                position: relative;
            }
            
            .search-clear {
                position: absolute;
                right: 40px;
                top: 50%;
                transform: translateY(-50%);
                cursor: pointer;
                color: #999;
                z-index: 10;
            }
        }
        
        /* Desktop view */
        @media (min-width: 769px) {
            .bottom-nav {
                display: none;
            }
            
            .mobile-card-view {
                display: none;
            }
        }
        
        /* Sticky search bar for mobile */
        @media (max-width: 768px) {
            .sticky-search {
                position: sticky;
                top: 0;
                z-index: 100;
                background-color: #f8f9fc;
                padding: 10px 0;
                box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            }
        }
    </style>
</head>
<body class="notranslate">
    <div class="container-fluid px-0 py-1">
        <!-- Mobile Search Bar -->
        <div class="sticky-search d-md-none">
            <div class="card search-card">
                <div class="card-body py-2">
                    <form method="get">
                        <div class="search-input-group mb-2">
                            <input type="text" class="form-control" id="mobileSearch" name="search" 
                                   placeholder="Search items..." value="<?= $search ?>">
                        </div>
                        <div class="d-flex flex-wrap justify-content-between">
                            <div>
                                <button type="submit" class="btn search-btn btn-sm me-1">
                                    <i class="fas fa-search"></i>
                                </button>
                                <a href="?" class="btn reset-btn btn-sm me-1">
                                    <i class="fas fa-sync-alt"></i>
                                </a>
                                <div class="d-inline-block">
                                    <select class="form-select form-select-sm" id="mobilePerPage" name="per_page" style="width: auto;">
                                        <?php foreach ($allowedPerPage as $option): ?>
                                            <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                                                <?= $option ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <button type="button" class="btn export-btn btn-sm" id="mobileExportBtn">
                                <i class="fas fa-file-export"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Desktop Search Card -->
        <div class="card search-card d-none d-md-block">
            <div class="card-header py-3">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-search me-2"></i>Advanced Inventory Search</h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search Terms</label>
                        <div class="search-input-group">
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Item code, name, SKU, description, brand, category, unit..." value="<?= $search ?>">
                            <span class="search-clear" id="searchClear"></span>
                        </div>
                        <div class="form-text">Separate multiple terms with spaces (AND search)</div>
                    </div>
                    
                    <div class="col-md-2">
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
                    
                    <div class="col-md-2">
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
                    
                    <div class="col-md-2">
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
                    
                    <div class="col-md-2">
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
                            <div class="d-flex align-items-center">
                                <button type="submit" class="btn search-btn me-2">
                                    <i class="fas fa-search me-1"></i> Search
                                </button>
                                <a href="?" class="btn reset-btn">
                                    <i class="fas fa-sync-alt me-1"></i> Reset
                                </a>
                            </div>
                            <?php if ($result && $result->num_rows > 0): ?>
                            <div>
                                <button type="button" class="btn export-btn" id="exportBtn">
                                    <i class="fas fa-file-export me-1"></i> Export
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($result): ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="result-count">
                    Showing <?= ($offset + 1) ?>-<?= min($offset + $perPage, $totalResults) ?> of <?= number_format($totalResults) ?> results
                    <span class="ms-2"><i class="fas fa-info-circle text-info"></i> Only showing active items</span>
                </div>
                <?php if ($totalResults > $perPage): ?>
                <nav>
                    <ul class="pagination mb-0">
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
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Item Name</th>
                            <th class="mobile-hidden">SKU</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th class="mobile-hidden">Purchased</th>
                            <th class="mobile-hidden">Sold</th>
                            <th>Brand</th>
                            <th class="mobile-hidden">Category</th>
                            <th class="mobile-hidden">Unit</th>
                            <th class="text-center"><i class="fas fa-ellipsis-v"></i></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['item_code'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
                                    <td class="mobile-hidden"><?= highlightSearchTerm(htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
                                    <td><?= number_format($row['price'], 2) ?></td>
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
                                    <td class="mobile-hidden"><?= number_format($row['purchased_qty']) ?></td>
                                    <td class="mobile-hidden"><?= number_format($row['sold_qty']) ?></td>
                                    <td><?= highlightSearchTerm(htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
                                    <td class="mobile-hidden"><?= highlightSearchTerm(htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
                                    <td class="mobile-hidden"><?= highlightSearchTerm(htmlspecialchars($row['unit_name'], ENT_QUOTES, 'UTF-8'), $search) ?></td>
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
                                <td colspan="11" class="text-center py-4">
                                    <i class="fas fa-exclamation-circle fa-2x text-muted mb-3"></i>
                                    <h5 class="text-muted">No active items found matching your criteria</h5>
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
                    // Reset the result pointer for the card view
                    $result->data_seek(0);
                    while ($row = $result->fetch_assoc()): 
                    ?>
                        <div class="item-card">
                            <div class="item-name"><?= highlightSearchTerm(htmlspecialchars($row['item_name'], ENT_QUOTES, 'UTF-8'), $search) ?></div>
                            <div class="item-code"><?= highlightSearchTerm(htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'), $search) ?></div>
                            
                            <div class="item-details">
                                <div class="item-detail">
                                    <div class="item-detail-label">Price</div>
                                    <div class="item-detail-value"><?= number_format($row['price'], 2) ?></div>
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
                                    <div class="item-detail-value"><?= highlightSearchTerm(htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'), $search) ?></div>
                                </div>
                                <div class="item-detail">
                                    <div class="item-detail-label">Unit</div>
                                    <div class="item-detail-value"><?= highlightSearchTerm(htmlspecialchars($row['unit_name'], ENT_QUOTES, 'UTF-8'), $search) ?></div>
                                </div>
                            </div>
                            
                            <div class="item-actions">
                                <button class="btn btn-sm btn-outline-primary details-btn" 
                                        data-bs-toggle="modal" data-bs-target="#detailsModal"
                                        data-item='<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>'>
                                    <i class="fas fa-eye"></i> Details
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-circle fa-2x text-muted mb-3"></i>
                        <h5 class="text-muted">No active items found matching your criteria</h5>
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
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Item Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
        // Details modal functionality
        document.querySelectorAll('.details-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const item = JSON.parse(this.getAttribute('data-item'));
                const modalContent = document.getElementById('modalContent');
                const searchTerm = '<?= addslashes($search) ?>';
                
                let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Basic Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Item Code:</th>
                                    <td>${item.item_code}</td>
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
                                    <td>${parseFloat(item.price).toFixed(2)}</td>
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
                            <h6>Classification</h6>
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
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6>Stock Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Current Stock:</th>
                                    <td>${parseInt(item.stock)}</td>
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
                            <h6>Adjustments</h6>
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
                    
                    <div class="mt-3">
                        <h6>Description</h6>
                        <div class="p-3 bg-light rounded">
                            ${item.description || 'No description available'}
                        </div>
                    </div>
                `;
                
                modalContent.innerHTML = html;
                
                // Apply highlighting to modal content
                if (searchTerm) {
                    const regex = new RegExp(searchTerm, 'gi');
                    modalContent.innerHTML = modalContent.innerHTML.replace(
                        regex,
                        match => `<span class="highlight">${match}</span>`
                    );
                }
            });
        });
        
        // Export functionality
        document.getElementById('exportBtn')?.addEventListener('click', function() {
            // Get all visible data from the table
            const table = document.querySelector('table');
            const workbook = XLSX.utils.table_to_book(table);
            XLSX.writeFile(workbook, 'inventory_search_results.xlsx');
        });
        
        // Mobile export functionality
        document.getElementById('mobileExportBtn')?.addEventListener('click', function() {
            // Create a temporary table with all data for export
            const tempTable = document.createElement('table');
            tempTable.innerHTML = document.querySelector('table').innerHTML;
            const workbook = XLSX.utils.table_to_book(tempTable);
            XLSX.writeFile(workbook, 'inventory_search_results.xlsx');
        });
        
        // Search clear functionality
        document.getElementById('searchClear')?.addEventListener('click', function() {
            document.getElementById('search').value = '';
        });
        
        // Sync per-page selects between desktop and mobile
        document.getElementById('per_page')?.addEventListener('change', function() {
            document.getElementById('mobilePerPage').value = this.value;
        });

        document.getElementById('mobilePerPage')?.addEventListener('change', function() {
            document.getElementById('per_page').value = this.value;
        });
    </script>
</body>
</html>
<?php
// Close database connection
if (isset($stmt)) $stmt->close();
 $mysqli->close();
?>