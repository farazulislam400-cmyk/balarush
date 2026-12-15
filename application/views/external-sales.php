<!DOCTYPE html>
<html>
   <head>
      <?php include"comman/code_css.php"; ?>
      <style>
         .es-kpi-card { border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.12); margin-bottom: 16px; }
         .es-kpi-card .inner { padding: 12px 15px; }
         .es-kpi-card h3 { font-size: 22px; font-weight: 700; margin: 0 0 4px 0; }
         .es-kpi-card p { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; margin: 0 0 3px 0; }
         .es-kpi-sub { font-size: 12px; opacity: 0.92; display: block; }
         .table td { vertical-align: middle !important; }
      </style>
   </head>
   <body class="hold-transition skin-blue sidebar-mini fixed">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>

         <div class="content-wrapper">
            <section class="content-header">
               <h1>
                  <?= $page_title; ?>
                  <small>Own Warehouse Stock Unchanged</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>items"><?= $this->lang->line('items'); ?></a></li>
                  <li class="active">Outside Sales</li>
               </ol>
            </section>

            <section class="content">
               <input type="hidden" id="base_url" value="<?php echo $base_url; ?>">

               <!-- ROW 1: OUTSIDE SALES & EFFECTIVE COST OVERVIEW -->
               <div class="row">
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-aqua es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_qty"><?= $metrics['qty']; ?></h3>
                           <p>Total Outside Qty Sold</p>
                           <span class="es-kpi-sub" id="kpi_qty_sub"><?= (int)$metrics['total_items']; ?> Item(s) &bull; <?= (int)$metrics['total_invoices']; ?> Bill(s)</span>
                        </div>
                        <div class="icon"><i class="fa fa-cubes"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-green es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_sale"><?= $metrics['sale']; ?></h3>
                           <p>Total Sale Revenue</p>
                           <span class="es-kpi-sub" id="kpi_profit_sub">Est. Profit: <?= $metrics['profit']; ?></span>
                        </div>
                        <div class="icon"><i class="fa fa-money"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-yellow es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_cost"><?= $metrics['cost']; ?></h3>
                           <p>Total Buying Cost</p>
                           <span class="es-kpi-sub" id="kpi_cost_sub">Custom: <?= (int)$metrics['custom_cost_cnt']; ?> | Default Item: <?= (int)$metrics['default_cost_cnt']; ?></span>
                        </div>
                        <div class="icon"><i class="fa fa-shopping-bag"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-purple es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_profit"><?= $metrics['profit']; ?></h3>
                           <p>Estimated Net Profit</p>
                           <span class="es-kpi-sub" id="kpi_total_entries_sub">Total Outside Entries: <?= (int)$metrics['total_rows']; ?></span>
                        </div>
                        <div class="icon"><i class="fa fa-line-chart"></i></div>
                     </div>
                  </div>
               </div>

               <!-- ROW 2: DEDICATED SHOP SETTLEMENT CARDS (PAID VS UNPAID COUNTS & AMOUNTS) -->
               <div class="row">
                  <div class="col-md-4 col-sm-6 col-xs-12">
                     <div class="small-box bg-teal es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_shop_paid"><?= $metrics['shop_paid']; ?></h3>
                           <p>Paid to Outside Shops</p>
                           <span class="es-kpi-sub" id="kpi_shop_paid_sub">Paid to <?= (int)$metrics['paid_shops_cnt']; ?> Shop(s) &bull; <?= (int)$metrics['paid_entries']; ?> Settled Entry(ies)</span>
                        </div>
                        <div class="icon"><i class="fa fa-check-circle"></i></div>
                        <a href="javascript:void(0)" class="small-box-footer quick-shop-filter" data-shop-status="Paid">View Paid Entries <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>
                  <div class="col-md-4 col-sm-6 col-xs-12">
                     <div class="small-box bg-red es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_shop_due"><?= $metrics['shop_due']; ?></h3>
                           <p>Unpaid / Due to Outside Shops</p>
                           <span class="es-kpi-sub" id="kpi_shop_due_sub">Due to <?= (int)$metrics['due_shops_cnt']; ?> Shop(s) &bull; <?= (int)$metrics['due_entries']; ?> Unpaid Entry(ies)</span>
                        </div>
                        <div class="icon"><i class="fa fa-exclamation-circle"></i></div>
                        <a href="javascript:void(0)" class="small-box-footer quick-shop-filter" data-shop-status="Unpaid">View Unpaid Entries <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>
                  <div class="col-md-4 col-sm-12 col-xs-12">
                     <div class="small-box bg-navy es-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_settlement_ratio"><?= (int)$metrics['paid_entries']; ?> Paid / <?= (int)$metrics['due_entries']; ?> Due</h3>
                           <p>Shop Settlement Status Count</p>
                           <span class="es-kpi-sub" id="kpi_settlement_sub">Distinct Shops/Bills: <?= (int)$metrics['total_shops']; ?> | Partial: <?= (int)$metrics['partial_entries']; ?></span>
                        </div>
                        <div class="icon"><i class="fa fa-users"></i></div>
                        <a href="javascript:void(0)" class="small-box-footer quick-shop-filter" data-shop-status="">Show All Records <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>
               </div>

               <!-- FILTER BOX -->
               <div class="box box-info">
                  <div class="box-header with-border">
                     <h3 class="box-title"><i class="fa fa-filter"></i> Filter Outside Sales</h3>
                     <div class="box-tools pull-right">
                        <a href="javascript:void(0)" id="btn_export_ext_csv" class="btn btn-sm btn-success btn-flat"><i class="fa fa-download"></i> Export CSV</a>
                        <a href="<?php echo $base_url; ?>pos" class="btn btn-sm btn-primary btn-flat" style="margin-left:5px;"><i class="fa fa-shopping-cart"></i> Go to POS</a>
                     </div>
                  </div>
                  <div class="box-body">
                     <div class="row">
                        <div class="col-md-2">
                           <label>From Date</label>
                           <input type="text" id="filter_from_date" class="form-control datepicker" placeholder="DD-MM-YYYY">
                        </div>
                        <div class="col-md-2">
                           <label>To Date</label>
                           <input type="text" id="filter_to_date" class="form-control datepicker" placeholder="DD-MM-YYYY">
                        </div>
                        <div class="col-md-2">
                           <label>Customer</label>
                           <select id="filter_customer_id" class="form-control select2" style="width:100%;">
                              <option value="">All Customers</option>
                              <?php foreach ($customers_list as $cl): ?>
                                 <option value="<?= (int)$cl->cid; ?>"><?= html_escape($cl->cname); ?></option>
                              <?php endforeach; ?>
                           </select>
                        </div>
                        <div class="col-md-2">
                           <label>Product</label>
                           <select id="filter_item_id" class="form-control select2" style="width:100%;">
                              <option value="">All Products</option>
                              <?php foreach ($items_list as $il): ?>
                                 <option value="<?= (int)$il->item_id; ?>"><?= html_escape($il->iname); ?></option>
                              <?php endforeach; ?>
                           </select>
                        </div>
                        <div class="col-md-2">
                           <label>Customer Payment</label>
                           <select id="filter_payment_status" class="form-control">
                              <option value="">All Status</option>
                              <option value="Paid">Paid</option>
                              <option value="Partial">Partial</option>
                              <option value="Unpaid">Unpaid (Due)</option>
                           </select>
                        </div>
                        <div class="col-md-2">
                           <label>Shop Settlement</label>
                           <select id="filter_shop_status" class="form-control">
                              <option value="">All Settlement</option>
                              <option value="Unpaid">Due to Shop</option>
                              <option value="Partial">Partial Paid</option>
                              <option value="Paid">Paid to Shop</option>
                           </select>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- TABS: LOG + ITEM-CUSTOMER SUMMARY -->
               <div class="nav-tabs-custom">
                  <ul class="nav nav-tabs">
                     <li class="active"><a href="#tab_detailed_log" data-toggle="tab"><i class="fa fa-list"></i> Sales &amp; Shop Settlement Log</a></li>
                     <li><a href="#tab_item_summary" data-toggle="tab"><i class="fa fa-cubes"></i> Item &amp; Customer Breakdown</a></li>
                  </ul>
                  <div class="tab-content">
                     <div class="tab-pane active table-responsive" id="tab_detailed_log">
                        <table id="tbl_ext_sales" class="table table-bordered table-striped custom_hover" style="width:100%;">
                           <thead class="bg-gray">
                              <tr>
                                 <th width="3%">#</th>
                                 <th width="10%">Date &amp; Invoice</th>
                                 <th width="12%">Customer</th>
                                 <th width="16%">Product &amp; Own Stock</th>
                                 <th width="5%" class="text-center">Qty</th>
                                 <th width="9%">Sale Total</th>
                                 <th width="9%">Buying Cost</th>
                                 <th width="7%">Profit</th>
                                 <th width="9%">Outside Shop</th>
                                 <th width="7%">Customer Pay</th>
                                 <th width="8%">Shop Settlement</th>
                                 <th width="5%" class="text-center">Action</th>
                              </tr>
                           </thead>
                           <tbody></tbody>
                        </table>
                     </div>

                     <div class="tab-pane table-responsive" id="tab_item_summary">
                        <table id="tbl_ext_summary" class="table table-bordered table-striped" style="width:100%;">
                           <thead class="bg-gray">
                              <tr>
                                 <th width="4%">#</th>
                                 <th width="22%">Product Name &amp; Code</th>
                                 <th width="9%" class="text-center">Total Qty</th>
                                 <th width="13%">Customers &amp; Bills</th>
                                 <th width="14%">Sale / Cost Total</th>
                                 <th width="38%">Customer &amp; Shop Settlement Breakdown</th>
                              </tr>
                           </thead>
                           <tbody></tbody>
                        </table>
                     </div>
                  </div>
               </div>
            </section>
         </div>

         <!-- Admin Shop Settlement Update Modal -->
         <div class="modal fade" id="extSettlementModal" tabindex="-1" role="dialog" aria-labelledby="extSettlementModalLabel">
            <div class="modal-dialog" role="document">
               <div class="modal-content">
                  <div class="modal-header" style="background:#3c8dbc; color:#fff;">
                     <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
                     <h4 class="modal-title" id="extSettlementModalLabel"><i class="fa fa-check-square-o"></i> Update Outside Shop Settlement</h4>
                  </div>
                  <form id="extSettlementForm">
                     <input type="hidden" name="id" id="settle_id">
                     <input type="hidden" id="settle_qty" value="1">
                     <input type="hidden" id="settle_default_unit_cost" value="0">
                     <div class="modal-body">
                        <div class="callout callout-info" style="margin-bottom:14px; padding:10px 14px;">
                           <div><strong>Invoice:</strong> <span id="settle_lbl_invoice"></span> | <strong>Qty:</strong> <span id="settle_lbl_qty"></span> | <strong>Sale Total:</strong> <span id="settle_lbl_sale"></span></div>
                           <div><strong>Product:</strong> <span id="settle_lbl_item"></span></div>
                        </div>
                        <div class="form-group">
                           <label for="settle_source">Outside Shop / Supplier Name</label>
                           <input type="text" class="form-control" id="settle_source" name="external_source" placeholder="Enter outside shop or vendor name">
                        </div>
                        <div class="row">
                           <div class="col-sm-6">
                              <div class="form-group">
                                 <label for="settle_unit_cost">Custom Unit Buying Cost (Optional)</label>
                                 <input type="number" step="0.01" min="0" class="form-control" id="settle_unit_cost" name="unit_external_cost" placeholder="Leave blank for item default cost">
                                 <small class="text-muted">Item Default Cost: <b id="settle_default_cost_lbl">0.00</b> | Effective Total: <strong id="settle_total_cost_preview">0.00</strong></small>
                              </div>
                           </div>
                           <div class="col-sm-6">
                              <div class="form-group">
                                 <label for="settle_status">Shop Payment Status</label>
                                 <select class="form-control" id="settle_status" name="supplier_payment_status">
                                    <option value="Unpaid">Due to Shop (Unpaid)</option>
                                    <option value="Partial">Partial Paid</option>
                                    <option value="Paid">Paid to Shop (Settled)</option>
                                 </select>
                              </div>
                           </div>
                        </div>
                        <div class="row">
                           <div class="col-sm-6">
                              <div class="form-group">
                                 <label for="settle_paid_amount">Amount Paid to Shop</label>
                                 <input type="number" step="0.01" min="0" class="form-control" id="settle_paid_amount" name="supplier_paid_amount" value="0">
                              </div>
                           </div>
                           <div class="col-sm-6">
                              <div class="form-group">
                                 <label for="settle_paid_date">Payment Date</label>
                                 <input type="text" class="form-control datepicker" id="settle_paid_date" name="supplier_paid_date" placeholder="DD-MM-YYYY">
                              </div>
                           </div>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                           <label for="settle_note">Settlement Note (Optional)</label>
                           <input type="text" class="form-control" id="settle_note" name="supplier_payment_note" placeholder="e.g. Paid cash to supplier / Bkash ref / Remaining due">
                        </div>
                     </div>
                     <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="submit" id="btn_save_settlement" class="btn btn-primary"><i class="fa fa-save"></i> Save Settlement</button>
                     </div>
                  </form>
               </div>
            </div>
         </div>

         <!-- Memo Viewer Modal -->
         <div class="modal fade" id="memoViewModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
               <div class="modal-content">
                  <div class="modal-header" style="background:#3c8dbc; color:#fff;">
                     <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
                     <h4 class="modal-title"><i class="fa fa-file-text-o"></i> Sales Invoice Memo</h4>
                  </div>
                  <div class="modal-body" id="memoViewBody" style="max-height:70vh; overflow-y:auto;"></div>
                  <div class="modal-footer">
                     <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                  </div>
               </div>
            </div>
         </div>

         <?php include"footer.php"; ?>
      </div>

      <?php include"comman/code_js.php"; ?>
      <script type="text/javascript">
      var tblLog, tblSummary;

      function getFilterParams(d) {
        d.from_date = $('#filter_from_date').val();
        d.to_date = $('#filter_to_date').val();
        d.customer_id = $('#filter_customer_id').val();
        d.item_id = $('#filter_item_id').val();
        d.payment_status = $('#filter_payment_status').val();
        d.supplier_payment_status = $('#filter_shop_status').val();
        d['<?= $this->security->get_csrf_token_name(); ?>'] = '<?= $this->security->get_csrf_hash(); ?>';
      }

      function applyDashboardMetrics(m) {
        if (!m) return;
        $('#kpi_qty').text(m.qty);
        $('#kpi_qty_sub').text((m.total_items || 0) + ' Item(s) \u2022 ' + (m.total_invoices || 0) + ' Bill(s)');
        $('#kpi_sale').text(m.sale);
        $('#kpi_profit_sub').text('Est. Profit: ' + m.profit);
        $('#kpi_cost').text(m.cost);
        $('#kpi_cost_sub').text('Custom: ' + (m.custom_cost_cnt || 0) + ' | Default Item: ' + (m.default_cost_cnt || 0));
        $('#kpi_profit').text(m.profit);
        $('#kpi_total_entries_sub').text('Total Outside Entries: ' + (m.total_rows || 0));

        $('#kpi_shop_paid').text(m.shop_paid);
        $('#kpi_shop_paid_sub').text('Paid to ' + (m.paid_shops_cnt || 0) + ' Shop(s) \u2022 ' + (m.paid_entries || 0) + ' Settled Entry(ies)');
        $('#kpi_shop_due').text(m.shop_due);
        $('#kpi_shop_due_sub').text('Due to ' + (m.due_shops_cnt || 0) + ' Shop(s) \u2022 ' + (m.due_entries || 0) + ' Unpaid Entry(ies)');
        $('#kpi_settlement_ratio').text((m.paid_entries || 0) + ' Paid / ' + (m.due_entries || 0) + ' Due');
        $('#kpi_settlement_sub').text('Distinct Shops/Bills: ' + (m.total_shops || 0) + ' | Partial: ' + (m.partial_entries || 0));
      }

      function refreshCostPreview() {
        var q = parseFloat($('#settle_qty').val()) || 1;
        var raw = $.trim($('#settle_unit_cost').val());
        var defCost = parseFloat($('#settle_default_unit_cost').val()) || 0;
        var uc = (raw !== '' && !isNaN(parseFloat(raw))) ? parseFloat(raw) : defCost;
        var tot = Math.max(0, uc * q);
        $('#settle_total_cost_preview').text(tot.toFixed(2));
        return tot;
      }

      $(document).ready(function() {
        var base_url = $('#base_url').val();
        $('.select2').select2();

        tblLog = $('#tbl_ext_sales').DataTable({
          processing: true,
          ajax: {
            url: base_url + 'external_sales/get_list',
            type: 'POST',
            data: getFilterParams,
            dataSrc: function(json) {
              if (json && json.metrics) {
                applyDashboardMetrics(json.metrics);
              }
              return json.data || [];
            }
          },
          columns: [
            { data: 'sl' },
            { data: 'invoice_date' },
            { data: 'customer' },
            { data: 'product' },
            { data: 'qty', className: 'text-center' },
            { data: 'sale_amount' },
            { data: 'ext_cost' },
            { data: 'profit' },
            { data: 'source' },
            { data: 'how_sold' },
            { data: 'shop_settlement' },
            { data: 'action', className: 'text-center', orderable: false }
          ],
          order: [[0, 'asc']]
        });

        tblSummary = $('#tbl_ext_summary').DataTable({
          processing: true,
          ajax: {
            url: base_url + 'external_sales/get_item_customer_summary',
            type: 'POST',
            data: getFilterParams
          },
          columns: [
            { data: 'sl' },
            { data: 'product' },
            { data: 'total_qty', className: 'text-center' },
            { data: 'invoices' },
            { data: 'totals' },
            { data: 'customers' }
          ],
          order: [[0, 'asc']]
        });

        $('#filter_from_date, #filter_to_date, #filter_customer_id, #filter_item_id, #filter_payment_status, #filter_shop_status').on('change', function() {
          tblLog.ajax.reload();
          tblSummary.ajax.reload();
        });

        $('.quick-shop-filter').on('click', function() {
          var st = $(this).data('shop-status');
          $('#filter_shop_status').val(st).trigger('change');
        });

        $('#btn_export_ext_csv').on('click', function() {
          var q = $.param({
            from_date: $('#filter_from_date').val(),
            to_date: $('#filter_to_date').val(),
            customer_id: $('#filter_customer_id').val(),
            item_id: $('#filter_item_id').val(),
            payment_status: $('#filter_payment_status').val(),
            supplier_payment_status: $('#filter_shop_status').val()
          });
          window.location = base_url + 'external_sales/export_csv?' + q;
        });

        $(document).on('click', '.btn-update-settlement', function() {
          var $b = $(this);
          var defUnitCost = parseFloat($b.attr('data-default-unit-cost')) || 0;
          $('#settle_id').val($b.data('id'));
          $('#settle_qty').val($b.data('qty'));
          $('#settle_default_unit_cost').val(defUnitCost);
          $('#settle_default_cost_lbl').text(defUnitCost.toFixed(2));
          $('#settle_lbl_invoice').text($b.data('sales-code'));
          $('#settle_lbl_item').text($b.data('item-name'));
          $('#settle_lbl_qty').text($b.data('qty'));
          $('#settle_lbl_sale').text($b.data('sale-total'));
          $('#settle_source').val($b.data('source') || '');
          $('#settle_unit_cost').val($b.attr('data-unit-cost') || '');
          $('#settle_status').val($b.data('status') || 'Unpaid');
          $('#settle_paid_amount').val($b.data('paid') || 0);
          $('#settle_paid_date').val($b.data('date') || '');
          $('#settle_note').val($b.data('note') || '');
          refreshCostPreview();
          $('#extSettlementModal').modal('show');
        });

        $('#settle_unit_cost').on('input change', function() {
          var tot = refreshCostPreview();
          if ($('#settle_status').val() === 'Paid') {
            $('#settle_paid_amount').val(tot.toFixed(2));
          }
        });

        $('#settle_status').on('change', function() {
          var st = $(this).val();
          var tot = refreshCostPreview();
          if (st === 'Unpaid') {
            $('#settle_paid_amount').val('0');
          } else if (st === 'Paid' && tot > 0 && parseFloat($('#settle_paid_amount').val() || 0) <= 0) {
            $('#settle_paid_amount').val(tot.toFixed(2));
          }
        });

        $('#extSettlementForm').on('submit', function(e) {
          e.preventDefault();
          var $btn = $('#btn_save_settlement');
          $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
          var payload = $(this).serializeArray();
          payload.push({
            name: '<?= $this->security->get_csrf_token_name(); ?>',
            value: '<?= $this->security->get_csrf_hash(); ?>'
          });
          $.ajax({
            url: base_url + 'external_sales/update_supplier_settlement',
            type: 'POST',
            dataType: 'json',
            data: $.param(payload),
            success: function(res) {
              if (res && res.status === 'success') {
                toastr['success'](res.message || 'Settlement updated.');
                $('#extSettlementModal').modal('hide');
                tblLog.ajax.reload(null, false);
                tblSummary.ajax.reload(null, false);
              } else {
                toastr['error']((res && res.message) ? res.message : 'Failed to update settlement.');
              }
            },
            error: function(xhr) {
              var msg = 'Failed to update settlement.';
              if (xhr && xhr.responseJSON && xhr.responseJSON.message) { msg = xhr.responseJSON.message; }
              toastr['error'](msg);
            },
            complete: function() {
              $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Settlement');
            }
          });
        });

        $(document).on('click', '.btn-view-memo', function() {
          var sid = $(this).data('sales-id');
          if (!sid) return;
          $('#memoViewBody').html('<div class="text-center" style="padding:30px;"><i class="fa fa-spinner fa-spin fa-2x"></i></div>');
          $('#memoViewModal').modal('show');
          $.get(base_url + 'broken_sets/view_memo_modal/' + sid, function(html) {
            $('#memoViewBody').html(html);
          });
        });
      });
      </script>
      <script>$(".external_sales-active-li").addClass("active");</script>
   </body>
</html>
