<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= !empty($customer) ? htmlspecialchars($customer->customer_name) . ' — All Invoices' : 'Customer Invoices'; ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel='shortcut icon' href='<?= $theme_link; ?>images/bsh-favicon.ico?v=3' />
  <?php include __DIR__ . '/comman/preloader.php'; ?>
  <link rel="stylesheet" href="<?= $theme_link; ?>bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      background: #e2e8f0;
      font-family: 'Segoe UI', Roboto, Arial, sans-serif;
      color: #0f172a;
      font-size: 13px;
    }
    .viewer-toolbar {
      position: sticky;
      top: 0;
      z-index: 100;
      background: #06296e;
      color: #fff;
      padding: 10px 18px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.25);
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }
    .viewer-toolbar .cust-summary {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .viewer-toolbar .cust-badge {
      background: rgba(255,255,255,0.14);
      padding: 4px 10px;
      border-radius: 4px;
      font-size: 12px;
    }
    .viewer-nav {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 6px;
    }
    .viewer-nav select {
      color: #0f172a;
      height: 30px;
      border-radius: 3px;
      border: none;
      padding: 2px 8px;
      font-size: 12px;
      font-weight: 600;
      min-width: 240px;
    }
    .viewer-layout {
      max-width: 1180px;
      margin: 16px auto;
      padding: 0 12px 30px 12px;
      display: flex;
      gap: 14px;
      align-items: flex-start;
    }
    .invoice-sidebar {
      width: 270px;
      flex-shrink: 0;
      background: #fff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      overflow: hidden;
    }
    .invoice-sidebar-hdr {
      background: #f1f5f9;
      padding: 9px 12px;
      font-weight: 700;
      font-size: 12px;
      color: #1e293b;
      border-bottom: 1px solid #cbd5e1;
      display: flex;
      justify-content: space-between;
    }
    .invoice-list-scroll {
      max-height: 75vh;
      overflow-y: auto;
    }
    .inv-list-item {
      display: block;
      padding: 8px 12px;
      border-bottom: 1px solid #f1f5f9;
      text-decoration: none;
      color: #1e293b;
      transition: background 0.12s;
    }
    .inv-list-item:hover {
      background: #eff6ff;
      text-decoration: none;
    }
    .inv-list-item.active {
      background: #dbeafe;
      border-left: 4px solid #06296e;
    }
    .invoice-paper {
      flex: 1;
      min-width: 0;
      background: #fff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      padding: 22px 26px;
      box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }
    .inv-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid #06296e;
      padding-bottom: 12px;
      margin-bottom: 14px;
    }
    .inv-logo-wrap {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .inv-logo-wrap img {
      width: 84px;
      height: 84px;
      max-height: 84px;
      max-width: 84px;
      border-radius: 50%;
      object-fit: contain;
    }
    .inv-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
      font-size: 12px;
    }
    .inv-table th {
      background: #f1f5f9;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      padding: 6px 8px;
      font-weight: 700;
    }
    .inv-table td {
      border: 1px solid #cbd5e1;
      padding: 6px 8px;
      vertical-align: top;
    }
    .section-title {
      font-size: 13px;
      font-weight: 700;
      color: #06296e;
      margin: 12px 0 6px 0;
      border-left: 3px solid #06296e;
      padding-left: 7px;
    }
    .inv-footer-grid {
      display: flex;
      gap: 18px;
      margin-top: 12px;
      align-items: flex-start;
    }
    .inv-note-box {
      flex: 1;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 3px;
      padding: 10px;
      min-height: 110px;
      font-size: 12px;
    }
    .inv-totals-box {
      width: 330px;
      flex-shrink: 0;
    }
    .badge-mini {
      display: inline-block;
      padding: 1px 5px;
      font-size: 10px;
      border-radius: 2px;
      font-weight: 600;
    }
    .badge-ret { background: #fee2e2; color: #991b1b; }
    .badge-add { background: #dcfce7; color: #166534; }
    .badge-date { background: #e2e8f0; color: #334155; }
    @media (max-width: 900px) {
      .viewer-layout { flex-direction: column; }
      .invoice-sidebar { width: 100%; }
      .inv-footer-grid { flex-direction: column; }
      .inv-totals-box { width: 100%; }
    }
    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .viewer-layout { max-width: 100%; margin: 0; padding: 0; display: block; }
      .invoice-paper { border: none; box-shadow: none; padding: 6mm; }
    }
  </style>
</head>
<body>
<?php $CI =& get_instance(); ?>

<?php if (empty($ok)): ?>
  <div style="max-width:600px; margin:60px auto; background:#fff; padding:24px; border-radius:4px; border:1px solid #cbd5e1; text-align:center;">
    <h4 class="text-danger"><i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars(!empty($message) ? $message : 'No customer or invoice found.'); ?></h4>
    <p><a href="<?= $base_url; ?>pos" class="btn btn-primary btn-sm">Back to POS</a></p>
  </div>
<?php else: ?>
  <?php
    $cust_id = (int)$customer->id;
    $inv_count = count($invoices);
    $prev_url = !empty($prev_invoice) ? ($base_url . 'pos/customer_invoices?customer_id=' . $cust_id . '&sales_id=' . (int)$prev_invoice->id) : '#';
    $next_url = !empty($next_invoice) ? ($base_url . 'pos/customer_invoices?customer_id=' . $cust_id . '&sales_id=' . (int)$next_invoice->id) : '#';
  ?>

  <!-- Top Navigation & Print Bar (Hidden when printing) -->
  <div class="viewer-toolbar no-print">
    <div class="cust-summary">
      <div>
        <strong style="font-size:15px;"><i class="fa fa-user"></i> <?= htmlspecialchars($customer->customer_name); ?></strong>
        <?php if (!empty($customer->mobile)): ?>
          <span style="opacity:0.85; font-size:12px;"> &mdash; <?= htmlspecialchars($customer->mobile); ?></span>
        <?php endif; ?>
      </div>
      <div class="cust-badge">Invoices: <b><?= $inv_count; ?></b></div>
      <?php if (empty($is_walk_in)): ?>
        <div class="cust-badge" style="background: <?= $live_due > 0 ? 'rgba(220,38,38,0.85)' : 'rgba(5,150,105,0.85)'; ?>;">
          Live Customer Due: <b><?= $CI->currency(store_number_format($live_due)); ?></b>
        </div>
      <?php endif; ?>
    </div>

    <div class="viewer-nav">
      <a href="<?= $prev_url; ?>" class="btn btn-sm btn-default <?= empty($prev_invoice) ? 'disabled' : ''; ?>" title="<?= !empty($prev_invoice) ? ('Previous Invoice #' . htmlspecialchars($prev_invoice->sales_code)) : 'Oldest invoice reached'; ?>">
        <i class="fa fa-arrow-left"></i> Previous
      </a>

      <?php if ($inv_count > 0): ?>
        <select id="ci_invoice_picker" onchange="if(this.value){ window.location.href=this.value; }">
          <?php foreach ($invoices as $idx => $inv): ?>
            <?php
              $net_i = max(0, (float)$inv->grand_total - (float)$inv->ret_total);
              $u_url = $base_url . 'pos/customer_invoices?customer_id=' . $cust_id . '&sales_id=' . (int)$inv->id;
              $sel   = ((int)$inv->id === (int)$active_id) ? 'selected' : '';
            ?>
            <option value="<?= $u_url; ?>" <?= $sel; ?>>
              #<?= htmlspecialchars($inv->sales_code); ?> &mdash; <?= show_date($inv->sales_date); ?> | Net: <?= store_number_format($net_i); ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <a href="<?= $next_url; ?>" class="btn btn-sm btn-default <?= empty($next_invoice) ? 'disabled' : ''; ?>" title="<?= !empty($next_invoice) ? ('Next Invoice #' . htmlspecialchars($next_invoice->sales_code)) : 'Latest invoice reached'; ?>">
        Next <i class="fa fa-arrow-right"></i>
      </a>

      <?php if (!empty($active_id)): ?>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-success" style="font-weight:600;">
          <i class="fa fa-print"></i> Print Invoice
        </button>
        <a href="<?= $base_url . 'sales/print_invoice/' . (int)$active_id; ?>" target="_blank" class="btn btn-sm btn-info" title="Open Standard A4 Print">
          <i class="fa fa-file-text-o"></i> A4
        </a>
        <a href="<?= $base_url . 'pos/print_invoice_pos/' . (int)$active_id; ?>" target="_blank" class="btn btn-sm btn-warning" title="Open 80mm POS Slip">
          <i class="fa fa-receipt"></i> POS Slip
        </a>
        <a href="<?= $base_url . 'pdf/sales/' . (int)$active_id; ?>" target="_blank" class="btn btn-sm btn-danger" title="Download PDF">
          <i class="fa fa-file-pdf-o"></i> PDF
        </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="viewer-layout">
    <!-- Left Sidebar: All Customer Invoices List (Hidden on print) -->
    <div class="invoice-sidebar no-print">
      <div class="invoice-sidebar-hdr">
        <span><i class="fa fa-list"></i> All Customer Invoices</span>
        <span><?= $inv_count; ?></span>
      </div>
      <div class="invoice-list-scroll">
        <?php if (empty($invoices)): ?>
          <div style="padding:14px; color:#64748b; text-align:center;">No Final invoices recorded for this customer yet.</div>
        <?php else: ?>
          <?php foreach ($invoices as $inv): ?>
            <?php
              $net_val    = max(0, (float)$inv->grand_total - (float)$inv->ret_total);
              $held_paid  = (float)$inv->paid_amount - (float)$inv->ret_paid;
              $due_val    = max(0, $net_val - $held_paid);
              $ret_credit = max(0, (float)$inv->ret_total - (float)$inv->ret_paid);
              $is_act     = ((int)$inv->id === (int)$active_id);
              $link_url   = $base_url . 'pos/customer_invoices?customer_id=' . $cust_id . '&sales_id=' . (int)$inv->id;
            ?>
            <a href="<?= $link_url; ?>" class="inv-list-item <?= $is_act ? 'active' : ''; ?>">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <b style="color:#06296e;">#<?= htmlspecialchars($inv->sales_code); ?></b>
                <span style="font-size:11px; color:#64748b;"><?= show_date($inv->sales_date); ?></span>
              </div>
              <div style="display:flex; justify-content:space-between; align-items:center; font-size:11px; margin-top:3px;">
                <span>Net: <b><?= store_number_format($net_val); ?></b></span>
                <?php if ($ret_credit > 0.009): ?>
                  <span class="label label-warning">Refund Due: <?= store_number_format($ret_credit); ?></span>
                <?php elseif ($due_val > 0.009): ?>
                  <span class="label label-danger">Due: <?= store_number_format($due_val); ?></span>
                <?php else: ?>
                  <span class="label label-success">Paid</span>
                <?php endif; ?>
              </div>
              <?php if ((float)$inv->ret_total > 0): ?>
                <div style="font-size:10px; color:#b91c1c; margin-top:2px;">
                  Returned: -<?= store_number_format((float)$inv->ret_total); ?>
                  <?php if (!empty($inv->updated_date)): ?> | Updated <?= show_date($inv->updated_date); ?><?php endif; ?>
                </div>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Sheet: Full Printable Dated Updated Invoice -->
    <div class="invoice-paper">
      <?php if (empty($active_detail) || empty($active_detail['sale'])): ?>
        <div style="padding:40px; text-align:center; color:#64748b;">
          <i class="fa fa-file-text-o fa-3x"></i>
          <h4>No invoice selected</h4>
        </div>
      <?php else: ?>
        <?php
          $sale        = $active_detail['sale'];
          $items       = $active_detail['items'];
          $payments    = $active_detail['payments'];
          $returns     = $active_detail['returns'];
          $ret_by_item = $active_detail['ret_by_item'];
          $ret_summary = $active_detail['ret_summary'];
          $ledger_sum  = $active_detail['ledger_sum'];

          $has_ret   = !empty($ret_summary->has_returns);
          $orig_gt   = (float)$sale->grand_total;
          $ret_val   = (float)$ret_summary->total_returned_value;
          $net_total = max(0, round($orig_gt - $ret_val, 2));
          $orig_paid = (float)$sale->paid_amount;
          $ref_paid  = (float)$ret_summary->total_refund_paid;
          $ref_due   = (float)$ret_summary->unpaid_return_credit;
          $upd_show  = !empty($sale->updated_date) ? $sale->updated_date : $ledger_sum->last_activity_date;
        ?>

        <div class="inv-header">
          <div class="inv-logo-wrap">
            <img src="<?= base_url(get_invoice_logo(!empty($store->store_logo) ? $store->store_logo : '')); ?>" alt="Logo">
            <div>
              <h3 style="margin:0 0 3px 0; font-weight:700; color:#0f172a;"><?= htmlspecialchars($store->store_name); ?></h3>
              <div style="font-size:11px; color:#475569; line-height:1.4;">
                <?= htmlspecialchars($store->address); ?>
                <?php if (!empty($store->city)): ?>, <?= htmlspecialchars($store->city); ?><?php endif; ?><br>
                <?php if (!empty($store->mobile)): ?>Phone: <?= htmlspecialchars($store->mobile); ?><?php endif; ?>
                <?php if (!empty($store->email)): ?> &nbsp;|&nbsp; Email: <?= htmlspecialchars($store->email); ?><?php endif; ?>
              </div>
            </div>
          </div>

          <div class="text-right">
            <div style="font-size:18px; font-weight:700; color:#06296e;">
              <?= $has_ret ? 'UPDATED INVOICE' : 'SALES INVOICE'; ?>
            </div>
            <div style="font-size:14px; font-weight:700;">#<?= htmlspecialchars($sale->sales_code); ?></div>
            <div style="font-size:11px; color:#334155; line-height:1.5; margin-top:2px;">
              <div>Sale Date: <b><?= show_date($sale->sales_date); ?></b></div>
              <?php if (!empty($upd_show) && $upd_show !== $sale->sales_date): ?>
                <div style="color:#06296e;">Updated Date: <b><?= show_date($upd_show); ?></b></div>
              <?php endif; ?>
              <?php if (!empty($sale->due_date)): ?>
                <div>Due Date: <?= show_date($sale->due_date); ?></div>
              <?php endif; ?>
              <div>Printed: <?= show_date(date('Y-m-d')); ?></div>
            </div>
          </div>
        </div>

        <div style="display:flex; justify-content:space-between; background:#f8fafc; border:1px solid #cbd5e1; border-radius:3px; padding:8px 12px; margin-bottom:12px; font-size:12px;">
          <div>
            <span style="color:#64748b; text-transform:uppercase; font-size:10px; font-weight:700;">Bill To</span><br>
            <strong style="font-size:13px;"><?= htmlspecialchars($customer->customer_name); ?></strong>
            <?php if (!empty($customer->mobile)): ?> &mdash; <?= htmlspecialchars($customer->mobile); ?><?php endif; ?>
            <?php if (!empty($customer->address)): ?><div style="color:#475569;"><?= htmlspecialchars($customer->address); ?></div><?php endif; ?>
          </div>
          <div class="text-right">
            <span style="color:#64748b; text-transform:uppercase; font-size:10px; font-weight:700;">Invoice Status</span><br>
            <b><?= htmlspecialchars($sale->payment_status); ?></b>
            <?php if ($has_ret): ?>
              <div><span class="badge-mini badge-ret">Amended / Returns Recorded</span></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Items Table -->
        <table class="inv-table">
          <thead>
            <tr>
              <th style="width:32px; text-align:center;">#</th>
              <th>Item Description &amp; Activity Dates</th>
              <th style="width:70px; text-align:center;">Sold Qty</th>
              <?php if ($has_ret): ?>
                <th style="width:75px; text-align:center;">Returned</th>
                <th style="width:75px; text-align:center;">Net Kept</th>
              <?php endif; ?>
              <th style="width:85px; text-align:right;">Price</th>
              <th style="width:70px; text-align:right;">Disc</th>
              <th style="width:70px; text-align:right;">Tax</th>
              <th style="width:95px; text-align:right;">Orig. Total</th>
              <?php if ($has_ret): ?>
                <th style="width:95px; text-align:right;">Net Amount</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php
              $sum_qty = 0; $sum_ret = 0; $sum_kept = 0; $sum_orig = 0; $sum_net = 0;
              foreach ($items as $i_idx => $it):
                $rq = isset($ret_by_item[(int)$it->item_id]) ? (float)$ret_by_item[(int)$it->item_id]->ret_qty : 0.0;
                $ret_events = isset($ret_by_item[(int)$it->item_id]) ? $ret_by_item[(int)$it->item_id]->ret_events : '';
                // Note: if item appears on multiple rows, show proportional/per-row qty cleanly
                $row_ret = min((float)$it->sales_qty, $rq);
                if (isset($ret_by_item[(int)$it->item_id])) {
                  $ret_by_item[(int)$it->item_id]->ret_qty = max(0, $rq - $row_ret);
                }
                $net_q   = max(0, (float)$it->sales_qty - $row_ret);
                $ratio   = ((float)$it->sales_qty > 0) ? ($net_q / (float)$it->sales_qty) : 0;
                $net_amt = round((float)$it->total_cost * $ratio, 2);

                $sum_qty  += (float)$it->sales_qty;
                $sum_ret  += $row_ret;
                $sum_kept += $net_q;
                $sum_orig += (float)$it->total_cost;
                $sum_net  += $net_amt;

                $idate = !empty($it->item_date) ? $it->item_date : $sale->sales_date;
                $is_added_later = (!empty($it->item_date) && $it->item_date !== $sale->sales_date);
            ?>
              <tr>
                <td style="text-align:center;"><?= $i_idx + 1; ?></td>
                <td>
                  <strong><?= htmlspecialchars($it->item_name); ?></strong>
                  <?php if (!empty($it->description)): ?>
                    <div style="font-size:11px; color:#64748b;"><?= nl2br(htmlspecialchars($it->description)); ?></div>
                  <?php endif; ?>
                  <div style="margin-top:2px;">
                    <?php if ($is_added_later): ?>
                      <span class="badge-mini badge-add">Added: <?= show_date($idate); ?></span>
                    <?php else: ?>
                      <span class="badge-mini badge-date">Sale Date: <?= show_date($idate); ?></span>
                    <?php endif; ?>
                    <?php if ($row_ret > 0 && !empty($ret_events)): ?>
                      <span class="badge-mini badge-ret">Returned: <?= htmlspecialchars($ret_events); ?></span>
                    <?php endif; ?>
                  </div>
                </td>
                <td style="text-align:center;"><?= format_qty($it->sales_qty); ?></td>
                <?php if ($has_ret): ?>
                  <td style="text-align:center; color:#b91c1c; font-weight:600;"><?= $row_ret > 0 ? ('-' . format_qty($row_ret)) : '-'; ?></td>
                  <td style="text-align:center; font-weight:700;"><?= format_qty($net_q); ?></td>
                <?php endif; ?>
                <td style="text-align:right;"><?= store_number_format($it->price_per_unit); ?></td>
                <td style="text-align:right;"><?= store_number_format((float)$it->discount_amt); ?></td>
                <td style="text-align:right;"><?= store_number_format((float)$it->tax_amt); ?></td>
                <td style="text-align:right;"><?= store_number_format($it->total_cost); ?></td>
                <?php if ($has_ret): ?>
                  <td style="text-align:right; font-weight:700;"><?= store_number_format($net_amt); ?></td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr style="background:#f8fafc; font-weight:700;">
              <td colspan="2" style="text-align:right;">Total</td>
              <td style="text-align:center;"><?= format_qty($sum_qty); ?></td>
              <?php if ($has_ret): ?>
                <td style="text-align:center; color:#b91c1c;"><?= $sum_ret > 0 ? ('-' . format_qty($sum_ret)) : '0'; ?></td>
                <td style="text-align:center;"><?= format_qty($sum_kept); ?></td>
              <?php endif; ?>
              <td colspan="3"></td>
              <td style="text-align:right;"><?= store_number_format($sum_orig); ?></td>
              <?php if ($has_ret): ?>
                <td style="text-align:right; color:#06296e;"><?= store_number_format($sum_net); ?></td>
              <?php endif; ?>
            </tr>
          </tfoot>
        </table>

        <!-- Payments Information -->
        <?php if (!empty($payments)): ?>
          <div class="section-title">Payments Information</div>
          <table class="inv-table">
            <thead>
              <tr>
                <th style="width:32px; text-align:center;">#</th>
                <th style="width:105px;">Payment Date</th>
                <th style="width:110px;">Type</th>
                <th style="width:120px;">Account</th>
                <th>Note</th>
                <th style="width:110px; text-align:right;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php $p_sum = 0; foreach ($payments as $p_i => $pm): $p_sum += (float)$pm->payment; ?>
                <tr>
                  <td style="text-align:center;"><?= $p_i + 1; ?></td>
                  <td><?= show_date($pm->payment_date); ?></td>
                  <td><?= htmlspecialchars($pm->payment_type); ?></td>
                  <td><?= htmlspecialchars($pm->account_name ?: '-'); ?></td>
                  <td><?= htmlspecialchars($pm->payment_note ?: '-'); ?></td>
                  <td style="text-align:right; font-weight:600;"><?= store_number_format($pm->payment); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr style="background:#f8fafc; font-weight:700;">
                <td colspan="5" style="text-align:right;">Total Payments Received</td>
                <td style="text-align:right;"><?= store_number_format($p_sum); ?></td>
              </tr>
            </tfoot>
          </table>
        <?php endif; ?>

        <!-- Sales Return & Refund History -->
        <?php if (!empty($returns)): ?>
          <div class="section-title" style="border-left-color:#b91c1c; color:#b91c1c;">Sales Return &amp; Refund History</div>
          <table class="inv-table">
            <thead>
              <tr>
                <th style="width:32px; text-align:center;">#</th>
                <th style="width:100px;">Return Code</th>
                <th style="width:100px;">Return Date</th>
                <th>Refund Date(s) &amp; Note</th>
                <th style="width:100px; text-align:right;">Returned Amt</th>
                <th style="width:100px; text-align:right;">Refund Paid</th>
                <th style="width:100px; text-align:right;">Refund Due</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returns as $r_i => $ret):
                $r_due = max(0, (float)$ret->grand_total - (float)$ret->paid_amount);
              ?>
                <tr>
                  <td style="text-align:center;"><?= $r_i + 1; ?></td>
                  <td><b><?= htmlspecialchars($ret->return_code); ?></b></td>
                  <td><?= show_date($ret->return_date); ?></td>
                  <td>
                    <?php if (!empty($ret->refund_dates)): ?>
                      <span class="badge-mini badge-add">Refunded: <?= htmlspecialchars($ret->refund_dates); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($ret->return_note)): ?>
                      <div style="margin-top:2px;"><?= htmlspecialchars($ret->return_note); ?></div>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right; color:#b91c1c;"><?= store_number_format($ret->grand_total); ?></td>
                  <td style="text-align:right; color:#047857;"><?= store_number_format($ret->paid_amount); ?></td>
                  <td style="text-align:right; font-weight:700; color:<?= $r_due > 0 ? '#b45309' : '#0f172a'; ?>;"><?= store_number_format($r_due); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <!-- Notes & Invoice Totals -->
        <div class="inv-footer-grid">
          <div class="inv-note-box">
            <strong>Sales / Return Notes:</strong>
            <div style="margin-top:4px; color:#334155;">
              <?= !empty($sale->sales_note) ? nl2br(htmlspecialchars($sale->sales_note)) : '<span class="text-muted">No note recorded</span>'; ?>
            </div>
            <?php if (!empty($ledger_sum->prev_due_collected) && (float)$ledger_sum->prev_due_collected > 0): ?>
              <div style="margin-top:8px; padding-top:6px; border-top:1px dashed #cbd5e1; color:#047857;">
                <b>Old Due Collected Here:</b> <?= store_number_format($ledger_sum->prev_due_collected); ?>
                <?php if (!empty($ledger_sum->prev_due_note)): ?>
                  (<?= htmlspecialchars($ledger_sum->prev_due_note); ?>)
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="inv-totals-box">
            <table class="inv-table" style="margin-bottom:0;">
              <tr>
                <td>Original Invoice Total</td>
                <td style="text-align:right; font-weight:600;"><?= store_number_format($orig_gt); ?></td>
              </tr>
              <?php if ($has_ret): ?>
                <tr>
                  <td style="color:#b91c1c;">Less: Sales Return (-)</td>
                  <td style="text-align:right; color:#b91c1c; font-weight:600;">- <?= store_number_format($ret_val); ?></td>
                </tr>
                <tr style="background:#eff6ff;">
                  <td><b>Net Updated Total</b></td>
                  <td style="text-align:right;"><b><?= store_number_format($net_total); ?></b></td>
                </tr>
              <?php endif; ?>
              <tr>
                <td>Original Paid Received</td>
                <td style="text-align:right;"><?= store_number_format($orig_paid); ?></td>
              </tr>
              <?php if ($ref_paid > 0): ?>
                <tr>
                  <td style="color:#047857;">Refund Paid Back (-)</td>
                  <td style="text-align:right; color:#047857;"><?= store_number_format($ref_paid); ?></td>
                </tr>
              <?php endif; ?>
              <?php if ($ref_due > 0.009): ?>
                <tr style="background:#fef3c7;">
                  <td style="color:#b45309; font-weight:700;">Refund Due to Customer (Pay Later)</td>
                  <td style="text-align:right; color:#b45309; font-weight:700;"><?= store_number_format($ref_due); ?></td>
                </tr>
              <?php endif; ?>
              <tr>
                <td>Invoice Net Due</td>
                <td style="text-align:right; font-weight:700; color:<?= (float)$ledger_sum->current_due > 0 ? '#b91c1c' : '#0f172a'; ?>;"><?= store_number_format($ledger_sum->current_due); ?></td>
              </tr>
              <?php if (empty($is_walk_in)): ?>
                <tr>
                  <td>Previous Balance (Other Bills / OB)</td>
                  <td style="text-align:right;"><?= store_number_format($ledger_sum->prev_due_remaining); ?></td>
                </tr>
                <tr style="background:#f8fafc;">
                  <td><b>Total Customer Due</b></td>
                  <td style="text-align:right; font-weight:700; color:<?= (float)$ledger_sum->total_due > 0 ? '#b91c1c' : '#047857'; ?>;"><?= store_number_format($ledger_sum->total_due); ?></td>
                </tr>
              <?php endif; ?>
            </table>
          </div>
        </div>

        <div style="display:flex; justify-content:space-between; margin-top:42px; padding-top:8px; font-size:12px;">
          <div style="border-top:1px solid #64748b; width:190px; text-align:center; padding-top:4px;">Customer Signature</div>
          <div style="border-top:1px solid #64748b; width:190px; text-align:center; padding-top:4px;">Authorized Signature<br><small><?= htmlspecialchars($store->store_name); ?></small></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
