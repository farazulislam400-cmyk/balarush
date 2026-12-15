<?php
$mode = isset($report_mode) ? $report_mode : 'purchase';
$mode_cfg = array(
  'purchase' => array(
    'lbl_1' => 'Purchase Invoices', 'sub_1' => 'Pcs Purchased', 'icon_1' => 'fa-shopping-basket',
    'lbl_2' => 'Total Purchase Amount', 'sub_2' => 'Received Purchases Value', 'card_2' => 'k-blue', 'icon_2' => 'fa-cubes',
    'lbl_3' => 'Paid Amount', 'sub_3' => 'Paid to Suppliers',
    'lbl_4' => 'Purchase Due (Payable)', 'sub_4' => 'Unpaid Balance',
  ),
  'purchase_return' => array(
    'lbl_1' => 'Return Invoices', 'sub_1' => 'Pcs Returned', 'icon_1' => 'fa-undo',
    'lbl_2' => 'Total Return Value', 'sub_2' => 'Returned Goods Value', 'card_2' => 'k-amber', 'icon_2' => 'fa-cubes',
    'lbl_3' => 'Refund Received (Paid)', 'sub_3' => 'Cash / Bank Refunded',
    'lbl_4' => 'Return Due (Receivable)', 'sub_4' => 'Receivable from Supplier',
  ),
  'sales' => array(
    'lbl_1' => 'Sales Invoices', 'sub_1' => 'Pcs Sold', 'icon_1' => 'fa-shopping-cart',
    'lbl_2' => 'Total Sales Amount', 'sub_2' => 'Final Sales Value', 'card_2' => 'k-blue', 'icon_2' => 'fa-line-chart',
    'lbl_3' => 'Collected (Paid)', 'sub_3' => 'Received from Customers',
    'lbl_4' => 'Sales Due (Receivable)', 'sub_4' => 'Unpaid Customer Balance',
  ),
  'sales_return' => array(
    'lbl_1' => 'Return Invoices', 'sub_1' => 'Pcs Returned', 'icon_1' => 'fa-undo',
    'lbl_2' => 'Total Return Value', 'sub_2' => 'Returned Sales Value', 'card_2' => 'k-amber', 'icon_2' => 'fa-cubes',
    'lbl_3' => 'Refund Paid', 'sub_3' => 'Cash / Bank Refunded',
    'lbl_4' => 'Return Due (Payable)', 'sub_4' => 'Payable to Customer',
  ),
);
$mc = isset($mode_cfg[$mode]) ? $mode_cfg[$mode] : $mode_cfg['purchase'];
$cur_sym = trim($CI->currency('', true));
$preset_dates = array(
  'all'        => array('label' => 'All Time',     'from' => show_date(date('01-01-2020')), 'to' => show_date(date('d-m-Y'))),
  'today'      => array('label' => 'Today',        'from' => show_date(date('d-m-Y')),      'to' => show_date(date('d-m-Y'))),
  '7days'      => array('label' => 'Last 7 Days',  'from' => show_date(date('d-m-Y', strtotime('-6 days'))), 'to' => show_date(date('d-m-Y'))),
  'this_month' => array('label' => 'This Month',   'from' => show_date(date('01-m-Y')),     'to' => show_date(date('t-m-Y'))),
  'last_month' => array('label' => 'Last Month',   'from' => show_date(date('01-m-Y', strtotime('first day of last month'))), 'to' => show_date(date('t-m-Y', strtotime('last day of last month')))),
  'this_year'  => array('label' => 'This Year',    'from' => show_date(date('01-01-Y')),     'to' => show_date(date('31-12-Y'))),
);
?>
<style>
  .pur-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
  }
  .pur-kpi-card {
    background: #fff;
    border-radius: 6px;
    padding: 14px 16px;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    border-left: 4px solid #06296e;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .pur-kpi-card.k-amber { border-left-color: #d97706; }
  .pur-kpi-card.k-blue  { border-left-color: #0284c7; }
  .pur-kpi-card.k-green { border-left-color: #00a65a; }
  .pur-kpi-card.k-red   { border-left-color: #dd4b39; }
  .pur-kpi-lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
  }
  .pur-kpi-val {
    font-size: 22px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }
  .pur-kpi-sub {
    font-size: 12px;
    color: #475569;
    margin-top: 3px;
  }
  .pur-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    background: #f1f5f9;
    color: #06296e;
  }
  .pur-kpi-card.k-amber .pur-kpi-icon { background: #fef3c7; color: #b45309; }
  .pur-kpi-card.k-blue  .pur-kpi-icon { background: #e0f2fe; color: #0369a1; }
  .pur-kpi-card.k-green .pur-kpi-icon { background: #dcfce7; color: #15803d; }
  .pur-kpi-card.k-red   .pur-kpi-icon { background: #fee2e2; color: #b91c1c; }

  .pur-preset-bar { display: flex; flex-wrap: wrap; gap: 5px; }
  .pur-preset-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    padding: 3px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .pur-preset-btn:hover { background: #f1f5f9; }
  .pur-preset-btn.active {
    background: #06296e;
    border-color: #06296e;
    color: #fff;
  }
  @media (max-width: 1100px) {
    .pur-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 600px) {
    .pur-kpi-grid { grid-template-columns: 1fr; }
  }
</style>

<div class="pur-kpi-grid">
  <div class="pur-kpi-card">
    <div>
      <div class="pur-kpi-lbl"><?= $mc['lbl_1']; ?></div>
      <div class="pur-kpi-val" id="kpi_invoices">0</div>
      <div class="pur-kpi-sub"><b id="kpi_qty">0</b> <?= $mc['sub_1']; ?></div>
    </div>
    <div class="pur-kpi-icon"><i class="fa <?= $mc['icon_1']; ?>"></i></div>
  </div>

  <div class="pur-kpi-card <?= $mc['card_2']; ?>">
    <div>
      <div class="pur-kpi-lbl"><?= $mc['lbl_2']; ?></div>
      <div class="pur-kpi-val"><?= $cur_sym; ?> <span id="kpi_total">0</span></div>
      <div class="pur-kpi-sub"><?= $mc['sub_2']; ?></div>
    </div>
    <div class="pur-kpi-icon"><i class="fa <?= $mc['icon_2']; ?>"></i></div>
  </div>

  <div class="pur-kpi-card k-green">
    <div>
      <div class="pur-kpi-lbl"><?= $mc['lbl_3']; ?></div>
      <div class="pur-kpi-val" style="color:#00a65a;"><?= $cur_sym; ?> <span id="kpi_paid">0</span></div>
      <div class="pur-kpi-sub"><?= $mc['sub_3']; ?></div>
    </div>
    <div class="pur-kpi-icon"><i class="fa fa-check-circle"></i></div>
  </div>

  <div class="pur-kpi-card k-red">
    <div>
      <div class="pur-kpi-lbl"><?= $mc['lbl_4']; ?></div>
      <div class="pur-kpi-val" style="color:#dd4b39;"><?= $cur_sym; ?> <span id="kpi_due">0</span></div>
      <div class="pur-kpi-sub"><?= $mc['sub_4']; ?></div>
    </div>
    <div class="pur-kpi-icon"><i class="fa fa-exclamation-circle"></i></div>
  </div>
</div>
<?php
// Expose presets for the filter box header
$GLOBALS['__pur_preset_dates'] = $preset_dates;
?>
