<!DOCTYPE html>
<html>
<head>
<!-- TABLES CSS CODE -->
<?php include"comman/code_css.php"; ?>
<style>
  .sheet-hdr-banner {
    background: #06296e;
    color: #fff;
    padding: 8px 14px;
    font-weight: 700;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .sheet-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    background: #fff;
  }
  .sheet-table th, .sheet-table td {
    border: 1px solid #cbd5e1;
    padding: 5px 7px;
    vertical-align: middle;
  }
  .sheet-table th {
    background: #eef2f7;
    color: #1e293b;
    font-weight: 700;
    text-align: center;
    white-space: nowrap;
  }
  .sheet-table td.num, .sheet-table th.num {
    text-align: right;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .sheet-table td.ctr {
    text-align: center;
    font-variant-numeric: tabular-nums;
  }
  .sheet-table tr.total-row td, .sheet-table tr.total-row th {
    background: #e2e8f0 !important;
    font-weight: 700;
    color: #0f172a;
    border-top: 2px solid #475569;
  }
  .sheet-section-title {
    background: #334155;
    color: #fff;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .seg-switch-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .seg-pill {
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 3px;
    border: 1px solid #d2d6de;
    background: #f8fafc;
    color: #222d32;
    text-decoration: none;
  }
  .seg-pill.active {
    background: #06296e;
    border-color: #06296e;
    color: #fff;
  }
  @media print {
    @page { size: landscape; margin: 8mm; }
    .no-print { display: none !important; }
    .content-wrapper { margin-left: 0 !important; padding-top: 0 !important; background: #fff !important; }
    body { background: #fff !important; }
    .box { border: none !important; box-shadow: none !important; margin-bottom: 10px !important; }
    .sheet-table { font-size: 10.5px !important; }
    .sheet-table th, .sheet-table td { padding: 3px 5px !important; border: 1px solid #444 !important; }
    .sheet-hdr-banner { background: #06296e !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sheet-section-title { background: #334155 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include"sidebar.php"; ?>

  <div class="content-wrapper">
    <section class="content-header no-print">
      <h1>
        <i class="fa fa-file-text-o text-primary"></i> <?= htmlspecialchars($segment_name); ?> &mdash; Owner Monthly Sheet
        <small>Sales, Collections, Bank, Commission, Due &amp; Stock Summary</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="<?= $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="<?= $base_url; ?>reports/overall_report">Owner Overall Report</a></li>
        <li class="active"><?= htmlspecialchars($segment_name); ?> Sheet</li>
      </ol>
    </section>

    <section class="content">
      <!-- Filter Box -->
      <div class="box box-primary no-print">
        <div class="box-header with-border">
          <h3 class="box-title"><i class="fa fa-sliders"></i> Segment &amp; Month Selection</h3>
          <div class="box-tools pull-right seg-switch-pills">
            <?php foreach ($all_segments as $sg): ?>
              <a href="?segment_id=<?= (int)$sg->id; ?>&month=<?= urlencode($month); ?>"
                 class="seg-pill <?= ((int)$sg->id === (int)$segment_id) ? 'active' : ''; ?>">
                <?= htmlspecialchars($sg->segment_name); ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="box-body">
          <form method="get" action="" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <input type="hidden" name="segment_id" value="<?= (int)$segment_id; ?>">
            <div>
              <label style="display:block;font-size:12px;">Select Month</label>
              <input type="month" name="month" class="form-control input-sm" value="<?= htmlspecialchars($month); ?>">
            </div>
            <div>
              <label style="display:block;font-size:12px;">Or Custom From</label>
              <input type="date" id="custom_from" name="from_date" class="form-control input-sm" value="<?= htmlspecialchars($from_date); ?>" onchange="document.querySelector('input[name=month]').value='';">
            </div>
            <div>
              <label style="display:block;font-size:12px;">Custom To</label>
              <input type="date" id="custom_to" name="to_date" class="form-control input-sm" value="<?= htmlspecialchars($to_date); ?>" onchange="document.querySelector('input[name=month]').value='';">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Load Sheet</button>
            <a href="?segment_id=<?= (int)$segment_id; ?>&month=<?= date('Y-m', strtotime('first day of last month')); ?>" class="btn btn-default btn-sm">Last Month</a>
            <div style="margin-left:auto;display:flex;gap:6px;">
              <a href="?<?= http_build_query(array_merge($_GET, ['segment_id' => $segment_id, 'from_date' => $from_date, 'to_date' => $to_date, 'export' => 'excel'])); ?>" class="btn btn-success btn-sm">
                <i class="fa fa-file-excel-o"></i> Export Excel
              </a>
              <button type="button" onclick="window.print()" class="btn btn-info btn-sm">
                <i class="fa fa-print"></i> Print Sheet
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Printable Executive Sheet -->
      <div class="box" style="border-top:none;">
        <div class="sheet-hdr-banner">
          <span><?= htmlspecialchars($segment_name); ?> &mdash; Monthly Sales, Bank &amp; Stock Statement</span>
          <span>Period: <?= date('d M Y', strtotime($from_date)); ?> to <?= date('d M Y', strtotime($to_date)); ?></span>
        </div>

        <div class="box-body" style="padding:10px;">
          <!-- SECTION 1: Main Sales, Qty/Sizes, Paid, Due, Cash, Bank, Commission Table -->
          <div class="table-responsive" style="margin-bottom:16px;">
            <table class="sheet-table">
              <thead>
                <tr>
                  <th>Invoice No.</th>
                  <th>Sales Date</th>
                  <th style="text-align:left;">Customer Name</th>
                  <?php if ((int)$segment_id === 1): ?>
                    <th>48</th>
                    <th>54</th>
                    <th>60</th>
                    <th>SP</th>
                  <?php else: ?>
                    <th style="text-align:left;">Items / Model</th>
                    <th>Qty</th>
                  <?php endif; ?>
                  <th>Paid</th>
                  <th>Due</th>
                  <th>Cash</th>
                  <th>Bank</th>
                  <th>Amount</th>
                  <th>Commission</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $tot_48 = 0; $tot_54 = 0; $tot_60 = 0; $tot_sp = 0; $tot_qty_all = 0;
                $tot_paid = 0; $tot_due = 0; $tot_cash = 0; $tot_bank = 0; $tot_comm = 0;
                $invoices = $sheet['invoices'];
                if (empty($invoices)):
                ?>
                  <tr>
                    <td colspan="<?= ((int)$segment_id === 1) ? 13 : 11; ?>" class="text-center text-muted" style="padding:20px;">
                      No <?= htmlspecialchars($segment_name); ?> invoices found for this period.
                    </td>
                  </tr>
                <?php else: foreach ($invoices as $inv):
                  $tot_48 += $inv->qty_48;
                  $tot_54 += $inv->qty_54;
                  $tot_60 += $inv->qty_60;
                  $tot_sp += $inv->qty_sp;
                  $tot_qty_all += $inv->total_qty;
                  $tot_paid += (float)$inv->paid_amount;
                  $tot_due  += (float)$inv->due_amount;
                  $tot_cash += (float)$inv->cash_amount;
                  $tot_bank += (float)$inv->bank_amount;
                  $tot_comm += (float)$inv->commission_amt;
                ?>
                  <tr>
                    <td>
                      <a href="<?= $base_url; ?>sales/invoice/<?= (int)$inv->sales_id; ?>" target="_blank" style="font-weight:600;">
                        <?= htmlspecialchars($inv->sales_code); ?>
                      </a>
                    </td>
                    <td class="ctr"><?= date('j/n/Y', strtotime($inv->sales_date)); ?></td>
                    <td><?= htmlspecialchars($inv->customer_name); ?></td>
                    <?php if ((int)$segment_id === 1): ?>
                      <td class="ctr"><?= $inv->qty_48 > 0 ? rtrim(rtrim(number_format($inv->qty_48, 2, '.', ''), '0'), '.') : ''; ?></td>
                      <td class="ctr"><?= $inv->qty_54 > 0 ? rtrim(rtrim(number_format($inv->qty_54, 2, '.', ''), '0'), '.') : ''; ?></td>
                      <td class="ctr"><?= $inv->qty_60 > 0 ? rtrim(rtrim(number_format($inv->qty_60, 2, '.', ''), '0'), '.') : ''; ?></td>
                      <td class="ctr"><?= $inv->qty_sp > 0 ? rtrim(rtrim(number_format($inv->qty_sp, 2, '.', ''), '0'), '.') : ''; ?></td>
                    <?php else: ?>
                      <td style="max-width:240px;white-space:normal;font-size:11px;"><?= htmlspecialchars($inv->items_summary); ?></td>
                      <td class="ctr"><strong><?= rtrim(rtrim(number_format($inv->total_qty, 2, '.', ''), '0'), '.'); ?></strong></td>
                    <?php endif; ?>
                    <td class="num"><?= $inv->paid_amount > 0 ? number_format((float)$inv->paid_amount, 0) : ''; ?></td>
                    <td class="num" style="color:<?= $inv->due_amount > 0 ? '#c0392b' : 'inherit'; ?>;"><?= $inv->due_amount > 0 ? number_format((float)$inv->due_amount, 0) : ''; ?></td>
                    <td class="num"><?= $inv->cash_amount > 0 ? number_format((float)$inv->cash_amount, 0) : ''; ?></td>
                    <td class="ctr" style="font-size:11px;"><?= htmlspecialchars($inv->bank_names); ?></td>
                    <td class="num"><?= $inv->bank_amount > 0 ? number_format((float)$inv->bank_amount, 0) : ''; ?></td>
                    <td class="num" title="<?= htmlspecialchars(trim($inv->commission_note . ' ' . $inv->payment_notes)); ?>">
                      <?= $inv->commission_amt > 0 ? number_format((float)$inv->commission_amt, 0) : ''; ?>
                      <?php if (!empty($inv->commission_note)): ?>
                        <small style="display:block;font-size:10px;color:#64748b;"><?= htmlspecialchars($inv->commission_note); ?></small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
              <tfoot>
                <tr class="total-row">
                  <td colspan="3" class="num">TOTAL</td>
                  <?php if ((int)$segment_id === 1): ?>
                    <td class="ctr"><?= number_format($tot_48, 0); ?></td>
                    <td class="ctr"><?= number_format($tot_54, 0); ?></td>
                    <td class="ctr"><?= number_format($tot_60, 0); ?></td>
                    <td class="ctr"><?= number_format($tot_sp, 0); ?></td>
                  <?php else: ?>
                    <td></td>
                    <td class="ctr"><?= number_format($tot_qty_all, 0); ?></td>
                  <?php endif; ?>
                  <td class="num"><?= number_format($tot_paid, 0); ?></td>
                  <td class="num"><?= number_format($tot_due, 0); ?></td>
                  <td class="num"><?= number_format($tot_cash, 0); ?></td>
                  <td></td>
                  <td class="num"><?= number_format($tot_bank, 0); ?></td>
                  <td class="num"><?= number_format($tot_comm, 0); ?></td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- BOTTOM SECTION: Left = Due & Collection | Right = Stock Summary + Opening Due -->
          <div class="row">
            <!-- Section 2: Customer Due & Collection -->
            <div class="col-md-6" style="margin-bottom:15px;">
              <div class="sheet-section-title">
                Customer Due &amp; Collection (As of <?= date('d.m.y', strtotime($to_date)); ?>)
              </div>
              <table class="sheet-table">
                <thead>
                  <tr>
                    <th style="text-align:left;">Customer Name</th>
                    <th class="num">Due (<?= date('d.m.y', strtotime($to_date)); ?>)</th>
                    <th class="num">Due Collection</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $sum_due_left = 0; $sum_col_left = 0;
                  if (empty($sheet['due_rows'])):
                  ?>
                    <tr><td colspan="3" class="text-center text-muted">No due balances in this segment.</td></tr>
                  <?php else: foreach ($sheet['due_rows'] as $dr):
                    $sum_due_left += (float)$dr->due_amount;
                    $sum_col_left += (float)$dr->due_collection;
                  ?>
                    <tr>
                      <td><?= htmlspecialchars($dr->customer_name); ?></td>
                      <td class="num"><?= $dr->due_amount > 0 ? number_format((float)$dr->due_amount, 0) : ''; ?></td>
                      <td class="num" style="color:#008d4c;font-weight:600;"><?= $dr->due_collection > 0 ? number_format((float)$dr->due_collection, 0) : ''; ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
                <tfoot>
                  <tr class="total-row">
                    <td>DUE TOTAL =</td>
                    <td class="num"><?= number_format($sum_due_left, 0); ?></td>
                    <td class="num"><?= number_format($sum_col_left, 0); ?></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Right Side: Stock Summary + Opening Due List -->
            <div class="col-md-6">
              <!-- Section 3: Segment Stock Summary -->
              <div style="margin-bottom:15px;">
                <div class="sheet-section-title">
                  <?= htmlspecialchars($segment_name); ?> Stock Summary (<?= date('d.m.y', strtotime($to_date)); ?>)
                </div>
                <table class="sheet-table">
                  <thead>
                    <tr>
                      <th style="text-align:left;">Model / Group</th>
                      <th class="num">Old Stock</th>
                      <th class="num">Add</th>
                      <th class="num">Sold</th>
                      <th class="num">Current Stock</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($sheet['stock_rows'])): ?>
                      <tr><td colspan="5" class="text-center text-muted">No stock data for this segment.</td></tr>
                    <?php else: foreach ($sheet['stock_rows'] as $sr): ?>
                      <tr>
                        <td><strong><?= htmlspecialchars($sr->stock_group); ?></strong></td>
                        <td class="num"><?= number_format((float)$sr->old_stock, 0); ?></td>
                        <td class="num" style="color:#008d4c;"><?= $sr->added_qty != 0 ? number_format((float)$sr->added_qty, 0) : ''; ?></td>
                        <td class="num" style="color:#c0392b;"><?= $sr->sold_qty != 0 ? number_format((float)$sr->sold_qty, 0) : ''; ?></td>
                        <td class="num"><strong><?= number_format((float)$sr->end_stock, 0); ?></strong></td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>

              <!-- Section 4: Prior / Opening Balance Due -->
              <div>
                <div class="sheet-section-title">
                  Opening / Prior Balance Due (Before Software)
                </div>
                <table class="sheet-table">
                  <thead>
                    <tr>
                      <th style="text-align:left;">Name</th>
                      <th style="text-align:left;">Location</th>
                      <th class="num">Opening</th>
                      <th class="num">Paid</th>
                      <th class="num">Remaining Due</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $tot_init = 0; $tot_op_paid = 0; $tot_open = 0;
                    if (empty($sheet['opening_due_rows'])):
                    ?>
                      <tr><td colspan="5" class="text-center text-muted">No prior opening due balances.</td></tr>
                    <?php else: foreach ($sheet['opening_due_rows'] as $odr):
                      $tot_init += (float)$odr->initial_opening;
                      $tot_op_paid += (float)$odr->opening_paid;
                      $tot_open += (float)$odr->opening_due;
                    ?>
                      <tr>
                        <td><?= htmlspecialchars($odr->customer_name); ?></td>
                        <td><?= htmlspecialchars($odr->location); ?></td>
                        <td class="num"><?= number_format((float)$odr->initial_opening, 0); ?></td>
                        <td class="num" style="color:#008d4c;"><?= $odr->opening_paid > 0 ? number_format((float)$odr->opening_paid, 0) : ''; ?></td>
                        <td class="num"><strong><?= number_format((float)$odr->opening_due, 0); ?></strong></td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                  <tfoot>
                    <tr class="total-row">
                      <td colspan="2" class="num">TOTAL =</td>
                      <td class="num"><?= number_format($tot_init, 0); ?></td>
                      <td class="num" style="color:#008d4c;"><?= number_format($tot_op_paid, 0); ?></td>
                      <td class="num"><?= number_format($tot_open, 0); ?></td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include"footer.php"; ?>
  <div class="control-sidebar-bg"></div>
</div>
<?php include"comman/code_js.php"; ?>
</body>
</html>
