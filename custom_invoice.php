<?php require_once __DIR__ . "/auth_guard.php"; $__pos_sess = require_pos_permission("sales_view"); $__pos_store = pos_get_store_info(isset($__pos_sess["store_id"]) ? (int)$__pos_sess["store_id"] : null); ?>
<?php
// Database configuration
 $host = APP_DB_HOST;
 $user = APP_DB_USER;
 $password = APP_DB_PASS;
 $database = APP_DB_NAME;
// Create connection
 $mysqli = new mysqli($host, $user, $password, $database);
// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
// Get sales_id from URL or form submission
 $sales_id_input = isset($_GET['id']) ? $_GET['id'] : '';
// Extract numeric part from sales_id (e.g., "SL2645" -> 2645)
if (preg_match('/(\d+)/', $sales_id_input, $matches)) {
    $sales_id = (int)$matches[1];
} else {
    $sales_id = 0;
}
if ($sales_id <= 0) {
    // Display form to input sales ID
?>
<!DOCTYPE html>
<html>
<head>
    <title>Invoice Calculator</title>
    <link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
        input[type="text"] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; }
        button { width: 100%; padding: 12px; background-color: #4CAF50; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background-color: #45a049; }
        .help-text { font-size: 14px; color: #666; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Invoice Calculator</h1>
        <form method="get">
            <div class="form-group">
                <label for="id">Enter Sales ID:</label>
                <input type="text" id="id" name="id" required placeholder="e.g., SL2645">
                <div class="help-text">You can enter the full sales code (e.g., SL2645) or just the number (2645)</div>
            </div>
            <button type="submit">Generate Invoice</button>
        </form>
    </div>
</body>
</html>
<?php
    exit;
}
// Get sales data with customer information
 $query = "SELECT b.*, a.customer_name, a.mobile, a.phone, a.email, a.opening_balance, a.address, a.gstin, a.tax_number, COALESCE(a.delete_bit,0) AS cust_delete_bit FROM db_sales b JOIN db_customers a ON b.customer_id = a.id WHERE b.id = $sales_id";
 $result = $mysqli->query($query);
if (!$result || $result->num_rows == 0) {
    die("Sales record not found for ID: $sales_id");
}
 $sale = $result->fetch_assoc();
 $customer_id = $sale['customer_id'];
 $sales_date = $sale['sales_date'];
// Get store information
 $store_query = "SELECT * FROM db_store WHERE id = " . $sale['store_id'];
 $store_result = $mysqli->query($store_query);
 $store = $store_result->fetch_assoc();
// Get coupon information if exists
 $coupon_code = '';
 $coupon_type = '';
 $coupon_value = 0;
if (!empty($sale['coupon_id'])) {
    $coupon_query = "SELECT * FROM db_coupons WHERE id = " . $sale['coupon_id'];
    $coupon_result = $mysqli->query($coupon_query);
    if ($coupon_result && $coupon = $coupon_result->fetch_assoc()) {
        $coupon_code = $coupon['code'];
        $coupon_value = $coupon['value'];
        $coupon_type = $coupon['type'];
    }
}
// ===== LEDGER CALCULATION (Consistent Date + ID Snapshot) =====
 $current_sale_date = date('Y-m-d', strtotime($sale['sales_date']));
 $opening_balance = (float)$sale['opening_balance'];

 $ob_paid_q = $mysqli->query("SELECT COALESCE(SUM(payment),0) AS amt FROM db_salespayments WHERE customer_id = $customer_id AND short_code = 'OPENING BALANCE PAID' AND payment_date <= '$current_sale_date' AND COALESCE(collected_with_sales_id, 0) <> $sales_id AND (collected_with_sales_id IS NULL OR collected_with_sales_id < $sales_id)");
 $ob_paid_before = ($ob_paid_q && $r = $ob_paid_q->fetch_assoc()) ? (float)$r['amt'] : 0.0;
 $ob_due_before = max(0.0, $opening_balance - $ob_paid_before);

 $earlier_q = $mysqli->query("
    SELECT COALESCE(SUM(GREATEST(
      (COALESCE(s2.grand_total,0) - COALESCE(p2.paid_before,0))
      - COALESCE((SELECT SUM(sr2.grand_total - sr2.paid_amount) FROM db_salesreturn sr2 WHERE sr2.sales_id = s2.id), 0),
    0)), 0) AS due_sum
    FROM db_sales s2
    LEFT JOIN (
      SELECT sales_id, SUM(payment) AS paid_before
      FROM db_salespayments
      WHERE customer_id = $customer_id
        AND payment_date <= '$current_sale_date'
        AND COALESCE(collected_with_sales_id, 0) <> $sales_id
        AND (collected_with_sales_id IS NULL OR collected_with_sales_id < $sales_id)
      GROUP BY sales_id
    ) p2 ON p2.sales_id = s2.id
    WHERE s2.customer_id = $customer_id
      AND s2.sales_status = 'Final'
      AND s2.id <> $sales_id
      AND (s2.sales_date < '$current_sale_date' OR (s2.sales_date = '$current_sale_date' AND s2.id < $sales_id))
 ");
 $earlier_sales_due = ($earlier_q && $r = $earlier_q->fetch_assoc()) ? (float)$r['due_sum'] : 0.0;

 // Sales Return breakdown for this invoice
 $returns_list = [];
 $total_returned_value = 0.0;
 $total_refund_paid = 0.0;
 $last_return_date = null;
 $ret_q = $mysqli->query("SELECT id, return_code, return_date, grand_total, paid_amount, payment_status FROM db_salesreturn WHERE sales_id = $sales_id ORDER BY return_date ASC, id ASC");
 if ($ret_q) {
     while ($rr = $ret_q->fetch_assoc()) {
         $returns_list[] = $rr;
         $total_returned_value += (float)$rr['grand_total'];
         $total_refund_paid += (float)$rr['paid_amount'];
         if (!empty($rr['return_date'])) { $last_return_date = $rr['return_date']; }
     }
 }
 $has_returns = !empty($returns_list);

 $item_ret_qty = [];
 $item_ret_dates = [];
 $item_ret_q = $mysqli->query("SELECT sri.item_id, COALESCE(SUM(sri.return_qty),0) AS q, GROUP_CONCAT(DISTINCT DATE_FORMAT(sr.return_date, '%d %b %Y') ORDER BY sr.return_date ASC SEPARATOR ', ') AS rdates FROM db_salesitemsreturn sri LEFT JOIN db_salesreturn sr ON sr.id = sri.return_id WHERE sri.sales_id = $sales_id GROUP BY sri.item_id");
 if ($item_ret_q) {
     while ($ir = $item_ret_q->fetch_assoc()) {
         $item_ret_qty[(int)$ir['item_id']] = (float)$ir['q'];
         $item_ret_dates[(int)$ir['item_id']] = (string)$ir['rdates'];
     }
 }

 $refund_payments_list = [];
 $rp_q = $mysqli->query("SELECT sp.payment_date, sp.payment_type, sp.payment, sp.payment_note, a.account_name, sr.return_code FROM db_salespaymentsreturn sp LEFT JOIN ac_accounts a ON sp.account_id = a.id LEFT JOIN db_salesreturn sr ON sr.id = sp.return_id WHERE sp.sales_id = $sales_id AND sp.payment > 0 ORDER BY sp.payment_date ASC, sp.id ASC");
 if ($rp_q) {
     while ($rpr = $rp_q->fetch_assoc()) {
         $refund_payments_list[] = $rpr;
     }
 }

 $is_walkin = ((int)$sale['cust_delete_bit'] === 1 || stripos($sale['customer_name'], 'walk-in') !== false);
 $previous_due = $is_walkin ? 0.0 : round($ob_due_before + $earlier_sales_due, 2);
 $prev_due_collected = isset($sale['prev_due_collected']) ? round((float)$sale['prev_due_collected'], 2) : 0.0;
 $prev_due_note = isset($sale['prev_due_note']) ? (string)$sale['prev_due_note'] : '';
 $prev_due_remaining = max(0.0, round($previous_due - $prev_due_collected, 2));

 $cur_paid_q = $mysqli->query("SELECT COALESCE(SUM(payment),0) AS total FROM db_salespayments WHERE sales_id = $sales_id");
 $cur_paid = ($cur_paid_q && $r = $cur_paid_q->fetch_assoc()) ? (float)$r['total'] : 0.0;
 $net_grand_total = max(0.0, round((float)$sale['grand_total'] - $total_returned_value, 2));
 $net_paid_held = round($cur_paid - $total_refund_paid, 2);
 $current_due = max(0.0, round($net_grand_total - $net_paid_held, 2));
 $refund_due_to_cust = max(0.0, round($net_paid_held - $net_grand_total, 2));
 $total_due = round($prev_due_remaining + $current_due, 2);

 // Track last activity date (return / edit / payment / refund)
 $cand_dates = [$current_sale_date];
 if (!empty($sale['updated_date'])) { $cand_dates[] = $sale['updated_date']; }
 if (!empty($last_return_date)) { $cand_dates[] = $last_return_date; }
 foreach ($refund_payments_list as $rpr) { if (!empty($rpr['payment_date'])) { $cand_dates[] = $rpr['payment_date']; } }
 $last_activity_date = max($cand_dates);
// Get sales items
 $items_query = "SELECT si.*, i.item_name, i.item_code FROM db_salesitems si JOIN db_items i ON si.item_id = i.id WHERE si.sales_id = $sales_id ORDER BY si.id ASC";
 $items_result = $mysqli->query($items_query);
// Get payments for this sale with account information
 $payments_query = "SELECT sp.*, a.account_name FROM db_salespayments sp LEFT JOIN ac_accounts a ON sp.account_id = a.id WHERE sp.sales_id = $sales_id";
 $payments_result = $mysqli->query($payments_query);
// Calculate total payments
 $total_payments_made = 0;
if ($payments_result) {
    while ($payment = $payments_result->fetch_assoc()) {
        $total_payments_made += $payment['payment'];
    }
    $payments_result->data_seek(0); // Reset pointer for later use
}
// Format date
 $invoice_date = date('d M Y', strtotime($sale['sales_date']));

// Handle due date - if blank, use sales date
if (empty($sale['due_date']) || $sale['due_date'] == '0000-00-00') {
    $due_date = $invoice_date; // Use formatted sales date
} else {
    $due_date = date('d M Y', strtotime($sale['due_date']));
}
// Format discount type
 $discount_type = ($sale['discount_to_all_type'] == 'in_percentage') ? '%' : 'Fixed';
 $paper_param = strtolower(trim((string)($_GET['paper'] ?? 'a4')));
 $paper_size = ($paper_param === 'half_a4' || $paper_param === 'half' || $paper_param === 'a5') ? 'half_a4' : 'a4';
// ===== DISPLAY INVOICE =====
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= $sale['sales_code'] ?></title>
    <link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <?php include __DIR__ . '/application/views/comman/preloader.php'; ?>
    <style id="dynamic-page-size">
        @page { size: A4 portrait; margin: <?= ($paper_size === 'half_a4') ? '5mm 8mm' : '0.2in'; ?>; }
    </style>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', 'Helvetica', Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: .9; }
        .invoice-container { max-width: 210mm; margin: 12px auto; background: white; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); padding: 6mm 8mm; }
        
        /* Business Information Section */
        .business-info { display: flex; align-items: center; margin-bottom: 8px; }
        .business-logo { width: 84px; height: 84px; object-fit: contain; border-radius: 50%; margin-right: 12px; }
        .business-details h1 { font-size: 16px; font-weight: bold; margin-bottom: 3px; color: #333; }
        .business-details p { font-size: 10px; margin-bottom: 1px; color: #555; }
        
        /* Invoice and Bill To Section */
        .invoice-billto-section { display: flex; justify-content: space-between; margin-bottom: 8px; }
        
        /* Bill To Section - Left */
        .bill-to { width: 48%; padding: 10px; border: 0px solid #ddd; border-radius: 5px; }
        .bill-to h3 { font-size: 12px; font-weight: bold; margin-bottom: 5px; color: #333; border-bottom: 1px solid #eee; padding-bottom: 3px; }
        .bill-to p { font-size: 11px; margin-bottom: 2px; color: #555; }
        
        /* Invoice Section - Right */
        .invoice-section { width: 48%; text-align: right; }
        .invoice-title { font-size: 16px; font-weight: bold; color: #333; margin-bottom: 5px; }
        .invoice-details { font-size: 11px; color: #555; }
        .invoice-details div { margin-bottom: 2px; }
        .invoice-number { font-size: 14px; font-weight: bold; color: #333; }
        
        /* Items Table (compact so 20+ items fit easily on 1 Portrait A4 page) */
        .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .invoice-table th { background-color: #f8f9fa; font-weight: bold; text-align: left; padding: 3px 5px; border: 1px solid #ddd; font-size: 9.5px; line-height: 1.2; }
        .invoice-table td { padding: 2.5px 5px; border: 1px solid #ddd; font-size: 9.5px; line-height: 1.2; }
        .invoice-table .text-right { text-align: right; }
        
        /* Discount Section */
        .discount-section { background-color: #f9f9f9; padding: 5px; border-radius: 5px; margin-bottom: 5px; }
        .discount-section h3 { font-size: 12px; font-weight: bold; margin-bottom: 5px; color: #333; }
        .discount-row { display: flex; margin-bottom: 5px; }
        .discount-row .label { width: 180px; font-weight: bold; font-size: 11px; }
        .discount-row .value { flex: 1; font-size: 11px; }
        
        /* Payments Section */
        .payments-section { margin-bottom: 15px; }
        .payments-section h3 { font-size: 12px; font-weight: bold; margin-bottom: 5px; color: #333; border-bottom: 1px solid #eee; padding-bottom: 3px; }
        
        /* Two Column Layout for Sales Note and Totals */
        .note-totals-container { display: flex; justify-content: space-between; margin-bottom: 15px; gap: 20px; }
        .note-totals-left { width: 48%; }
        .note-totals-right { width: 48%; }
        
        /* Sales Note Section */
        .sales-note-section { padding: 10px; background-color: #f9f9f9; border-radius: 5px; height: 100%; }
        .sales-note-section h3 { font-size: 12px; font-weight: bold; margin-bottom: 5px; color: #333; }
        .sales-note-content { font-size: 11px; color: #555; }
        
        /* Totals Section */
        .totals-section { line-height: 0.8; }
        .totals-section h3 { font-size: 12px; font-weight: bold; margin-bottom: 5px; color: #333; border-bottom: 1px solid #eee; padding-bottom: 3px; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 3px 8px; font-size: 11px; border: none; }
        .totals-table .label { text-align: left; }
        .totals-table .value { text-align: right; font-weight: bold; }
        .totals-table .total-row td { border-top: 1px solid #eee; padding-top: 5px; }
        .totals-table .balance-row td { border-top: 2px solid #333; padding-top: 5px; font-weight: bold; }
        .positive { color: #27ae60; }
        .negative { color: #e74c3c; }
        
        /* Action Buttons */
        .action-buttons { text-align: center; margin-top: 20px; padding-top: 15px; border-top: 1px solid #eee; }
        .btn { display: inline-block; padding: 10px 20px; margin: 0 5px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; cursor: pointer; border: none; }
        .btn:hover { background-color: #45a049; }
        .btn-secondary { background-color: #2196F3; }
        .btn-secondary:hover { background-color: #0b7dda; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #2196F3; text-decoration: none; font-size: 12px; }
        .back-link:hover { text-decoration: underline; }
        
        /* Print Styles */
        @media print {
            body { background-color: white; margin: 0 !important; }
            body.paper-full-a4 { margin: 0.2in !important; }
            .invoice-container { box-shadow: none; margin: 0; padding: 0; width: 100%; border-bottom: none !important; }
            .back-link, .action-buttons, .no-print { display: none !important; }
            .note-totals-container { flex-direction: row; gap: 12px; }
            .note-totals-left, .note-totals-right { width: 48%; }
        }

        /* Half A4 (210mm x 148.5mm) Compact Layout */
        .paper-switcher-bar {
            max-width: 210mm;
            margin: 12px auto 0 auto;
            padding: 8px 14px;
            background: #1e293b;
            color: #f8fafc;
            border-radius: 6px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        .paper-switcher-bar .ps-btn {
            border: 1px solid #475569;
            background: #334155;
            color: #e2e8f0;
            padding: 5px 11px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        .paper-switcher-bar .ps-btn.active { background: #16a34a; border-color: #22c55e; color: #fff; }
        .paper-switcher-bar .ps-btn.ps-print { background: #0284c7; border-color: #38bdf8; color: #fff; }

        body.paper-half-a4 .invoice-container {
            padding: 4mm 6mm;
            margin: 8px auto;
            border-bottom: 1.5px dashed #94a3b8;
        }
        body.paper-half-a4 .business-info { margin-bottom: 6px; }
        body.paper-half-a4 .business-logo { width: 82px; height: 82px; margin-right: 10px; }
        body.paper-half-a4 .business-details h1 { font-size: 14px; margin-bottom: 2px; }
        body.paper-half-a4 .business-details p { font-size: 9.5px; margin-bottom: 1px; }
        body.paper-half-a4 .invoice-billto-section { margin-bottom: 6px; }
        body.paper-half-a4 .bill-to { padding: 4px 6px; }
        body.paper-half-a4 .bill-to h3 { font-size: 10.5px; margin-bottom: 2px; }
        body.paper-half-a4 .bill-to p,
        body.paper-half-a4 .invoice-details div { font-size: 9.5px; margin-bottom: 1px; }
        body.paper-half-a4 .invoice-title { font-size: 13px; margin-bottom: 2px; }
        body.paper-half-a4 .invoice-number { font-size: 12px; }
        body.paper-half-a4 .invoice-table { margin-bottom: 6px; }
        body.paper-half-a4 .invoice-table th,
        body.paper-half-a4 .invoice-table td { padding: 2.5px 4px; font-size: 9px; }
        body.paper-half-a4 .payments-section,
        body.paper-half-a4 .note-totals-container { margin-bottom: 6px; }
        body.paper-half-a4 .sales-note-section { padding: 5px; }
        body.paper-half-a4 .sales-note-content,
        body.paper-half-a4 .totals-table td { font-size: 9.5px; padding: 1.5px 4px; }
        body.paper-half-a4 .terms-section { margin-top: 6px; padding-top: 4px; font-size: 8.5px; line-height: 1.15; }
        body.paper-half-a4 .signature-section { margin-top: 14px; }
        body.paper-half-a4 .signature-line { padding-top: 4px; font-size: 9.5px; }
        
        /* Item Code Styling */
        .item-code { font-weight: bold; color: #555; margin-right: 5px; background: #f0f0f0; padding: 1px 4px; border-radius: 3px; font-size: 9px; }
        
        /* Terms and Conditions */
        .terms-section { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #eee; padding-top: 10px; }
        
        /* Signature Section */
        .signature-section { margin-top: 20px; display: flex; justify-content: space-between; }
        .signature-box { width: 45%; }
        .signature-line { border-top: 1px solid #333; padding-top: 8px; text-align: center; font-size: 11px; }
        
        /* Navigation Buttons */
        .nav-buttons { margin-bottom: 20px; display: flex; justify-content: space-between; }
        .nav-buttons .btn { padding: 8px 15px; font-size: 12px; }
        
        /* Debug Info (hidden by default) */
        .debug-info { display: none; margin: 20px 0; padding: 15px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 5px; font-size: 12px; }
        .debug-info.show { display: block; }
        .debug-toggle { cursor: pointer; color: #2196F3; text-decoration: underline; font-size: 12px; margin-bottom: 10px; }
    </style>
</head>
<body class="<?= ($paper_size === 'half_a4') ? 'paper-half-a4' : 'paper-full-a4'; ?>">
    <div class="paper-switcher-bar no-print">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <span style="font-weight:700;color:#cbd5e1;">Paper Size:</span>
            <button type="button" id="ci_btn_a4" class="ps-btn <?= ($paper_size === 'a4') ? 'active' : ''; ?>" onclick="setCustomInvoicePaper('a4')">Full A4 (210&times;297mm)</button>
            <button type="button" id="ci_btn_half" class="ps-btn <?= ($paper_size === 'half_a4') ? 'active' : ''; ?>" onclick="setCustomInvoicePaper('half_a4')">Half A4 (অর্ধেক A4)</button>
        </div>
        <button type="button" class="ps-btn ps-print" onclick="window.print()">Print Invoice</button>
    </div>
    <div class="invoice-container">
        <!-- Debug Toggle (hidden when printing) -->
        <div class="debug-toggle no-print" onclick="document.querySelector('.debug-info').classList.toggle('show')">Show Debug Info</div>
        
        <!-- Debug Information (hidden by default) -->
        <div class="debug-info">
            <h3>Debug Information</h3>
            <p><strong>Opening Balance:</strong> <?= number_format($opening_balance, 2) ?></p>
            <p><strong>Datewise Sales:</strong> <?= number_format($datewise_sales, 2) ?></p>
            <p><strong>Datewise Sales Returns:</strong> <?= number_format($datewise_sales_returns, 2) ?></p>
            <p><strong>Datewise Sales Payments:</strong> <?= number_format($datewise_sales_payments, 2) ?></p>
            <p><strong>Datewise Payment Returns:</strong> <?= number_format($datewise_payment_returns, 2) ?></p>
            <p><strong>Previous Due Calculation:</strong> <?= number_format($opening_balance, 2) ?> + <?= number_format($datewise_sales, 2) ?> - <?= number_format($datewise_sales_returns, 2) ?> - <?= number_format($datewise_sales_payments, 2) ?> + <?= number_format($datewise_payment_returns, 2) ?> = <strong><?= number_format($previous_due, 2) ?></strong></p>
            <p><strong>Current Sale Grand Total:</strong> <?= number_format($sale['grand_total'], 2) ?></p>
            <p><strong>Total Payments Made:</strong> <?= number_format($total_payments_made, 2) ?></p>
            <p><strong>Total Due Calculation:</strong> <?= number_format($previous_due, 2) ?> + <?= number_format($sale['grand_total'], 2) ?> - <?= number_format($total_payments_made, 2) ?> = <strong><?= number_format($total_due, 2) ?></strong></p>
        </div>
        
        <!-- Navigation Buttons (hidden when printing) -->
        <div class="nav-buttons no-print">
            <?php 
            // Get current URL
            $current_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
            
            // Extract current ID
            $current_id = 0;
            if (preg_match('/id=(\d+)/', $current_url, $matches)) {
                $current_id = (int)$matches[1];
            }
            
            // Generate previous and next IDs
            $prev_id = $current_id - 2;
            $next_id = $current_id + 2;
            ?>
            
            <?php if ($prev_id > 0): ?>
            <a href="custom_invoice.php?id=<?= $prev_id ?>" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Previous (<?= $prev_id ?>)
            </a>
            <?php else: ?>
            <div></div>
            <?php endif; ?>
            
            <a href="custom_invoice.php?id=<?= $next_id ?>" class="btn btn-default">
                <i class="fa fa-arrow-right"></i> Next (<?= $next_id ?>)
            </a>
        </div>
        
        <!-- Back Link (hidden when printing) -->
        <a href="sales" class="back-link no-print">&larr; Back to Sales List</a>
        
        <!-- Business Information Section -->
        <div class="business-info">
            <img src="./uploads/store/bsh-invoice-logo.png" alt="Logo" class="business-logo">
            <div class="business-details">
                <h1><?= $store['store_name'] ?></h1>
                <p><?= $store['address'] ?></p>
                <p><?= $store['city'] ?></p>
                <p>Phone: <?= $store['phone'] ?></p>
                <p>Email: <?= $store['email'] ?></p>
                <?php if (!empty($store['gst_no'])): ?>
                    <p>TAX: <?= $store['gst_no'] ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Invoice and Bill To Section -->
        <div class="invoice-billto-section">
            <!-- Bill To Section - Left -->
            <div class="bill-to">
                <h3>BILL TO</h3>
                <p><strong><?= $sale['customer_name'] ?></strong></p>
                <p><?= $sale['address'] ?></p>
                <p><?= $sale['mobile'] ?></p>
                <?php if (!empty($sale['email'])): ?>
                    <p><?= $sale['email'] ?></p>
                <?php endif; ?>
                <?php if (!empty($sale['gstin'])): ?>
                    <p>GST: <?= $sale['gstin'] ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Invoice Section - Right -->
            <div class="invoice-section">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-details">
                    <div class="invoice-number">Invoice #<?= $sale['sales_code'] ?></div>
                    <?php if (!empty($sale['count_id'])): ?>
                        <div>Count ID: <?= $sale['count_id'] ?></div>
                    <?php endif; ?>
                    <div>Date: <?= $invoice_date ?></div>
                    <?php if (!empty($last_activity_date) && $last_activity_date != $current_sale_date): ?>
                        <div style="color:#0369a1;font-weight:bold;">Updated: <?= date('d M Y', strtotime($last_activity_date)) ?></div>
                    <?php endif; ?>
                    <div>Due Date: <?= $due_date ?></div>
                    <div style="font-size:10px;color:#777;">Printed: <?= date('d M Y') ?></div>
                </div>
            </div>
        </div>
        
        <!-- Items Table -->
        <table class="invoice-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="50%">Item</th>
                    <th width="15%" class="text-right">Price</th>
                    <th width="10%" class="text-right">Qty</th>
                    <th width="15%" class="text-right">Total</th>
                    <th width="15%" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; $total_amount = 0; if ($items_result && $items_result->num_rows > 0): while ($item = $items_result->fetch_assoc()): $item_total = $item['price_per_unit'] * $item['sales_qty']; $total_amount += $item['total_cost']; ?>
                <tr>
                    <td><?= ++$i ?></td>
                    <td>
                        <span class="item-code"><?= $item['item_code'] ?></span>
                        <?= $item['item_name'] ?>
                        <?php if (!empty($item['description'])): ?>
                            <br><small><?= $item['description'] ?></small>
                        <?php endif; ?>
                        <?php
                          $eff_id = !empty($item['item_date']) ? $item['item_date'] : $current_sale_date;
                          if ($eff_id != $current_sale_date) {
                              echo '<br><small style="color:#0369a1;font-weight:bold;">[Added: ' . date('d M Y', strtotime($eff_id)) . ']</small>';
                          } elseif ($has_returns) {
                              echo '<br><small style="color:#64748b;">[Sale Date: ' . date('d M Y', strtotime($eff_id)) . ']</small>';
                          }
                          $iid = (int)$item['item_id'];
                          if ($has_returns && !empty($item_ret_qty[$iid]) && $item_ret_qty[$iid] > 0) {
                              $kept_q = max(0.0, (float)$item['sales_qty'] - $item_ret_qty[$iid]);
                              $rdate_s = !empty($item_ret_dates[$iid]) ? ' (' . $item_ret_dates[$iid] . ')' : '';
                              echo '<br><small style="color:#b91c1c;font-weight:bold;">Returned: -' . number_format($item_ret_qty[$iid], 2) . $rdate_s . ' | Net Kept: ' . number_format($kept_q, 2) . '</small>';
                          }
                        ?>
                    </td>
                    <td class="text-right"><?= number_format($item['price_per_unit'], 2) ?></td>
                    <td class="text-right"><?= $item['sales_qty'] ?></td>
                    <td class="text-right"><?= number_format($item_total, 2) ?></td>
                    <td class="text-right"><?= number_format($item['total_cost'], 2) ?></td>
                </tr>
                <?php endwhile; endif; ?>
                <tr>
                    <td colspan="5" class="text-right"><strong>Total</strong></td>
                    <td class="text-right"><strong><?= number_format($total_amount, 2) ?></strong></td>
                </tr>
            </tbody>
        </table>
        
        <!-- Payments Information -->
        <div class="payments-section">
            <h3>Payments Information</h3>
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="15%">Date</th>
                        <th width="20%">Payment Type</th>
                        <th width="20%">Account</th>
                        <th width="25%">Payment Note</th>
                        <th width="15%" class="text-right">Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $j = 1; if ($payments_result && $payments_result->num_rows > 0): while ($payment = $payments_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $j++ ?></td>
                        <td><?= date('d M Y', strtotime($payment['payment_date'])) ?></td>
                        <td><?= $payment['payment_type'] ?></td>
                        <td><?= $payment['account_name'] ?></td>
                        <td><?= $payment['payment_note'] ?></td>
                        <td class="text-right"><?= number_format($payment['payment'], 2) ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No payments found</td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td colspan="5" class="text-right"><strong>Total</strong></td>
                        <td class="text-right"><strong><?= number_format($total_payments_made, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <?php if ($has_returns): ?>
        <!-- Sales Return & Refund History -->
        <div class="payments-section">
            <h3 style="color:#b91c1c;">Sales Return &amp; Refund History</h3>
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="18%">Return Code</th>
                        <th width="17%">Return Date</th>
                        <th width="15%">Status</th>
                        <th width="15%" class="text-right">Returned Amt</th>
                        <th width="15%" class="text-right">Refund Paid</th>
                        <th width="15%" class="text-right">Refund Due</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rk = 1; foreach ($returns_list as $rr): $r_due = max(0.0, (float)$rr['grand_total'] - (float)$rr['paid_amount']); ?>
                    <tr>
                        <td><?= $rk++ ?></td>
                        <td><strong><?= htmlspecialchars($rr['return_code']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($rr['return_date'])) ?></td>
                        <td><?= htmlspecialchars($rr['payment_status']) ?></td>
                        <td class="text-right"><?= number_format($rr['grand_total'], 2) ?></td>
                        <td class="text-right"><?= number_format($rr['paid_amount'], 2) ?></td>
                        <td class="text-right" style="color:<?= $r_due > 0 ? '#b45309' : '#333' ?>;font-weight:bold;"><?= number_format($r_due, 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Two Column Layout: Sales Note (Left) and Invoice Totals (Right) -->
        <div class="note-totals-container">
            <!-- Sales Note Section - Left -->
            <div class="note-totals-left">
                <div class="sales-note-section">
                    <h3>Sales Note</h3>
                    <div class="sales-note-content">
                        <?php if (!empty($sale['sales_note'])): ?>
                            <?= nl2br(htmlspecialchars($sale['sales_note'])) ?>
                        <?php else: ?>
                            <em>No sales note available</em>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Invoice Totals Section - Right -->
            <div class="note-totals-right">
                <div class="totals-section">
                    <h3>Invoice Totals</h3>
                    <table class="totals-table">
                        <tr>
                            <td class="label">Subtotal</td>
                            <td class="value"><?= number_format($sale['subtotal'], 2) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td class="label">Other Charges</td>
                            <td class="value"><?= number_format($sale['other_charges_amt'], 2) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td class="label">Discount on All</td>
                            <td class="value"><?= number_format($sale['tot_discount_to_all_amt'], 2) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td class="label">Round Off</td>
                            <td class="value"><?= number_format($sale['round_off'], 2) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td class="label"><strong>Grand Total</strong></td>
                            <td class="value"><strong><?= number_format($sale['grand_total'], 2) ?></strong></td>
                        </tr>
                        <?php if ($has_returns): ?>
                        <tr class="total-row">
                            <td class="label" style="color:#b91c1c;"><strong>Less: Sales Return (-)</strong></td>
                            <td class="value" style="color:#b91c1c;"><strong>- <?= number_format($total_returned_value, 2) ?></strong></td>
                        </tr>
                        <tr class="total-row" style="background:#f0f7ff;">
                            <td class="label" style="color:#06296e;"><strong>Net Updated Total</strong></td>
                            <td class="value" style="color:#06296e;"><strong><?= number_format($net_grand_total, 2) ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td class="label"><?= $has_returns ? 'Original Paid' : 'Total Payments Made' ?></td>
                            <td class="value"><?= number_format($total_payments_made, 2) ?></td>
                        </tr>
                        <?php if ($has_returns && $total_refund_paid > 0): ?>
                        <tr class="total-row">
                            <td class="label">Refund Paid (-)</td>
                            <td class="value"><?= number_format($total_refund_paid, 2) ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($has_returns && $refund_due_to_cust > 0): ?>
                        <tr class="total-row" style="background:#fffbeb;">
                            <td class="label" style="color:#b45309;"><strong>Refund Due to Customer (Pay Later)</strong></td>
                            <td class="value" style="color:#b45309;"><strong><?= number_format($refund_due_to_cust, 2) ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="balance-row">
                            <td class="label">Previous Due Amount</td>
                            <td class="value"><?= number_format($previous_due, 2) ?></td>
                        </tr>
                        <?php if ($prev_due_collected > 0): ?>
                        <tr class="balance-row">
                            <td class="label" style="color:#1b6d3f;">Prev. Due Collected (-)<?= !empty($prev_due_note) ? ' <small>('.htmlspecialchars($prev_due_note).')</small>' : '' ?></td>
                            <td class="value" style="color:#1b6d3f;"><?= number_format($prev_due_collected, 2) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="balance-row">
                            <td class="label"><strong>Total Due Amount</strong></td>
                            <td class="value"><strong class="<?= ($total_due > 0) ? 'negative' : 'positive' ?>">
                                <?= number_format($total_due, 2) ?>
                            </strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Terms and Conditions -->
        <div class="terms-section">
            <p><strong>Terms &amp; Conditions:</strong></p>
            <p>&bull; Payment is due by <?= $due_date ?></p>
            <p>&bull; Late payments may be subject to interest charges</p>
            <p>&bull; Goods once sold will not be taken back</p>
            <p>&bull; Subject to <?= $store['city'] ?> jurisdiction</p>
        </div>
        
        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">
                    <strong>Customer Signature</strong>
                </div>
            </div>
            <div class="signature-box">
                <div class="signature-line">
                    <strong>Authorized Signature</strong><br>
                    <span><?= $store['store_name'] ?></span>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons (hidden when printing) -->
        <div class="action-buttons no-print">
            <button onclick="window.print()" class="btn">
                <i class="fa fa-print"></i> Print Invoice
            </button>
            <a href="sales" class="btn btn-secondary">
                <i class="fa fa-list"></i> Sales List
            </a>
        </div>
    </div>
    <script>
        function setCustomInvoicePaper(size) {
            var isHalf = (size === 'half_a4');
            document.body.classList.remove('paper-full-a4', 'paper-half-a4');
            document.body.classList.add(isHalf ? 'paper-half-a4' : 'paper-full-a4');
            var styleEl = document.getElementById('dynamic-page-size');
            if (styleEl) {
                styleEl.textContent = isHalf
                    ? '@page { size: A4 portrait; margin: 5mm 8mm; }'
                    : '@page { size: A4 portrait; margin: 0.2in; }';
            }
            var btnA4 = document.getElementById('ci_btn_a4');
            var btnHalf = document.getElementById('ci_btn_half');
            if (btnA4) btnA4.classList.toggle('active', !isHalf);
            if (btnHalf) btnHalf.classList.toggle('active', isHalf);
            try {
                if (window.history && window.history.replaceState) {
                    var u = new URL(window.location.href);
                    u.searchParams.set('paper', isHalf ? 'half_a4' : 'a4');
                    window.history.replaceState({}, '', u.toString());
                }
            } catch (e) {}
        }
    </script>
</body>
</html>
<?php
// Close database connection
 $mysqli->close();
?>