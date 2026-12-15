<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_item_info_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Database connection
 $host = APP_DB_HOST;
 $user = APP_DB_USER;
 $password = APP_DB_PASS;
 $database = APP_DB_NAME;

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

 $conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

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
 $search_term = trim($_GET['search_term'] ?? '');
 $filters = $_GET['filters'] ?? [];

// Pagination settings
 $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $offset = ($page - 1) * $per_page;

// Process edit submission (still uses POST)
if ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_code'])) {
    $item_code = $_POST['item_code'];
    $item_name = $_POST['item_name'];
    $sku_hsn = $_POST['sku_hsn'];
    $item_for = $_POST['item_for'];
    $model_description = $_POST['model_description'];
    $item_description = $_POST['item_description'];
    $part_description = $_POST['part_description'];
    $size = $_POST['size'] ?? '';
    $teeth = $_POST['teeth'] ?? '';
    $price = $_POST['price'] ?? '0.00'; // Added price capture
    
    // Determine the actual column name for SKU HSN
    $skuColumn = in_array('sku_hsn', $actualColumns) ? 'sku_hsn' : (in_array('sku hsn', $actualColumns) ? '`sku hsn`' : 'sku');
    
    $update_sql = "UPDATE db_items SET 
        item_name=?, $skuColumn=?, item_for=?, model_description=?, 
        item_description=?, part_description=?, size=?, teeth=?, price=? 
        WHERE item_code=?";
    
    $stmt = $conn->prepare($update_sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    // Updated bind_param to include price (s for string) and total count is now 10
    $stmt->bind_param("ssssssssss", $item_name, $sku_hsn, $item_for, $model_description, 
                      $item_description, $part_description, $size, $teeth, $price, $item_code);
    
    if ($stmt->execute()) {
        $success_msg = "Record updated successfully";
    } else {
        $error_msg = "Error updating record: " . $stmt->error;
    }
    $stmt->close();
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

// Fetch data with column aliases and pagination
 $sql = "SELECT 
        item_code, 
        item_name, 
        $skuColumn AS sku_hsn, 
        item_for, 
        model_description, 
        item_description, 
        part_description,
        size,
        teeth,
        price -- Added price to SELECT
        FROM db_items $where_clause ORDER BY item_name LIMIT ? OFFSET ?";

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
        /* Right align price column for better readability */
        th:nth-last-child(2), td:nth-last-child(2) {
            text-align: right;
            font-weight: bold;
            color: #2c3e50;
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
            width: 92%; 
            max-width: 620px; 
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            box-sizing: border-box;
            border-radius: 6px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.22);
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
                           value="<?php echo htmlspecialchars($search_term); ?>" 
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
                                                echo htmlspecialchars($filters[$col]);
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
                                                           data-value="<?php echo htmlspecialchars($row[$col]); ?>"
                                                           class="<?php echo (isset($filters[$col]) && $filters[$col] == $row[$col]) ? 'selected' : ''; ?>">
                                                            <?php echo htmlspecialchars($row[$col]); ?>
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
                                       value="<?php echo isset($filters[$col]) ? htmlspecialchars($filters[$col]) : ''; ?>">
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
                            <th>Price</th> <!-- Added Price Header -->
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr id="row_<?php echo htmlspecialchars($item['item_code']); ?>">
                                <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['sku_hsn']); ?></td>
                                <td><?php echo htmlspecialchars($item['item_for']); ?></td>
                                <td><?php echo htmlspecialchars($item['model_description']); ?></td>
                                <td class="description-cell" title="<?php echo htmlspecialchars($item['item_description']); ?>">
                                    <?php echo htmlspecialchars($item['item_description']); ?>
                                </td>
                                <td class="description-cell" title="<?php echo htmlspecialchars($item['part_description']); ?>">
                                    <?php echo htmlspecialchars($item['part_description']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['size']); ?></td>
                                <td><?php echo htmlspecialchars($item['teeth']); ?></td>
                                <td><?php echo htmlspecialchars($item['price']); ?></td> <!-- Added Price Cell -->
                                <td>
                                    <button class="edit-btn" data-item='<?php echo json_encode($item); ?>'>Edit</button>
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
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Edit Item</h2>
            <form method="post" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="item_code" id="edit_item_code">
                
                <div class="form-group">
                    <label for="edit_item_name">Item Name:</label>
                    <input type="text" id="edit_item_name" name="item_name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_sku_hsn">SKU HSN:</label>
                    <input type="text" id="edit_sku_hsn" name="sku_hsn">
                </div>
                
                <div class="form-group">
                    <label for="edit_item_for">Item For:</label>
                    <input type="text" id="edit_item_for" name="item_for">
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
                
                <div class="form-group">
                    <label for="edit_size">Size:</label>
                    <input type="text" id="edit_size" name="size">
                </div>
                
                <div class="form-group">
                    <label for="edit_teeth">Teeth:</label>
                    <input type="text" id="edit_teeth" name="teeth">
                </div>
                
                <div class="form-group">
                    <label for="edit_price">Price:</label> <!-- Added Price Input -->
                    <input type="number" step="0.01" id="edit_price" name="price">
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
            
            // Handle edit form submission with AJAX
            const editForm = document.getElementById('editForm');
            editForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Show loading spinner
                document.getElementById('saveSpinner').style.display = 'inline-block';
                
                // Create form data
                const formData = new FormData(editForm);
                
                // Send AJAX request
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    // Hide loading spinner
                    document.getElementById('saveSpinner').style.display = 'none';
                    
                    // Parse response to check if update was successful
                    // Since we're getting the full HTML back, we need to check for success message
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(data, 'text/html');
                    
                    // Check for success message
                    const successMsg = doc.querySelector('.msg.success');
                    const errorMsg = doc.querySelector('.msg.error');
                    
                    if (successMsg) {
                        // Update the table row with new data
                        updateTableRow(formData);
                        
                        // Show success message
                        showMessage(successMsg.textContent, 'success');
                        
                        // Close modal
                        modal.style.display = 'none';
                    } else if (errorMsg) {
                        // Show error message
                        showMessage(errorMsg.textContent, 'error');
                    } else {
                        // Default success message
                        showMessage('Record updated successfully', 'success');
                        
                        // Update the table row with new data
                        updateTableRow(formData);
                        
                        // Close modal
                        modal.style.display = 'none';
                    }
                })
                .catch(error => {
                    // Hide loading spinner
                    document.getElementById('saveSpinner').style.display = 'none';
                    
                    // Show error message
                    showMessage('Error updating record: ' + error.message, 'error');
                });
            });
        });
        
        function updateTableRow(formData) {
            const itemCode = formData.get('item_code');
            const row = document.getElementById('row_' + itemCode);
            
            if (row) {
                // Update all cells with new data
                row.cells[0].textContent = itemCode;
                row.cells[1].textContent = formData.get('item_name');
                row.cells[2].textContent = formData.get('sku_hsn');
                row.cells[3].textContent = formData.get('item_for');
                row.cells[4].textContent = formData.get('model_description');
                row.cells[5].textContent = formData.get('item_description');
                row.cells[5].title = formData.get('item_description');
                row.cells[6].textContent = formData.get('part_description');
                row.cells[6].title = formData.get('part_description');
                row.cells[7].textContent = formData.get('size');
                row.cells[8].textContent = formData.get('teeth');
                row.cells[9].textContent = formData.get('price'); // Update price cell
                
                // Update the edit button's data attribute
                const editBtn = row.querySelector('.edit-btn');
                if (editBtn) {
                    const updatedItem = {
                        item_code: itemCode,
                        item_name: formData.get('item_name'),
                        sku_hsn: formData.get('sku_hsn'),
                        item_for: formData.get('item_for'),
                        model_description: formData.get('model_description'),
                        item_description: formData.get('item_description'),
                        part_description: formData.get('part_description'),
                        size: formData.get('size'),
                        teeth: formData.get('teeth'),
                        price: formData.get('price') // Add price to object
                    };
                    editBtn.setAttribute('data-item', JSON.stringify(updatedItem));
                }
                
                // Highlight the updated row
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
                document.getElementById('edit_item_code').value = item.item_code || '';
                document.getElementById('edit_item_name').value = item.item_name || '';
                document.getElementById('edit_sku_hsn').value = item.sku_hsn || '';
                document.getElementById('edit_item_for').value = item.item_for || '';
                document.getElementById('edit_model_description').value = item.model_description || '';
                document.getElementById('edit_item_description').value = item.item_description || '';
                document.getElementById('edit_part_description').value = item.part_description || '';
                document.getElementById('edit_size').value = item.size || '';
                document.getElementById('edit_teeth').value = item.teeth || '';
                document.getElementById('edit_price').value = item.price || ''; // Set price value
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