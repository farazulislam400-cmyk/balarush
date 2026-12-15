<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("adv_ledger_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
 $host = APP_DB_HOST;
 $user = APP_DB_USER;
 $password = APP_DB_PASS;
 $database = APP_DB_NAME;

// Create connection with error handling
try {
    $mysqli = new mysqli($host, $user, $password, $database);
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// Fetch customers for dropdown - only those with status = 1
try {
    $customerDropdownQuery = "SELECT id, customer_name, mobile FROM db_customers WHERE status = 1 ORDER BY customer_name ASC";
    $customerDropdownResult = $mysqli->query($customerDropdownQuery);
    if (!$customerDropdownResult) {
        throw new Exception("Error fetching customers: " . $mysqli->error);
    }
} catch (Exception $e) {
    die("Query Error: " . $e->getMessage());
}

 $selectedCustomerID = isset($_GET['customer']) ? (int)$_GET['customer'] : '';
 $startDate = $_GET['start_date'] ?? date('Y-m-01');
 $endDate   = $_GET['end_date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en" class="notranslate" translate="no">
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <title>Customer Ledger Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
            display: none !important;
            visibility: hidden !important;
        }
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #ecf0f5;
            color: #333;
            line-height: 1.6;
            padding: 15px;
            margin: 0;
        }
        
        .container {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        
        /* Filter Section */
        .filter-section {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .filter-section h2 {
            margin-bottom: 20px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: flex-end;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 2px rgba(74, 144, 226, 0.2);
        }
        
        /* Searchable Dropdown */
        .searchable-dropdown {
            position: relative;
        }
        
        .dropdown-container {
            position: relative;
        }
        
        #search-customer {
            width: 100%;
            padding-right: 35px;
        }
        
        .dropdown-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
            pointer-events: none;
        }
        
        .dropdown-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 6px 6px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 100;
            display: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .dropdown-list.active {
            display: block;
        }
        
        .dropdown-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
        }
        
        .dropdown-item:hover, .dropdown-item.selected {
            background-color: #f0f7ff;
        }
        
        .dropdown-item:last-child {
            border-bottom: none;
        }
        
        .customer-name {
            font-weight: 500;
        }
        
        .customer-mobile {
            font-size: 12px;
            color: #666;
        }
        
        .no-results {
            padding: 15px;
            color: #777;
            text-align: center;
        }
        
        .btn {
            background-color: #4a90e2;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: background-color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn:hover {
            background-color: #3a7bc8;
        }
        
        .btn-print {
            background-color: #27ae60;
        }
        
        .btn-print:hover {
            background-color: #219653;
        }
        
        .btn-download {
            background-color: #e74c3c;
        }
        
        .btn-download:hover {
            background-color: #c0392b;
        }
        
        /* Report Styles */
        .report-header {
            background-color: white;
            border-radius: 10px 10px 0 0;
            padding: 25px;
            border-bottom: 1px solid #eee;
        }
        
        .report-header h2 {
            margin-bottom: 15px;
            color: #2c3e50;
            text-align: center;
        }
        
        .report-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .report-info div {
            padding: 8px 0;
        }
        
        #ledger-report {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: 500;
            color: #555;
            position: sticky;
            top: 0;
        }
        
        .text-right {
            text-align: right;
        }
        
        .positive-balance {
            color: #27ae60;
            font-weight: 500;
        }
        
        .negative-balance {
            color: #e74c3c;
            font-weight: 500;
        }
        
        .totals-row {
            background-color: #f8f9fa;
            font-weight: 500;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .centered {
            text-align: center;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .no-data {
            padding: 40px;
            text-align: center;
            color: #777;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .no-data i {
            font-size: 48px;
            color: #bbb;
            margin-bottom: 15px;
        }
        
        .error-message {
            padding: 20px;
            background-color: #fff3f3;
            border-left: 4px solid #e74c3c;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .error-message h3 {
            color: #e74c3c;
            margin-bottom: 10px;
        }
        
        /* Print Styles */
        @media print {
            body {
                background-color: white;
                font-size: 12px;
            }
            
            .container {
                max-width: 100%;
                padding: 0;
            }
            
            .no-print {
                display: none !important;
            }
            
            #ledger-report {
                box-shadow: none;
                border-radius: 0;
            }
            
            .report-header {
                border-radius: 0;
            }
            
            table {
                page-break-inside: auto;
            }
            
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            
            thead {
                display: table-header-group;
            }
            
            tfoot {
                display: table-footer-group;
            }
            
            .negative-balance, .positive-balance {
                color: black;
            }
            
            .totals-row {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            th {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="filter-section no-print">
        <h2><i class="fas fa-book"></i> Customer Ledger Report</h2>
        
        <form method="GET" action="">
            <div class="form-row">
                <div class="form-group searchable-dropdown">
                    <label for="search-customer">Search Customer</label>
                    <div class="dropdown-container">
                        <input type="search" id="search-customer" placeholder="Type customer name or mobile..." autocomplete="off">
                        <i class="fas fa-chevron-down dropdown-icon"></i>
                        <div class="dropdown-list" id="customer-dropdown-list"></div>
                    </div>
                    <select name="customer" id="customer-select" style="display: none;">
                        <?php 
                        if ($customerDropdownResult->num_rows > 0) {
                            while ($row = $customerDropdownResult->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" data-name="<?= htmlspecialchars($row['customer_name']) ?>" data-mobile="<?= htmlspecialchars($row['mobile']) ?>" <?= $row['id'] == $selectedCustomerID ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['customer_name']) ?> (<?= $row['mobile'] ?>)
                                </option>
                            <?php endwhile;
                        } else {
                            echo "<option disabled>No active customers found</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="start_date">From Date</label>
                    <input type="date" name="start_date" id="start_date" value="<?= $startDate ?>">
                </div>
                
                <div class="form-group">
                    <label for="end_date">To Date</label>
                    <input type="date" name="end_date" id="end_date" value="<?= $endDate ?>">
                </div>
                
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn"><i class="fas fa-sync-alt"></i> Generate Report</button>
                </div>
            </div>
        </form>
    </div>

<?php
if (empty($selectedCustomerID)) {
    // Display a friendly message when no customer is selected
    echo "<div class='no-data'>
        <i class='fas fa-user-circle'></i>
        <h3>No Customer Selected</h3>
        <p>Please select a customer from the dropdown above to generate their ledger report.</p>
    </div>";
} else {
    try {
        // Get customer details including opening balance - only if status = 1
        $customerQuery = $mysqli->prepare("SELECT customer_name, opening_balance, mobile, email FROM db_customers WHERE id = ? AND status = 1");
        if (!$customerQuery) {
            throw new Exception("Prepare failed: " . $mysqli->error);
        }
        
        $customerQuery->bind_param("i", $selectedCustomerID);
        if (!$customerQuery->execute()) {
            throw new Exception("Execute failed: " . $customerQuery->error);
        }
        
        $customerResult = $customerQuery->get_result();
        
        if ($customerRow = $customerResult->fetch_assoc()) {
            $openingBalance = (float)$customerRow['opening_balance'];
            
            echo "<div id='ledger-report'>";
            echo "<div class='report-header'>";
            echo "<h2>Customer Ledger Report</h2>";
            echo "<div class='report-info'>";
            echo "<div><strong>Customer:</strong> " . htmlspecialchars($customerRow['customer_name']) . "</div>";
            echo "<div><strong>Mobile:</strong> " . htmlspecialchars($customerRow['mobile']) . "</div>";
            echo "<div><strong>Email:</strong> " . htmlspecialchars($customerRow['email']) . "</div>";
            echo "<div><strong>Period:</strong> " . date('d M Y', strtotime($startDate)) . " to " . date('d M Y', strtotime($endDate)) . "</div>";
            echo "<div><strong>Generated On:</strong> " . date('d M Y h:i A') . "</div>";
            echo "</div>";
            echo "</div>";
            
            // Simplified approach - execute separate queries for each transaction type
            $transactions = [];
            
            // 1. Sales
            $salesQuery = $mysqli->prepare("
                SELECT s.reference_no AS invoice_no, s.sales_date AS sales_date, 'Sale' AS transaction_type,
                       s.grand_total AS invoice_total, 0 AS paid_payment, s.id as transaction_id, 'sale' as source
                FROM db_sales s
                WHERE s.customer_id = ? AND s.sales_date BETWEEN ? AND ?
                ORDER BY sales_date ASC");
            
            if ($salesQuery) {
                $salesQuery->bind_param("iss", $selectedCustomerID, $startDate, $endDate);
                $salesQuery->execute();
                $salesResult = $salesQuery->get_result();
                while ($row = $salesResult->fetch_assoc()) {
                    $transactions[] = $row;
                }
                $salesQuery->close();
            }
            
            // 2. Sales Payments
            $paymentQuery = $mysqli->prepare("
                SELECT p.payment_code AS invoice_no, p.payment_date AS sales_date, 'Payment' AS transaction_type,
                       0 AS invoice_total, p.payment AS paid_payment, p.id as transaction_id, 'payment' as source
                FROM db_salespayments p
                WHERE p.customer_id = ? AND p.payment_date BETWEEN ? AND ?
                ORDER BY payment_date ASC");
            
            if ($paymentQuery) {
                $paymentQuery->bind_param("iss", $selectedCustomerID, $startDate, $endDate);
                $paymentQuery->execute();
                $paymentResult = $paymentQuery->get_result();
                while ($row = $paymentResult->fetch_assoc()) {
                    $transactions[] = $row;
                }
                $paymentQuery->close();
            }
            
            // 3. Customer Payments
            $custPaymentQuery = $mysqli->prepare("
                SELECT cp.id AS invoice_no, cp.payment_date AS sales_date, 
                       CONCAT('Customer Payment (', cp.payment_type, ')') AS transaction_type,
                       0 AS invoice_total, cp.payment AS paid_payment, cp.id as transaction_id, 'customer_payment' as source
                FROM db_customer_payments cp
                WHERE cp.customer_id = ? AND cp.payment_date BETWEEN ? AND ? AND cp.status = 1
                ORDER BY payment_date ASC");
            
            if ($custPaymentQuery) {
                $custPaymentQuery->bind_param("iss", $selectedCustomerID, $startDate, $endDate);
                $custPaymentQuery->execute();
                $custPaymentResult = $custPaymentQuery->get_result();
                while ($row = $custPaymentResult->fetch_assoc()) {
                    $transactions[] = $row;
                }
                $custPaymentQuery->close();
            }
            
            // 4. Sales Returns
            $returnQuery = $mysqli->prepare("
                SELECT sr.reference_no AS invoice_no, sr.return_date AS sales_date, 'Sales Return' AS transaction_type,
                       -sr.grand_total AS invoice_total, 0 AS paid_payment, sr.id as transaction_id, 'return' as source
                FROM db_salesreturn sr
                WHERE sr.customer_id = ? AND sr.return_date BETWEEN ? AND ?
                ORDER BY return_date ASC");
            
            if ($returnQuery) {
                $returnQuery->bind_param("iss", $selectedCustomerID, $startDate, $endDate);
                $returnQuery->execute();
                $returnResult = $returnQuery->get_result();
                while ($row = $returnResult->fetch_assoc()) {
                    $transactions[] = $row;
                }
                $returnQuery->close();
            }
            
            // 5. Payment Returns
            $paymentReturnQuery = $mysqli->prepare("
                SELECT spr.payment_code AS invoice_no, spr.payment_date AS sales_date, 'Payment Return' AS transaction_type,
                       0 AS invoice_total, -spr.payment AS paid_payment, spr.id as transaction_id, 'payment_return' as source
                FROM db_salespaymentsreturn spr
                WHERE spr.customer_id = ? AND spr.payment_date BETWEEN ? AND ?
                ORDER BY payment_date ASC");
            
            if ($paymentReturnQuery) {
                $paymentReturnQuery->bind_param("iss", $selectedCustomerID, $startDate, $endDate);
                $paymentReturnQuery->execute();
                $paymentReturnResult = $paymentReturnQuery->get_result();
                while ($row = $paymentReturnResult->fetch_assoc()) {
                    $transactions[] = $row;
                }
                $paymentReturnQuery->close();
            }
            
            // Sort all transactions by date
            usort($transactions, function($a, $b) {
                $dateA = strtotime($a['sales_date']);
                $dateB = strtotime($b['sales_date']);
                if ($dateA == $dateB) {
                    return $a['transaction_id'] - $b['transaction_id'];
                }
                return $dateA - $dateB;
            });
            
            if (count($transactions) > 0) {
                echo "<table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference No</th>
                        <th>Description</th>
                        <th class='text-right'>Debit</th>
                        <th class='text-right'>Credit</th>
                        <th class='text-right'>Balance</th>
                    </tr>
                </thead>
                <tbody>";
                
                // Initialize running balance with opening balance
                $runningBalance = $openingBalance;
                $totalDebit = $totalCredit = 0;
                
                // Display opening balance row
                $balanceClass = $runningBalance < 0 ? 'negative-balance' : 'positive-balance';
                echo "<tr>
                    <td>" . date('d M Y', strtotime($startDate)) . "</td>
                    <td>OPENING</td>
                    <td>Opening Balance</td>
                    <td class='text-right'></td>
                    <td class='text-right'></td>
                    <td class='text-right $balanceClass'>" . number_format($runningBalance, 2) . "</td>
                </tr>";
                
                foreach ($transactions as $row) {
                    $date = date('d M Y', strtotime($row['sales_date']));
                    $invoiceTotal = (float)$row['invoice_total'];
                    $paid = (float)$row['paid_payment'];
                    $type = $row['transaction_type'];
                    $debit = $credit = 0;
                    
                    // Determine debit/credit amounts based on transaction type
                    if ($type == 'Sale') {
                        $debit = $invoiceTotal;
                        $runningBalance += $debit;
                        $totalDebit += $debit;
                    } 
                    elseif ($type == 'Payment' || strpos($type, 'Customer Payment') === 0) {
                        $credit = $paid;
                        $runningBalance -= $credit;
                        $totalCredit += $credit;
                    }
                    elseif ($type == 'Sales Return') {
                        $credit = abs($invoiceTotal);
                        $runningBalance -= $credit;
                        $totalCredit += $credit;
                    }
                    elseif ($type == 'Payment Return') {
                        $debit = abs($paid);
                        $runningBalance += $debit;
                        $totalDebit += $debit;
                    }
                    
                    $balanceClass = $runningBalance < 0 ? 'negative-balance' : 'positive-balance';
                    
                    echo "<tr>
                        <td>$date</td>
                        <td>" . htmlspecialchars($row['invoice_no']) . "</td>
                        <td>" . htmlspecialchars($type) . "</td>
                        <td class='text-right'>" . ($debit != 0 ? number_format($debit, 2) : '') . "</td>
                        <td class='text-right'>" . ($credit != 0 ? number_format($credit, 2) : '') . "</td>
                        <td class='text-right $balanceClass'>" . number_format($runningBalance, 2) . "</td>
                    </tr>";
                }
                
                $balanceClass = $runningBalance < 0 ? 'negative-balance' : 'positive-balance';
                echo "</tbody>
                <tfoot>
                    <tr class='totals-row'>
                        <td colspan='3'>Closing Balance</td>
                        <td class='text-right'>" . number_format($totalDebit, 2) . "</td>
                        <td class='text-right'>" . number_format($totalCredit, 2) . "</td>
                        <td class='text-right $balanceClass'>" . number_format($runningBalance, 2) . "</td>
                    </tr>
                </tfoot>
                </table>";
                echo "</div>
                <div class='action-buttons no-print'>
                    <button onclick='window.print()' class='btn btn-print'><i class='fas fa-print'></i> Print Report</button>
                    <button onclick='downloadPDF()' class='btn btn-download'><i class='fas fa-file-pdf'></i> Download PDF</button>
                </div>";
            } else {
                echo "<div class='no-data'>
                    <i class='fas fa-receipt'></i>
                    <h3>No Transactions Found</h3>
                    <p>There are no transactions for this customer within the selected date range.</p>
                </div>";
            }
        } else {
            echo "<div class='centered' style='color:red;'>
                <i class='fas fa-exclamation-triangle' style='font-size: 48px; margin-bottom: 15px;'></i>
                <h3>Customer Not Found or Inactive</h3>
                <p>The selected customer could not be found or is inactive in the database.</p>
            </div>";
        }
        
        $customerQuery->close();
    } catch (Exception $e) {
        echo "<div class='error-message'>
            <h3><i class='fas fa-exclamation-circle'></i> Database Error</h3>
            <p>" . htmlspecialchars($e->getMessage()) . "</p>
            <p>Please contact your system administrator.</p>
        </div>";
    }
}
 $mysqli->close();
?>
<script>
// Customer searchable dropdown functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-customer');
    const dropdownList = document.getElementById('customer-dropdown-list');
    const customerSelect = document.getElementById('customer-select');
    const options = customerSelect.options;
    
    // Initialize the dropdown with all options
    function populateDropdown(filterText = '') {
        dropdownList.innerHTML = '';
        let hasResults = false;
        
        // If there's a selected customer, show it first
        const selectedOption = customerSelect.options[customerSelect.selectedIndex];
        if (selectedOption && selectedOption.value && filterText === '') {
            const item = createDropdownItem(selectedOption);
            item.classList.add('selected');
            dropdownList.appendChild(item);
            hasResults = true;
        }
        
        // Add filtered options
        for (let i = 0; i < options.length; i++) {
            const option = options[i];
            if (!option.value || option.disabled) continue;
            
            const text = option.text.toLowerCase();
            const name = option.getAttribute('data-name').toLowerCase();
            const mobile = option.getAttribute('data-mobile').toLowerCase();
            
            if (name.includes(filterText) || mobile.includes(filterText)) {
                // Skip if it's the selected option and we already added it
                if (filterText === '' && option === selectedOption) continue;
                
                const item = createDropdownItem(option);
                dropdownList.appendChild(item);
                hasResults = true;
            }
        }
        
        if (!hasResults) {
            const noResults = document.createElement('div');
            noResults.className = 'no-results';
            noResults.textContent = 'No active customers found';
            dropdownList.appendChild(noResults);
        }
    }
    
    // Create a dropdown item element
    function createDropdownItem(option) {
        const item = document.createElement('div');
        item.className = 'dropdown-item';
        item.dataset.value = option.value;
        
        const name = document.createElement('div');
        name.className = 'customer-name';
        name.textContent = option.getAttribute('data-name');
        
        const mobile = document.createElement('div');
        mobile.className = 'customer-mobile';
        mobile.textContent = option.getAttribute('data-mobile');
        
        item.appendChild(name);
        item.appendChild(mobile);
        
        item.addEventListener('click', function() {
            // Update the hidden select
            customerSelect.value = this.dataset.value;
            
            // Update the search input
            searchInput.value = option.getAttribute('data-name') + ' (' + option.getAttribute('data-mobile') + ')';
            
            // Close the dropdown
            dropdownList.classList.remove('active');
            
            // Trigger form submission if needed
            // You can uncomment the next line if you want to auto-submit on selection
            // document.querySelector('form').submit();
        });
        
        return item;
    }
    
    // Show dropdown when input is focused
    searchInput.addEventListener('focus', function() {
        populateDropdown(this.value.toLowerCase());
        dropdownList.classList.add('active');
    });
    
    // Filter dropdown as user types
    searchInput.addEventListener('input', function() {
        populateDropdown(this.value.toLowerCase());
        dropdownList.classList.add('active');
    });
    
    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !dropdownList.contains(e.target)) {
            dropdownList.classList.remove('active');
        }
    });
    
    // Handle keyboard navigation
    searchInput.addEventListener('keydown', function(e) {
        const items = dropdownList.querySelectorAll('.dropdown-item');
        const activeItem = dropdownList.querySelector('.dropdown-item.selected');
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (items.length === 0) return;
            
            let nextItem;
            if (!activeItem) {
                nextItem = items[0];
            } else {
                const currentIndex = Array.from(items).indexOf(activeItem);
                nextItem = items[currentIndex + 1] || items[0];
            }
            
            if (activeItem) activeItem.classList.remove('selected');
            nextItem.classList.add('selected');
            nextItem.scrollIntoView({ block: 'nearest' });
        } 
        else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (items.length === 0) return;
            
            let prevItem;
            if (!activeItem) {
                prevItem = items[items.length - 1];
            } else {
                const currentIndex = Array.from(items).indexOf(activeItem);
                prevItem = items[currentIndex - 1] || items[items.length - 1];
            }
            
            if (activeItem) activeItem.classList.remove('selected');
            prevItem.classList.add('selected');
            prevItem.scrollIntoView({ block: 'nearest' });
        } 
        else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeItem) {
                activeItem.click();
            }
        } 
        else if (e.key === 'Escape') {
            dropdownList.classList.remove('active');
        }
    });
    
    // Initialize with the selected customer if any
    const selectedOption = customerSelect.options[customerSelect.selectedIndex];
    if (selectedOption && selectedOption.value) {
        searchInput.value = selectedOption.getAttribute('data-name') + ' (' + selectedOption.getAttribute('data-mobile') + ')';
    }
});

// PDF download function
function downloadPDF() {
    const element = document.getElementById('ledger-report');
    if (!element) {
        alert('No report data to download');
        return;
    }
    
    const opt = {
        margin: 10,
        filename: 'customer-ledger-report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    
    html2pdf().set(opt).from(element).save();
}
</script>
</body>
</html>