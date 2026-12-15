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

// Get sales_id from URL
 $sales_id_input = isset($_GET['id']) ? $_GET['id'] : '';

// Extract numeric part from sales_id
if (preg_match('/(\d+)/', $sales_id_input, $matches)) {
    $sales_id = (int)$matches[1];
} else {
    die("Invalid Sales ID");
}

 $query = "SELECT b.*, a.customer_name, a.mobile, a.address, a.opening_balance, COALESCE(a.delete_bit,0) AS cust_delete_bit FROM db_sales b JOIN db_customers a ON b.customer_id = a.id WHERE b.id = $sales_id";
 $result = $mysqli->query($query);

if (!$result || $result->num_rows == 0) {
    die("Sales record not found");
}

 $sale = $result->fetch_assoc();
 $customer_id = $sale['customer_id'];
 $sales_date = $sale['sales_date'];

// Format dates
 $invoice_date = date('d/m/y', strtotime($sale['sales_date']));
 $created_date = date('d/m/y', strtotime($sale['created_date']));
 $created_time = date('h:i A', strtotime($sale['created_time']));

// Get store information
 $store_query = "SELECT * FROM db_store WHERE id = " . $sale['store_id'];
 $store_result = $mysqli->query($store_query);
 $store = $store_result->fetch_assoc();

// Get sales items
 $items_query = "SELECT si.*, i.item_name, i.item_code FROM db_salesitems si JOIN db_items i ON si.item_id = i.id WHERE si.sales_id = $sales_id ORDER BY si.id ASC";
 $items_result = $mysqli->query($items_query);

// Get payments
 $payments_query = "SELECT SUM(payment) as total FROM db_salespayments WHERE sales_id = $sales_id";
 $payments_result = $mysqli->query($payments_query);
 $payment_row = $payments_result->fetch_assoc();
 $total_paid = $payment_row['total'] ?? 0;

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

 // Sales Return breakdown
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
 $item_ret_q = $mysqli->query("SELECT sri.item_id, COALESCE(SUM(sri.return_qty),0) AS q, GROUP_CONCAT(DISTINCT DATE_FORMAT(sr.return_date, '%d/%m/%y') ORDER BY sr.return_date ASC SEPARATOR ', ') AS rdates FROM db_salesitemsreturn sri LEFT JOIN db_salesreturn sr ON sr.id = sri.return_id WHERE sri.sales_id = $sales_id GROUP BY sri.item_id");
 if ($item_ret_q) {
     while ($ir = $item_ret_q->fetch_assoc()) {
         $item_ret_qty[(int)$ir['item_id']] = (float)$ir['q'];
         $item_ret_dates[(int)$ir['item_id']] = (string)$ir['rdates'];
     }
 }

 $is_walkin = ((int)$sale['cust_delete_bit'] === 1 || stripos($sale['customer_name'], 'walk-in') !== false);
 $previous_due = $is_walkin ? 0.0 : round($ob_due_before + $earlier_sales_due, 2);
 $prev_due_collected = isset($sale['prev_due_collected']) ? round((float)$sale['prev_due_collected'], 2) : 0.0;
 $prev_due_remaining = max(0.0, round($previous_due - $prev_due_collected, 2));
 $net_grand_total = max(0.0, round((float)$sale['grand_total'] - $total_returned_value, 2));
 $net_paid_held = round((float)$total_paid - $total_refund_paid, 2);
 $current_due = max(0.0, round($net_grand_total - $net_paid_held, 2));
 $refund_due_to_cust = max(0.0, round($net_paid_held - $net_grand_total, 2));
 $total_due = round($prev_due_remaining + $current_due, 2);
 $last_activity_date = max(array_filter([$current_sale_date, $sale['updated_date'] ?? null, $last_return_date]));

// Function to format numbers without .00 when not needed
function formatNumber($number) {
    $formatted = number_format($number, 2);
    if (substr($formatted, -3) === '.00') {
        return substr($formatted, 0, -3);
    }
    return $formatted;
}
?>

<!DOCTYPE html>
<html>
<head>
<link rel='shortcut icon' href='./theme/images/bsh-favicon.ico?v=3' />
    <meta charset="UTF-8">
    <title>Invoice #<?= $sale['sales_code'] ?></title>
    <style>
        @page { 
            size: 4.25in 5.75in; 
            margin-top: 0;
            margin-right: 0.3in;
            margin-bottom: 0.3in;
            margin-left: 0.3in;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10px; line-height: 1.2; }
        .invoice { width: 100%; padding: 1px; }
        .header { text-align: center; margin-bottom: .5px; }
        .header h1 { font-size: 14px; font-weight: bold; margin-bottom: .2px; }
        .header p { font-size: 9px; margin-bottom: 2px; }
        
        /* NEW: Main container for the Bill To section */
        .bill-to { margin-bottom: 5px; }
        .bill-to-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start; /* Aligns items to the top */
        }
        .bill-to-left-column {
            width: 55%; /* Adjust width as needed */
        }
        .bill-to-right-column {
            width: 40%; /* Adjust width as needed */
            text-align: right;
        }

        .bill-to h3 { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
        .bill-to div { font-size: 9px; margin-bottom: 2px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        th, td { border: .5px solid #000; padding: 1px; text-align: left; font-size: 9px; }
        th { font-weight: bold; background-color: #f0f0f0; }
        .text-right { text-align: right; }
        
        .note-totals-container { display: flex; justify-content: space-between; margin-top: 5px; }
        .sales-note { width: 48%; border: .5px solid #000; padding: 3px; }
        .sales-note h3 { font-size: 10px; font-weight: bold; margin-bottom: 3px; border-bottom: .5px solid #000; padding-bottom: 1px; }
        .sales-note p { font-size: 9px; margin-bottom: 2px; }
        .totals { width: 48%; font-weight: bold; }
        .totals div { font-size: 11px; display: flex; justify-content: space-between; margin-bottom: 2px; }
        
        .print-btn { 
            display: block; 
            width: 100%; 
            padding: 8px; 
            margin-top: 8px; 
            background-color: #4CAF50; 
            color: white; 
            border: none; 
            border-radius: 3px; 
            font-size: 11px; 
            cursor: pointer; 
            text-align: center;
        }
        @media print {
            .print-btn { display: none; }
            .note-totals-container { 
                display: flex; 
                justify-content: space-between; 
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <h1>Balarus Spares House</h1>
            <p>Chanchra Bazar, Benapole Road, Jashore</p>
            <p>Phone: 01729544553, 01711341623</p>
        </div>
        
        <!-- REVISED: Bill To Section with Left/Right Columns -->
        <div class="bill-to">
            <div class="bill-to-container">
                <!-- LEFT COLUMN -->
                <div class="bill-to-left-column">
                    <h3>BILL TO</h3>
                    <div>Inv: <?= $sale['sales_code'] ?></div>
                    <div><?= $sale['customer_name'] ?></div>
                    <div><?= $sale['mobile'] ?></div>
                </div>
                
                <!-- RIGHT COLUMN -->
                <div class="bill-to-right-column">
                    <div>Date: <?= $invoice_date ?></div>
                    <?php if (!empty($last_activity_date) && $last_activity_date != $current_sale_date): ?>
                    <div style="color:#0369a1;font-weight:bold;">Updated: <?= date('d/m/y', strtotime($last_activity_date)) ?></div>
                    <?php endif; ?>
                    <div>Created: <?= $created_date ?></div>
                    <div>Time: <?= $created_time ?></div>
                </div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="50%">Item</th>
                    <th width="15%" class="text-right">Price</th>
                    <th width="10%" class="text-right">Qty</th>
                    <th width="20%" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 0; while ($item = $items_result->fetch_assoc()): ?>
                <tr>
                    <td><?= ++$i ?></td>
                    <td>
                      <?= $item['item_name'] ?>
                      <?php
                        $eff_id = !empty($item['item_date']) ? $item['item_date'] : $current_sale_date;
                        if ($eff_id != $current_sale_date) {
                            echo "<br><small style='color:#0369a1;'>[Added: " . date('d/m/y', strtotime($eff_id)) . "]</small>";
                        }
                        $iid = (int)$item['item_id'];
                        if ($has_returns && !empty($item_ret_qty[$iid]) && $item_ret_qty[$iid] > 0) {
                            $kept_q = max(0.0, (float)$item['sales_qty'] - $item_ret_qty[$iid]);
                            $rdate_s = !empty($item_ret_dates[$iid]) ? ' (' . $item_ret_dates[$iid] . ')' : '';
                            echo "<br><small style='color:#b91c1c;'>[Ret: -" . formatNumber($item_ret_qty[$iid]) . $rdate_s . " | Kept: " . formatNumber($kept_q) . "]</small>";
                        }
                      ?>
                    </td>
                    <td class="text-right"><?= formatNumber($item['price_per_unit']) ?></td>
                    <td class="text-right"><?= formatNumber($item['sales_qty']) ?></td>
                    <td class="text-right"><?= formatNumber($item['price_per_unit'] * $item['sales_qty']) ?></td>
                </tr>
                <?php endwhile; ?>
                
                <tr>
                    <td colspan="4" class="text-right" style="font-weight: bold;">Grand Total:</td>
                    <td class="text-right" style="font-weight: bold;"><?= formatNumber($sale['grand_total']) ?></td>
                </tr>
            </tbody>
        </table>
        
        <div class="note-totals-container">
            <div class="sales-note">
                <h3>Sales Note</h3>
                <p><?= !empty($sale['sales_note']) ? nl2br(htmlspecialchars($sale['sales_note'])) : 'No sales note available' ?></p>
            </div>
            
            <div class="totals">
                <div>Grand Total: <span><?= formatNumber($sale['grand_total']) ?></span></div>
                <?php if ($has_returns): ?>
                <div style="color:#b91c1c;">Less Return (-): <span>- <?= formatNumber($total_returned_value) ?></span></div>
                <div>Net Updated: <span><?= formatNumber($net_grand_total) ?></span></div>
                <?php endif; ?>
                <div>Previous Due: <span><?= formatNumber($previous_due) ?></span></div>
                <?php if ($prev_due_collected > 0): ?>
                <div>Old Due Paid (-): <span><?= formatNumber($prev_due_collected) ?></span></div>
                <?php endif; ?>
                <div><?= $has_returns ? 'Orig. Paid' : 'Paid' ?>: <span><?= formatNumber($total_paid) ?></span></div>
                <?php if ($has_returns && $total_refund_paid > 0): ?>
                <div>Refund Paid (-): <span><?= formatNumber($total_refund_paid) ?></span></div>
                <?php endif; ?>
                <?php if ($has_returns && $refund_due_to_cust > 0): ?>
                <div style="color:#b45309;">Refund Due (Later): <span><?= formatNumber($refund_due_to_cust) ?></span></div>
                <?php endif; ?>
                <div>Total Due: <span><?= formatNumber($total_due) ?></span></div>
            </div>
        </div>
        
        <button class="print-btn" onclick="window.print()">Print Invoice</button>
    </div>
</body>
</html>

<?php
 $mysqli->close();
?>
