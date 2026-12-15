<!DOCTYPE html>
<html>
<head>
<?php include"comman/code_css.php"; ?>
<link rel="stylesheet" href="<?= $theme_link; ?>css/overall-owner.css?v=<?= @filemtime(FCPATH . 'theme/css/overall-owner.css') ?: 1; ?>">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include"sidebar.php"; ?>

  <div class="content-wrapper">
    <section class="content">
      <div class="owner-wrap ovr-page">
        <div class="ovr-loading-overlay" aria-hidden="true">
          <div class="ovr-loading-box"><i class="fa fa-spinner fa-spin"></i> Loading report...</div>
        </div>
        <div class="ovr-container">
        <?php
          $g  = $report['grand'];
          $cf = $report['cashflow_totals'];
          $sr_sum = $report['sr_summary'];
          $pr_sum = $report['pr_summary'];
          $sr_cnt  = $sr_sum ? (int)$sr_sum->sr_count : 0;
          $sr_tot  = $sr_sum ? (float)$sr_sum->sr_total : 0.0;
          $sr_paid = $sr_sum ? (float)$sr_sum->sr_refund_paid : 0.0;
          $sr_due  = max(0.0, $sr_tot - $sr_paid);

          $pr_cnt  = $pr_sum ? (int)$pr_sum->pr_count : 0;
          $pr_tot  = $pr_sum ? (float)$pr_sum->pr_total : 0.0;
          $pr_rec  = $pr_sum ? (float)$pr_sum->pr_refund_received : 0.0;
          $pr_due  = max(0.0, $pr_tot - $pr_rec);

          $period_label = ($from_date !== '' && $to_date !== '')
            ? ($from_date . ' → ' . $to_date)
            : 'All Time';

          $base_params = array(
            'preset'        => $preset,
            'from_date'     => $from_date,
            'to_date'       => $to_date,
            'segment_id'    => $segment_id ?: '',
            'channel_group' => $channel_group,
            'account_id'    => $account_id ?: '',
            'payment_type'  => $payment_type,
          );
          $make_url = function($overrides = array()) use ($base_params) {
            $merged = array_merge($base_params, $overrides);
            $merged = array_filter($merged, function($v) { return $v !== '' && $v !== null; });
            return '?' . http_build_query($merged);
          };
          $fmt_tk = function($val, $dec = 2, $show_plus = false) {
            $v = (float)$val;
            if (abs($v) < 0.005 && $dec > 0) {
              return '&#2547;' . number_format(0, $dec);
            }
            $abs = number_format(abs($v), $dec);
            if ($v < 0) { return '-&#2547;' . $abs; }
            return ($show_plus && $v > 0 ? '+' : '') . '&#2547;' . $abs;
          };
        ?>

        <!-- Top Executive Bar -->
        <div class="ovr-header">
          <div class="ovr-title-block">
            <h1 class="owner-title ovr-page-title">Owner Overall Business Report</h1>
            <p class="owner-sub ovr-page-sub">
              Complete overview of net sales, sales &amp; purchase returns, specific channel collections (Cash, Bkash, Nagad, Banks, Courier), expenses, and net profit.
            </p>
          </div>
          <div class="ovr-header-controls no-print">
            <?php
              $presets = array(
                'today' => 'Today', '7days' => 'Last 7 Days', 'this_month' => 'This Month',
                'last_month' => 'Last Month', 'this_year' => 'This Year', 'all' => 'All Time'
              );
              foreach ($presets as $pk => $pl):
            ?>
              <a href="<?= $make_url(array('preset' => $pk, 'from_date' => '', 'to_date' => '')); ?>" class="preset-pill ovr-preset-btn <?= ($preset === $pk) ? 'active' : ''; ?>"><?= $pl; ?></a>
            <?php endforeach; ?>
            <button type="button" onclick="document.getElementById('ownerFilterForm').submit()" class="ovr-btn ovr-btn-green"><i class="fa fa-refresh"></i> Refresh</button>
            <a href="<?= $make_url(array('export' => 'csv')); ?>" class="ovr-btn ovr-btn-beige" title="Export Segment Summary CSV"><i class="fa fa-download"></i> CSV</a>
            <button type="button" onclick="window.print()" class="ovr-btn ovr-btn-beige"><i class="fa fa-print"></i> Print</button>
          </div>
        </div>

        <!-- Clean Filter Bar -->
        <div class="ovr-card ovr-filter-card no-print">
          <form id="ownerFilterForm" method="get" action="" class="ovr-filter-grid">
            <input type="hidden" name="preset" value="<?= ($preset !== 'custom') ? htmlspecialchars($preset) : 'custom'; ?>" id="inpPreset">
            <input type="hidden" name="channel_group" value="<?= htmlspecialchars($channel_group); ?>" id="inpChannelGroup">
            <div class="ovr-field">
              <label for="f_from">From</label>
              <input type="date" id="f_from" name="from_date" class="form-control ovr-control" value="<?= htmlspecialchars($from_date); ?>" onchange="document.getElementById('inpPreset').value='custom';">
            </div>
            <div class="ovr-field">
              <label for="f_to">To</label>
              <input type="date" id="f_to" name="to_date" class="form-control ovr-control" value="<?= htmlspecialchars($to_date); ?>" onchange="document.getElementById('inpPreset').value='custom';">
            </div>
            <div class="ovr-field">
              <label for="f_seg">Business Segment</label>
              <select id="f_seg" name="segment_id" class="form-control ovr-control" title="Business Segment">
                <option value="">All Segments (Combined)</option>
                <?php foreach ($report['all_segments'] as $sg): ?>
                  <option value="<?= (int)$sg->id; ?>" <?= ($segment_id === (int)$sg->id) ? 'selected' : ''; ?>><?= htmlspecialchars($sg->segment_name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ovr-field">
              <label for="f_acc">Specific Channel / Account</label>
              <select id="f_acc" name="account_id" class="form-control ovr-control" title="Specific Channel / Account">
                <option value="">All Accounts (Bkash, Banks, Cash...)</option>
                <?php foreach ($report['all_accounts'] as $ac): ?>
                  <option value="<?= (int)$ac->id; ?>" <?= ($account_id === (int)$ac->id) ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($ac->account_name); ?> [<?= strtoupper($ac->channel_group); ?>]
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ovr-field">
              <label for="f_ptype">Payment Method</label>
              <select id="f_ptype" name="payment_type" class="form-control ovr-control" title="Payment Method">
                <option value="">All Methods (Cash/Bank/Cheque)</option>
                <?php foreach ($report['all_payment_types'] as $pt): ?>
                  <option value="<?= htmlspecialchars($pt); ?>" <?= ($payment_type === $pt) ? 'selected' : ''; ?>><?= htmlspecialchars($pt); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ovr-filter-actions">
              <button type="submit" style="display:none;" aria-hidden="true"></button>
              <a href="?preset=<?= htmlspecialchars($preset); ?>" class="ovr-btn ovr-btn-beige" title="Clear Account/Segment Filters" style="width:100%;"><i class="fa fa-undo"></i> Reset Filters</a>
            </div>
          </form>

          <?php if ($segment_id > 0 || $account_id > 0 || $payment_type !== '' || $channel_group !== ''): ?>
            <div class="ovr-active-filters">
              <span class="ovr-af-label">Active Filters:</span>
              <?php if ($segment_id > 0): ?>
                <a href="<?= $make_url(array('segment_id' => '')); ?>" class="ovr-chip" title="Remove Segment filter">
                  <span>Segment #<?= $segment_id; ?></span>
                  <span aria-hidden="true">&times;</span>
                </a>
              <?php endif; ?>
              <?php if ($channel_group !== ''): ?>
                <a href="<?= $make_url(array('channel_group' => '')); ?>" class="ovr-chip" title="Remove Category filter">
                  <span>Category: <?= strtoupper(htmlspecialchars($channel_group)); ?></span>
                  <span aria-hidden="true">&times;</span>
                </a>
              <?php endif; ?>
              <?php if ($account_id > 0): ?>
                <?php
                  $sel_acc_name = 'Account #' . $account_id;
                  foreach ($report['all_accounts'] as $aa) { if ((int)$aa->id === $account_id) { $sel_acc_name = $aa->account_name; break; } }
                ?>
                <a href="<?= $make_url(array('account_id' => '')); ?>" class="ovr-chip" title="Remove Account filter">
                  <span>Account: <?= htmlspecialchars($sel_acc_name); ?></span>
                  <span aria-hidden="true">&times;</span>
                </a>
              <?php endif; ?>
              <?php if ($payment_type !== ''): ?>
                <a href="<?= $make_url(array('payment_type' => '')); ?>" class="ovr-chip" title="Remove Method filter">
                  <span>Method: <?= htmlspecialchars($payment_type); ?></span>
                  <span aria-hidden="true">&times;</span>
                </a>
              <?php endif; ?>
              <a href="<?= $make_url(array('segment_id' => '', 'account_id' => '', 'payment_type' => '', 'channel_group' => '')); ?>" class="ovr-clear-all">Clear All Filters</a>
            </div>
          <?php endif; ?>
        </div>

        <?php
          $has_ch_filter = ($account_id > 0 || $channel_group !== '' || $payment_type !== '');
          $collected_val = $has_ch_filter ? $cf['sales_in'] : $g['total_paid'];
          $sel_acc_label = '';
          if ($account_id > 0) {
            foreach ($report['all_accounts'] as $aa) {
              if ((int)$aa->id === $account_id) { $sel_acc_label = $aa->account_name; break; }
            }
          }
          $exp_comm_tot = $report['total_expense'] + $g['total_commission'];
        ?>
        <!-- 12 Specific KPI Cards (Exact Separate Totals & Return Recovery Tracking) -->
        <div class="ovr-kpi-grid">
          <!-- Row 1: Sales, Sales Return, Sales Return Refund Paid/Due, Sales Collected -->
          <div class="ovr-kpi-card ovr-kpi-1">
            <div class="ovr-kpi-label">Total Sales (মোট বিক্রি)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($g['total_sales'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line"><span style="white-space:nowrap;">Net Sales: <?= $fmt_tk($g['net_sales'], 0); ?></span></span>
              <span class="ovr-kpi-meta-line"><?= number_format($g['invoice_count']); ?> invoices &middot; <?= number_format($g['total_qty']); ?> pcs</span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-3">
            <div class="ovr-kpi-label">Sales Return (সেলস রিটার্ন)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($sr_tot, 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line"><?= number_format($sr_cnt); ?> returns</span>
              <span class="ovr-kpi-meta-line">Net Sales: <?= $fmt_tk($g['net_sales'], 0); ?></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-2">
            <div class="ovr-kpi-label">Return Refund Paid (ফেরত দেওয়া)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($sr_paid, 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line">এখনো দিতে হবে (Due): <span class="<?= ($sr_due > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>" style="font-weight:500; white-space:nowrap;"><?= $fmt_tk($sr_due, 2); ?></span></span>
              <span class="ovr-kpi-meta-line">Out of <?= $fmt_tk($sr_tot, 0); ?> return</span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-4">
            <div class="ovr-kpi-label"><?= $has_ch_filter ? ('Collected (' . htmlspecialchars($sel_acc_label ?: strtoupper($channel_group ?: $payment_type)) . ')') : 'Sales Collected (বিক্রি আদায়)'; ?></div>
            <div class="ovr-kpi-value"><?= $fmt_tk($collected_val, 2); ?></div>
            <div class="ovr-kpi-meta">
              <?php if ($has_ch_filter): ?>
                <span class="ovr-kpi-meta-line">Pur. Ret. In: +<?= $fmt_tk($cf['pur_ret_in'], 0); ?></span>
                <span class="ovr-kpi-meta-line"><span style="white-space:nowrap;">Period Due: <?= $fmt_tk($g['total_due'], 0); ?></span></span>
              <?php else: ?>
                <span class="ovr-kpi-meta-line">Channel In: +<?= $fmt_tk($cf['sales_in'], 0); ?></span>
                <span class="ovr-kpi-meta-line">Period Due: <span class="<?= ($g['total_due'] > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>" style="white-space:nowrap;"><?= $fmt_tk($g['total_due'], 0); ?></span></span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Row 2: Purchases, Purchase Return, Pur. Return Received/Receivable, Store Expenses -->
          <div class="ovr-kpi-card ovr-kpi-5">
            <div class="ovr-kpi-label">Total Purchases (মোট পার্চেজ)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($g['purchase_total'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line"><span style="white-space:nowrap;">Net Pur: <?= $fmt_tk($g['net_purchases'], 0); ?></span> &middot; <?= number_format($g['purchase_count']); ?> bills</span>
              <span class="ovr-kpi-meta-line"><span style="white-space:nowrap;">Paid: <?= $fmt_tk($cf['pur_out'], 0); ?></span> &middot; <span style="white-space:nowrap;">Due: <?= $fmt_tk($report['total_purchase_due'], 0); ?></span></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-6">
            <div class="ovr-kpi-label">Purchase Return (পার্চেজ রিটার্ন)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($pr_tot, 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line"><?= number_format($pr_cnt); ?> returns</span>
              <span class="ovr-kpi-meta-line">Net Purchases: <?= $fmt_tk($g['net_purchases'], 0); ?></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-8">
            <div class="ovr-kpi-label">Pur. Ret. Received (পাইছি)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($pr_rec, 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line">এখনো পাবো (Due): <span class="<?= ($pr_due > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>" style="font-weight:500; white-space:nowrap;"><?= $fmt_tk($pr_due, 2); ?></span></span>
              <span class="ovr-kpi-meta-line">Out of <?= $fmt_tk($pr_tot, 0); ?> pur. return</span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-7">
            <div class="ovr-kpi-label">Store Expenses (এক্সপেন্স)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($report['total_expense'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line"><?= number_format($report['expense_count']); ?> expense entries</span>
              <span class="ovr-kpi-meta-line">3rd-Party Comm: <?= $fmt_tk($g['total_commission'], 0); ?></span>
            </div>
          </div>

          <!-- Row 3: Gross Profit, Net Owner Profit, Net Channel Cashflow, Stock & Balances -->
          <div class="ovr-kpi-card ovr-kpi-9">
            <div class="ovr-kpi-label">Gross Profit (গ্রস প্রফিট)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($g['gross_profit'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line">Net COGS: <?= $fmt_tk($g['net_cogs'], 0); ?></span>
              <span class="ovr-kpi-meta-line">Gross COGS: <?= $fmt_tk($g['total_cogs'], 0); ?></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-10">
            <div class="ovr-kpi-label">Net Owner Profit (নিট লাভ/ক্ষতি)</div>
            <div class="ovr-kpi-value <?= ($report['net_profit'] < 0) ? 'is-final-neg' : ''; ?>"><?= $fmt_tk($report['net_profit'], 2); ?></div>
            <div class="ovr-kpi-meta" style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
              <?php if ($report['net_profit'] >= 0): ?>
                <span class="ovr-status-pill ovr-pill-pos">Profitable</span>
              <?php else: ?>
                <span class="ovr-status-pill ovr-pill-neg">Net Deficit</span>
              <?php endif; ?>
              <span style="white-space:nowrap;">Exp &amp; Comm: <?= $fmt_tk($exp_comm_tot, 0); ?></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-11">
            <div class="ovr-kpi-label">Net Channel Cashflow</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($cf['net_cashflow'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line">In: +&#2547;<?= number_format($cf['total_in'], 0); ?></span>
              <span class="ovr-kpi-meta-line">Out: -&#2547;<?= number_format($cf['total_out'], 0); ?></span>
            </div>
          </div>

          <div class="ovr-kpi-card ovr-kpi-12">
            <div class="ovr-kpi-label">Closing Stock (মজুদ মূল্য)</div>
            <div class="ovr-kpi-value"><?= $fmt_tk($g['stock_cost_val'], 2); ?></div>
            <div class="ovr-kpi-meta">
              <span class="ovr-kpi-meta-line">Qty: <?= number_format($g['stock_qty']); ?> Pcs (Cost)</span>
              <span class="ovr-kpi-meta-line">All Cust. Due: <span class="<?= ($report['total_sales_due'] > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>"><?= $fmt_tk($report['total_sales_due'], 0); ?></span></span>
            </div>
          </div>
        </div>

        <!-- Side-by-Side P&L Statement + Payment Channel Cashflow Matrix -->
        <div class="ovr-two-col">
          <!-- Left: Clean Profit & Loss + Purchases, Returns & Live Balances -->
          <div class="ovr-card ovr-card-body" style="margin-bottom:0;">
            <div class="ovr-card-hdr">
              <h3 class="ovr-card-title">Profit &amp; Loss Statement</h3>
              <span class="ovr-card-note"><?= htmlspecialchars($period_label); ?></span>
            </div>

            <div class="ovr-table-x">
              <table class="ovr-table">
                <tbody>
                  <tr>
                    <td>Gross Sales Revenue (<?= number_format($g['invoice_count']); ?> invoices &bull; <?= number_format($g['total_qty']); ?> pcs)</td>
                    <td class="ovr-num"><?= $fmt_tk($g['total_sales'], 2); ?></td>
                  </tr>
                  <tr>
                    <td>Less: Sales Returns (<?= number_format($sr_cnt); ?> returns)</td>
                    <td class="ovr-num">-&#2547;<?= number_format($g['return_sales'], 2); ?></td>
                  </tr>
                  <tr class="ovr-row-subtotal">
                    <td>Net Sales Revenue</td>
                    <td class="ovr-num"><?= $fmt_tk($g['net_sales'], 2); ?></td>
                  </tr>
                  <tr>
                    <td>Less: Net Cost of Goods Sold (COGS)</td>
                    <td class="ovr-num">-&#2547;<?= number_format($g['net_cogs'], 2); ?></td>
                  </tr>
                  <tr class="ovr-row-subtotal">
                    <td>Gross Profit</td>
                    <td class="ovr-num"><?= $fmt_tk($g['gross_profit'], 2); ?></td>
                  </tr>
                  <tr>
                    <td>Less: Store Operating Expenses (<?= number_format($report['expense_count']); ?> entries)</td>
                    <td class="ovr-num">-&#2547;<?= number_format($report['total_expense'], 2); ?></td>
                  </tr>
                  <tr>
                    <td>Less: 3rd-Party Commission</td>
                    <td class="ovr-num">-&#2547;<?= number_format($g['total_commission'], 2); ?></td>
                  </tr>
                  <tr class="<?= ($report['net_profit'] >= 0) ? 'ovr-row-result-pos' : 'ovr-row-result-neg'; ?>">
                    <td>Net Owner Profit</td>
                    <td class="ovr-num"><?= $fmt_tk($report['net_profit'], 2); ?></td>
                  </tr>
                </tbody>
              </table>
            </div>

            <h4 class="ovr-sub-section-title">Purchases, Returns &amp; Live Balances</h4>
            <div class="ovr-table-x">
              <table class="ovr-table">
                <tbody>
                  <tr>
                    <td>Gross Purchases (<?= number_format($g['purchase_count']); ?>) &minus; Pur. Returns (<?= number_format($pr_cnt); ?>)</td>
                    <td class="ovr-num">
                      <span><?= $fmt_tk($g['net_purchases'], 2); ?></span>
                      <span class="ovr-muted-note">(Ret: <?= $fmt_tk($pr_tot, 0); ?>)</span>
                    </td>
                  </tr>
                  <tr>
                    <td>Sales Refunds Paid / Pay-Later Owed</td>
                    <td class="ovr-num">
                      <span><?= $fmt_tk($sr_paid, 2); ?></span>
                      <span class="ovr-muted-note">/ Due: <span class="<?= ($sr_due > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>"><?= $fmt_tk($sr_due, 2); ?></span></span>
                    </td>
                  </tr>
                  <tr>
                    <td>All Customers Sales Due / Prior Opening</td>
                    <td class="ovr-num">
                      <span class="<?= ($report['total_sales_due'] > 0) ? 'ovr-txt-neg' : ''; ?>"><?= $fmt_tk($report['total_sales_due'], 2); ?></span>
                      <span class="ovr-muted-note">(OB: <?= $fmt_tk($report['total_opening_due'], 0); ?>)</span>
                    </td>
                  </tr>
                  <tr>
                    <td>Suppliers Due / Closing Stock (Cost)</td>
                    <td class="ovr-num">
                      <span><?= $fmt_tk($report['total_purchase_due'], 2); ?></span>
                      <span class="ovr-muted-note">/ <?= $fmt_tk($g['stock_cost_val'], 0); ?></span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Right: Specific Channel & Account Cashflow Breakdown -->
          <div class="ovr-card ovr-card-body" style="margin-bottom:0;">
            <div class="ovr-card-hdr">
              <div>
                <h3 class="ovr-card-title">Payment Channel &amp; Specific Account Flow</h3>
                <p class="ovr-card-sub">Click any category or account row to filter transactions specifically</p>
              </div>
              <a href="<?= $make_url(array('export' => 'channels')); ?>" class="ovr-btn ovr-btn-beige ovr-btn-sm no-print"><i class="fa fa-download"></i> Channels CSV</a>
            </div>

            <!-- 4 Channel Category Filter Tiles -->
            <div class="ovr-ch-grid no-print">
              <?php
                $ct = $report['channel_totals'];
                foreach ($ct as $ck => $cv):
                  $is_act_ch = ($channel_group === $ck);
                  $is_zero_ch = ((int)$cv['tx'] === 0);
              ?>
                <a href="<?= $make_url(array('channel_group' => $is_act_ch ? '' : $ck, 'account_id' => '')); ?>" class="ovr-ch-tile <?= $is_act_ch ? 'active' : ''; ?> <?= $is_zero_ch ? 'is-zero' : ''; ?>">
                  <div class="ovr-ch-top">
                    <span class="ovr-ch-badge"><?= strtoupper($ck); ?></span>
                    <span class="ovr-ch-tx"><?= number_format($cv['tx']); ?> tx</span>
                  </div>
                  <div class="ovr-ch-in <?= ((float)$cv['inflow'] > 0) ? '' : 'ovr-txt-muted'; ?>"><?= ((float)$cv['inflow'] > 0) ? ('+&#2547;' . number_format($cv['inflow'], 0)) : '&#2547;0'; ?></div>
                  <div class="ovr-ch-out">Out: <?= ((float)$cv['outflow'] > 0) ? ('-&#2547;' . number_format($cv['outflow'], 0)) : '&#2547;0'; ?></div>
                </a>
              <?php endforeach; ?>
            </div>

            <div class="ovr-table-scroll">
              <table class="ovr-table">
                <thead>
                  <tr>
                    <th>Account / Medium</th>
                    <th>Category</th>
                    <th class="ovr-num">Tx</th>
                    <th class="ovr-num">Money In (+)</th>
                    <th class="ovr-num">Money Out (-)</th>
                    <th class="ovr-num">Net Flow</th>
                    <th class="ovr-num">Live Bal.</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($report['account_flow'])): ?>
                    <tr><td colspan="7" class="ovr-empty-state">No channel transactions match the active filter. Try clearing your filters or picking another date range.</td></tr>
                  <?php else: foreach ($report['account_flow'] as $af):
                    $net_af = $af['total_in'] - $af['total_out'];
                    $aid_i  = (int)$af['account_id'];
                    $is_sel = ($account_id > 0 && $account_id === $aid_i);
                  ?>
                    <tr class="<?= $is_sel ? 'ovr-row-selected' : ''; ?> <?= ($aid_i > 0) ? 'ovr-row-clickable' : ''; ?>">
                      <td>
                        <?php if ($aid_i > 0): ?>
                          <a href="<?= $make_url(array('account_id' => $is_sel ? '' : $aid_i, 'channel_group' => '')); ?>" class="ovr-acc-link">
                            <?= htmlspecialchars($af['account_name']); ?>
                          </a>
                        <?php else: ?>
                          <span style="font-weight:500;"><?= htmlspecialchars($af['account_name']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($af['types_used'])): ?>
                          <div class="ovr-muted-note">
                            <?php
                              $tparts = array();
                              foreach ($af['types_used'] as $tk => $tv) {
                                $tparts[] = htmlspecialchars($tk) . ': &#2547;' . number_format($tv, 0);
                              }
                              echo implode(' | ', $tparts);
                            ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td><span class="ovr-ch-badge"><?= strtoupper(htmlspecialchars($af['channel_group'])); ?></span></td>
                      <td class="ovr-num"><?= number_format($af['tx_count']); ?></td>
                      <td class="ovr-num <?= ($af['total_in'] > 0) ? 'ovr-txt-pos' : 'ovr-txt-muted'; ?>"><?= ($af['total_in'] > 0) ? ('+&#2547;' . number_format($af['total_in'], 2)) : '&#2547;0.00'; ?></td>
                      <td class="ovr-num <?= ($af['total_out'] > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>"><?= ($af['total_out'] > 0) ? ('-&#2547;' . number_format($af['total_out'], 2)) : '&#2547;0.00'; ?></td>
                      <td class="ovr-num <?= ($net_af > 0) ? 'ovr-txt-pos' : (($net_af < 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'); ?>"><?= $fmt_tk($net_af, 2); ?></td>
                      <td class="ovr-num ovr-txt-muted"><?= ($af['live_balance'] !== null) ? $fmt_tk($af['live_balance'], 0) : '-'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                    <tr class="<?= ($cf['net_cashflow'] >= 0) ? 'ovr-row-result-pos' : 'ovr-row-result-neg'; ?>">
                      <td colspan="3">Total Channel Flow (Filtered)</td>
                      <td class="ovr-num"><?= ($cf['total_in'] > 0) ? ('+&#2547;' . number_format($cf['total_in'], 2)) : '&#2547;0.00'; ?></td>
                      <td class="ovr-num"><?= ($cf['total_out'] > 0) ? ('-&#2547;' . number_format($cf['total_out'], 2)) : '&#2547;0.00'; ?></td>
                      <td class="ovr-num"><?= $fmt_tk($cf['net_cashflow'], 2); ?></td>
                      <td></td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Segment-Wise Performance Table -->
        <div class="ovr-card ovr-card-body">
          <div class="ovr-card-hdr">
            <div>
              <h3 class="ovr-card-title">Segment-Wise Business Performance</h3>
              <p class="ovr-card-sub">Includes Gross Sales, Sales Returns, Net Sales, Purchases, Purchase Returns, and Gross Profit</p>
            </div>
          </div>
          <div class="ovr-seg-scroll">
            <table class="ovr-table ovr-seg-table">
              <thead>
                <tr>
                  <th>Segment</th>
                  <th class="ovr-num">Inv.</th>
                  <th class="ovr-num">Qty</th>
                  <th class="ovr-num">Gross Sales</th>
                  <th class="ovr-num">Sales Ret.</th>
                  <th class="ovr-num">Net Sales</th>
                  <th class="ovr-num">Collected</th>
                  <th class="ovr-num">Due</th>
                  <th class="ovr-num">Net Pur.</th>
                  <th class="ovr-num">Gross Profit</th>
                  <th class="ovr-num">Stock (Cost)</th>
                  <th class="ovr-txt-center no-print">Sheet</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($report['segments'] as $seg):
                  $is_zero_seg = ((int)$seg['invoice_count'] === 0 && (float)$seg['purchase_total'] == 0 && (float)$seg['stock_qty'] == 0);
                  $is_sel_seg  = ((int)$segment_id === (int)$seg['id']);
                ?>
                  <tr class="<?= $is_zero_seg ? 'ovr-row-zero' : ''; ?> <?= $is_sel_seg ? 'ovr-row-selected' : ''; ?>">
                    <td>
                      <a href="<?= $make_url(array('segment_id' => $is_sel_seg ? '' : (int)$seg['id'])); ?>" class="ovr-seg-link">
                        <i class="fa <?= htmlspecialchars($seg['icon']); ?>"></i>
                        <span><?= htmlspecialchars($seg['segment_name']); ?></span>
                      </a>
                    </td>
                    <td class="ovr-num <?= ((int)$seg['invoice_count'] === 0) ? 'ovr-txt-muted' : ''; ?>"><?= number_format($seg['invoice_count']); ?></td>
                    <td class="ovr-num <?= ((float)$seg['total_qty'] == 0) ? 'ovr-txt-muted' : ''; ?>"><?= number_format($seg['total_qty']); ?></td>
                    <td class="ovr-num <?= ((float)$seg['total_sales'] == 0) ? 'ovr-txt-muted' : ''; ?>"><?= $fmt_tk($seg['total_sales'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['return_sales'] > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>"><?= ((float)$seg['return_sales'] > 0) ? ('-&#2547;' . number_format($seg['return_sales'], 2)) : '&#2547;0.00'; ?></td>
                    <td class="ovr-num <?= ((float)$seg['net_sales'] == 0) ? 'ovr-txt-muted' : ''; ?>" style="font-weight:500;"><?= $fmt_tk($seg['net_sales'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['total_paid'] == 0) ? 'ovr-txt-muted' : ''; ?>"><?= $fmt_tk($seg['total_paid'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['total_due'] > 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>"><?= $fmt_tk($seg['total_due'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['net_purchases'] == 0) ? 'ovr-txt-muted' : ''; ?>"><?= $fmt_tk($seg['net_purchases'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['gross_profit'] > 0) ? 'ovr-txt-pos' : (((float)$seg['gross_profit'] < 0) ? 'ovr-txt-neg' : 'ovr-txt-muted'); ?>" style="font-weight:500;"><?= $fmt_tk($seg['gross_profit'], 2); ?></td>
                    <td class="ovr-num <?= ((float)$seg['stock_qty'] == 0) ? 'ovr-txt-muted' : ''; ?>">
                      <span><?= number_format($seg['stock_qty']); ?> Pcs</span>
                      <span class="ovr-muted-note">(<?= $fmt_tk($seg['stock_cost_val'], 0); ?>)</span>
                    </td>
                    <td class="ovr-txt-center no-print">
                      <a href="<?= $base_url; ?>reports/owner_sheet?segment_id=<?= (int)$seg['id']; ?>" class="ovr-btn ovr-btn-beige ovr-btn-xs">Open</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <tr class="ovr-row-total">
                  <td>TOTAL (ALL SEGMENTS)</td>
                  <td class="ovr-num"><?= number_format($g['invoice_count']); ?></td>
                  <td class="ovr-num"><?= number_format($g['total_qty']); ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['total_sales'], 2); ?></td>
                  <td class="ovr-num"><?= ((float)$g['return_sales'] > 0) ? ('-&#2547;' . number_format($g['return_sales'], 2)) : '&#2547;0.00'; ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['net_sales'], 2); ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['total_paid'], 2); ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['total_due'], 2); ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['net_purchases'], 2); ?></td>
                  <td class="ovr-num"><?= $fmt_tk($g['gross_profit'], 2); ?></td>
                  <td class="ovr-num"><?= number_format($g['stock_qty']); ?> Pcs <span class="ovr-muted-note">(<?= $fmt_tk($g['stock_cost_val'], 0); ?>)</span></td>
                  <td class="no-print"></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Side-by-Side Sales Returns & Purchase Returns Ledger -->
        <div class="ovr-returns-grid">
          <!-- Sales Returns Card -->
          <div class="ovr-card ovr-card-body" style="margin-bottom:0;">
            <div class="ovr-card-hdr">
              <div>
                <h3 class="ovr-card-title">Sales Returns (সেলস রিটার্ন)</h3>
                <p class="ovr-card-sub">
                  <?= number_format($sr_cnt); ?> returns &middot; Value: <?= $fmt_tk($sr_tot, 2); ?> &middot; Refund Paid: <?= $fmt_tk($sr_paid, 0); ?>
                  <?php if ($sr_due > 0): ?> &middot; <span class="ovr-txt-neg">Pay-Later Due: <?= $fmt_tk($sr_due, 0); ?></span><?php endif; ?>
                </p>
              </div>
            </div>
            <div class="ovr-ret-scroll">
              <table class="ovr-table ovr-ret-table">
                <thead>
                  <tr>
                    <th>Return # / Date</th>
                    <th>Customer / Inv #</th>
                    <th>Items &amp; Reason</th>
                    <th class="ovr-num">Returned</th>
                    <th class="ovr-num">Refunded</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($report['sales_returns_list'])): ?>
                    <tr><td colspan="5" class="ovr-empty-state">No sales returns recorded in this period.</td></tr>
                  <?php else: foreach ($report['sales_returns_list'] as $sr):
                    $sr_unpaid = max(0, (float)$sr->grand_total - (float)$sr->paid_amount);
                  ?>
                    <tr>
                      <td>
                        <div style="font-weight:500;"><?= htmlspecialchars($sr->return_code); ?></div>
                        <div class="ovr-muted-note"><?= show_date($sr->return_date); ?></div>
                      </td>
                      <td>
                        <div style="font-weight:500;"><?= htmlspecialchars($sr->customer_name); ?></div>
                        <?php if (!empty($sr->sales_id)): ?>
                          <div class="ovr-muted-note"><a href="<?= $base_url; ?>pos/customer_invoices?sales_id=<?= (int)$sr->sales_id; ?>" target="_blank" class="ovr-inv-link">#<?= htmlspecialchars($sr->sales_code); ?></a></div>
                        <?php endif; ?>
                      </td>
                      <td class="ovr-ret-items">
                        <div><?= htmlspecialchars($sr->items_summary ?: '-'); ?></div>
                        <?php if (!empty($sr->return_note)): ?>
                          <div class="ovr-muted-note">Note: <?= htmlspecialchars($sr->return_note); ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="ovr-num"><?= $fmt_tk($sr->grand_total, 2); ?></td>
                      <td class="ovr-num">
                        <span class="<?= ((float)$sr->paid_amount > 0) ? 'ovr-txt-pos' : 'ovr-txt-muted'; ?>"><?= $fmt_tk($sr->paid_amount, 2); ?></span>
                        <?php if ($sr_unpaid > 0.01): ?>
                          <div class="ovr-muted-note ovr-txt-warn">Due: <?= $fmt_tk($sr_unpaid, 2); ?></div>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Purchase Returns Card -->
          <div class="ovr-card ovr-card-body" style="margin-bottom:0;">
            <div class="ovr-card-hdr">
              <div>
                <h3 class="ovr-card-title">Purchase Returns (পার্চেজ রিটার্ন)</h3>
                <p class="ovr-card-sub">
                  <?= number_format($pr_cnt); ?> returns &middot; Value: <?= $fmt_tk($pr_tot, 2); ?> &middot; Refund Received: <?= $fmt_tk($pr_rec, 0); ?>
                  <?php if ($pr_due > 0): ?> &middot; <span class="ovr-txt-neg">Receivable: <?= $fmt_tk($pr_due, 0); ?></span><?php endif; ?>
                </p>
              </div>
            </div>
            <div class="ovr-ret-scroll">
              <table class="ovr-table ovr-ret-table">
                <thead>
                  <tr>
                    <th>Return # / Date</th>
                    <th>Supplier / Pur #</th>
                    <th>Items &amp; Note</th>
                    <th class="ovr-num">Returned</th>
                    <th class="ovr-num">Received</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($report['purchase_returns_list'])): ?>
                    <tr><td colspan="5" class="ovr-empty-state">No purchase returns recorded in this period.</td></tr>
                  <?php else: foreach ($report['purchase_returns_list'] as $pr): ?>
                    <tr>
                      <td>
                        <div style="font-weight:500;"><?= htmlspecialchars($pr->return_code); ?></div>
                        <div class="ovr-muted-note"><?= show_date($pr->return_date); ?></div>
                      </td>
                      <td>
                        <div style="font-weight:500;"><?= htmlspecialchars($pr->supplier_name); ?></div>
                        <?php if (!empty($pr->purchase_code)): ?>
                          <div class="ovr-muted-note">#<?= htmlspecialchars($pr->purchase_code); ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="ovr-ret-items">
                        <div><?= htmlspecialchars($pr->items_summary ?: '-'); ?></div>
                        <?php if (!empty($pr->return_note)): ?>
                          <div class="ovr-muted-note">Note: <?= htmlspecialchars($pr->return_note); ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="ovr-num"><?= $fmt_tk($pr->grand_total, 2); ?></td>
                      <td class="ovr-num <?= ((float)$pr->paid_amount > 0) ? 'ovr-txt-pos' : 'ovr-txt-muted'; ?>"><?= $fmt_tk($pr->paid_amount, 2); ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Specific Filtered Cash / Bank / MFS Transaction Log -->
        <div class="ovr-card ovr-card-body">
          <div class="ovr-card-hdr">
            <div>
              <h3 class="ovr-card-title">Specific Channel Transactions Log (Latest 100)</h3>
              <p class="ovr-card-sub">Every individual Cash, Bkash, Nagad, Bank, Purchase, Refund &amp; Expense entry matching your filters</p>
            </div>
            <div class="ovr-search-wrap no-print">
              <i class="fa fa-search ovr-search-icon" aria-hidden="true"></i>
              <input type="text" id="txQuickSearch" class="form-control ovr-search-input" placeholder="Quick search party, ref #, account...">
            </div>
          </div>
          <div class="ovr-tx-scroll">
            <table class="ovr-table" id="ownerTxTable">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Transaction Type</th>
                  <th>Ref / Invoice #</th>
                  <th>Party / Description</th>
                  <th>Account / Channel</th>
                  <th>Method</th>
                  <th class="ovr-num">Money In (+)</th>
                  <th class="ovr-num">Money Out (-)</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($report['tx_log'])): ?>
                  <tr><td colspan="8" class="ovr-empty-state">No payment transactions found for the current filters.</td></tr>
                <?php else: foreach ($report['tx_log'] as $tx):
                  $kind_l = strtolower((string)$tx->tx_kind);
                  if ($kind_l === 'sales collection' || $kind_l === 'purchase return refund') {
                    $badge_cls = ($kind_l === 'sales collection') ? 'ovr-tx-pos' : 'ovr-tx-neutral';
                  } elseif ($kind_l === 'sales return refund' || $kind_l === 'store expense') {
                    $badge_cls = 'ovr-tx-neg';
                  } else {
                    $badge_cls = 'ovr-tx-neutral';
                  }
                ?>
                  <tr>
                    <td class="ovr-tx-date"><?= show_date($tx->tx_date); ?></td>
                    <td>
                      <span class="ovr-tx-badge <?= $badge_cls; ?>">
                        <?= htmlspecialchars($tx->tx_kind); ?>
                      </span>
                    </td>
                    <td class="ovr-tx-ref"><?= htmlspecialchars($tx->ref_code); ?></td>
                    <td>
                      <div><?= htmlspecialchars($tx->party_name); ?></div>
                      <?php if (!empty($tx->note)): ?>
                        <div class="ovr-muted-note"><?= htmlspecialchars($tx->note); ?></div>
                      <?php endif; ?>
                    </td>
                    <td><span style="font-weight:500;"><?= htmlspecialchars($tx->acc_name); ?></span></td>
                    <td><span class="ovr-method-pill"><?= htmlspecialchars($tx->pay_type); ?></span></td>
                    <td class="ovr-num <?= ($tx->dir === 'in') ? 'ovr-txt-pos' : 'ovr-txt-muted'; ?>" style="<?= ($tx->dir === 'in') ? 'font-weight:500;' : ''; ?>"><?= ($tx->dir === 'in') ? ('+&#2547;' . number_format((float)$tx->amount, 2)) : '-'; ?></td>
                    <td class="ovr-num <?= ($tx->dir === 'out') ? 'ovr-txt-neg' : 'ovr-txt-muted'; ?>" style="<?= ($tx->dir === 'out') ? 'font-weight:500;' : ''; ?>"><?= ($tx->dir === 'out') ? ('-&#2547;' . number_format((float)$tx->amount, 2)) : '-'; ?></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        </div><!-- /.ovr-container -->
      </div><!-- /.ovr-page -->
    </section>
  </div>

  <?php include"footer.php"; ?>
  <div class="control-sidebar-bg"></div>
</div>
<?php include"comman/code_js.php"; ?>
<script>
(function() {
  function syncSelectTitles() {
    $("#f_seg, #f_acc, #f_ptype").each(function() {
      var sel = this.options[this.selectedIndex];
      if (sel) { this.title = sel.text; }
    });
  }
  syncSelectTitles();
  $(document).on("change", "#f_seg, #f_acc, #f_ptype", function() {
    syncSelectTitles();
    if (this.id === "f_acc") {
      $("#inpChannelGroup").val("");
    }
    $(".ovr-page").addClass("is-loading");
    document.getElementById("ownerFilterForm").submit();
  });
  $(document).on("change", "#f_from, #f_to", function() {
    $("#inpPreset").val("custom");
    $(".ovr-page").addClass("is-loading");
    document.getElementById("ownerFilterForm").submit();
  });
  $(document).on("submit", "#ownerFilterForm", function() {
    $(".ovr-page").addClass("is-loading");
  });
  $(document).on("click", ".ovr-page a.ovr-preset-btn, .ovr-page a.ovr-ch-tile, .ovr-page a.ovr-acc-link, .ovr-page a.ovr-seg-link, .ovr-page a.ovr-chip, .ovr-page a.ovr-clear-all, .ovr-page .ovr-filter-actions a.ovr-btn", function() {
    $(".ovr-page").addClass("is-loading");
  });
})();
$(document).on("input", "#txQuickSearch", function() {
  var q = $.trim($(this).val()).toLowerCase();
  $("#ownerTxTable tbody tr").each(function() {
    var txt = $(this).text().toLowerCase();
    $(this).toggle(q === "" || txt.indexOf(q) !== -1);
  });
});
</script>
</body>
</html>
