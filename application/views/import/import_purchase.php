<!DOCTYPE html>
<html>
   <head>
      <?php $this->load->view('comman/code_css');?>
   </head>
   <body class="hold-transition skin-blue sidebar-mini">
      <div class="wrapper">
         <?php $this->load->view('sidebar');?>
         <div class="content-wrapper">
            <section class="content-header">
               <h1>
                  <?= html_escape($page_title); ?>
                  <small>Excel (.xlsx) &amp; CSV Bulk Upload</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>purchase"><?= $this->lang->line('purchase_list'); ?></a></li>
                  <li><a href="<?php echo $base_url; ?>purchase/add"><?= $this->lang->line('new_purchase'); ?></a></li>
                  <li class="active"><?= html_escape($page_title); ?></li>
               </ol>
            </section>

            <section class="content">
               <div class="row">
                  <div class="col-md-12">
                     <div class="box box-primary">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-upload text-primary"></i> Upload Purchase Sheet</h3>
                           <div class="box-tools pull-right">
                              <a href="<?= base_url('purchase'); ?>" class="btn btn-default btn-sm"><i class="fa fa-list"></i> Purchase List</a>
                              <a href="<?= base_url('purchase/add'); ?>" class="btn btn-default btn-sm"><i class="fa fa-plus"></i> Manual Purchase</a>
                           </div>
                        </div>

                        <form class="form-horizontal" id="import-purchase-form" enctype="multipart/form-data" method="POST">
                           <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
                           <input type="hidden" id="base_url" value="<?php echo $base_url; ?>">
                           <div class="box-body">
                              <input type="hidden" name="store_id" id="store_id" value="<?= get_current_store_id(); ?>">

                              <?php
                               if(warehouse_module() && warehouse_count()>1) {
                                 $this->load->view('warehouse/warehouse_code',array('show_warehouse_select_box'=>true,'div_length'=>'col-sm-4','show_select_option'=>false));
                               } else {
                                 echo "<input type='hidden' name='warehouse_id' id='warehouse_id' value='".get_store_warehouse_id()."'>";
                               }
                              ?>

                              <div class="form-group">
                                 <label for="segment_id" class="col-sm-2 control-label">Fallback Product Segment</label>
                                 <div class="col-sm-4">
                                    <select class="form-control select2" id="segment_id" name="segment_id" style="width: 100%;">
                                      <?php
                                        $segments_list = $this->db->where('status', 1)->order_by('id', 'ASC')->get('db_product_segment')->result();
                                        $sel_seg = isset($selected_segment_id) ? (int)$selected_segment_id : 3;
                                        foreach ($segments_list as $seg) {
                                          $is_sel = ((int)$seg->id === $sel_seg) ? 'selected' : '';
                                          echo '<option value="'.(int)$seg->id.'" '.$is_sel.'>'.html_escape($seg->segment_name).'</option>';
                                        }
                                      ?>
                                    </select>
                                    <span class="help-block" style="margin-bottom:0;">Segment is auto-detected from your sheet items (Rotavator / Harvester / Spare Parts).</span>
                                 </div>
                              </div>

                              <div class="form-group">
                                 <label for="import_file" class="col-sm-2 control-label">Purchase Sheet File <span class="text-danger">*</span></label>
                                 <div class="col-sm-5">
                                    <input type="file" id="import_file" name="import_file" accept=".xlsx,.csv">
                                    <span class="help-block" style="margin-bottom:0;">
                                      Supports <strong>Styled Excel (.xlsx)</strong> and <strong>CSV (.csv)</strong>. Click <em>Preview &amp; Verify Math</em> before saving to check every bill's Subtotal, Charges, Discount, Grand Total, Paid &amp; Due.
                                    </span>
                                 </div>
                                 <div class="col-sm-5">
                                    <a href="<?= base_url('import/download/purchase');?>" class="btn btn-info">
                                      <i class="fa fa-file-excel-o"></i> Download Demo Sheet (Styled Excel)
                                    </a>
                                    <a href="<?= base_url('import/download/purchase?format=csv');?>" class="btn btn-default btn-sm" style="margin-left:5px;" title="Download Plain CSV">
                                      <i class="fa fa-file-text-o"></i> CSV
                                    </a>
                                 </div>
                              </div>
                           </div>

                           <div class="box-footer">
                              <div class="col-sm-10 col-sm-offset-2">
                                 <button type="button" id="btn_preview_purchase" class="btn btn-primary" style="margin-right:8px;">
                                   <i class="fa fa-calculator"></i> Preview &amp; Verify Math
                                 </button>
                                 <button type="button" id="import" class="btn btn-success" style="margin-right:8px;">
                                   <i class="fa fa-check-circle"></i> Import Purchases
                                 </button>
                                 <a href="<?= base_url('purchase'); ?>" class="btn btn-warning">Close</a>
                              </div>
                           </div>
                        </form>
                     </div>
                  </div>
               </div>

               <!-- Live Verification / Import Result Panel -->
               <div class="row" id="purchase_result_panel" style="display:none;">
                  <div class="col-md-12">
                     <div class="box box-solid" id="purchase_result_box" style="border-top: 3px solid #3c8dbc;">
                        <div class="box-header with-border">
                           <h3 class="box-title" id="purchase_result_title"><i class="fa fa-list-alt"></i> Sheet Verification Result</h3>
                        </div>
                        <div class="box-body">
                           <div id="purchase_result_alert" class="alert alert-info" style="font-size:14px;"></div>

                           <div class="row" id="purchase_summary_cards" style="display:none; margin-bottom:12px;">
                              <div class="col-md-2 col-sm-4 col-xs-6">
                                 <div class="small-box bg-aqua" style="margin-bottom:8px;">
                                    <div class="inner"><h4 id="sum_bills_cnt" style="font-weight:700;margin:0;">0</h4><p style="margin:0;font-size:12px;">Bills</p></div>
                                 </div>
                              </div>
                              <div class="col-md-2 col-sm-4 col-xs-6">
                                 <div class="small-box bg-blue" style="margin-bottom:8px;">
                                    <div class="inner"><h4 id="sum_items_cnt" style="font-weight:700;margin:0;">0</h4><p style="margin:0;font-size:12px;">Line Items (Qty: <span id="sum_qty_cnt">0</span>)</p></div>
                                 </div>
                              </div>
                              <div class="col-md-3 col-sm-4 col-xs-12">
                                 <div class="small-box bg-purple" style="margin-bottom:8px;">
                                    <div class="inner"><h4 id="sum_grand_total" style="font-weight:700;margin:0;">0.00</h4><p style="margin:0;font-size:12px;">Grand Total</p></div>
                                 </div>
                              </div>
                              <div class="col-md-2 col-sm-6 col-xs-6">
                                 <div class="small-box bg-green" style="margin-bottom:8px;">
                                    <div class="inner"><h4 id="sum_paid_total" style="font-weight:700;margin:0;">0.00</h4><p style="margin:0;font-size:12px;">Paid Amount</p></div>
                                 </div>
                              </div>
                              <div class="col-md-3 col-sm-6 col-xs-6">
                                 <div class="small-box bg-red" style="margin-bottom:8px;">
                                    <div class="inner"><h4 id="sum_due_total" style="font-weight:700;margin:0;">0.00</h4><p style="margin:0;font-size:12px;">Supplier Due Added</p></div>
                                 </div>
                              </div>
                           </div>

                           <div id="purchase_errors_wrap" style="display:none; margin-bottom:15px;">
                              <h4 class="text-danger"><i class="fa fa-exclamation-triangle"></i> Validation Errors (Fix these rows and upload again)</h4>
                              <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                                 <table class="table table-bordered table-condensed table-striped">
                                    <thead>
                                       <tr class="bg-red">
                                          <th style="width:70px;">Row #</th>
                                          <th style="width:180px;">Column</th>
                                          <th>Issue Details</th>
                                       </tr>
                                    </thead>
                                    <tbody id="purchase_errors_tbody"></tbody>
                                 </table>
                              </div>
                           </div>

                           <div id="purchase_dups_wrap" style="display:none; margin-bottom:15px;">
                              <h4 class="text-yellow"><i class="fa fa-clone"></i> Skipped Duplicate Reference Bills</h4>
                              <div class="table-responsive" style="max-height:200px; overflow-y:auto;">
                                 <table class="table table-bordered table-condensed">
                                    <thead>
                                       <tr class="bg-yellow">
                                          <th style="width:70px;">Row #</th>
                                          <th>Supplier / Reference</th>
                                          <th>Reason</th>
                                       </tr>
                                    </thead>
                                    <tbody id="purchase_dups_tbody"></tbody>
                                 </table>
                              </div>
                           </div>

                           <div id="purchase_bills_wrap" style="display:none;">
                              <h4 class="text-primary" id="purchase_bills_heading"><i class="fa fa-file-text-o"></i> Bills Breakdown</h4>
                              <div class="table-responsive">
                                 <table class="table table-bordered table-striped table-condensed">
                                    <thead>
                                       <tr class="bg-gray">
                                          <th>#</th>
                                          <th>Ref / Bill Code</th>
                                          <th>Date</th>
                                          <th>Supplier</th>
                                          <th>Status</th>
                                          <th class="text-center">Items (Qty)</th>
                                          <th class="text-right">Subtotal</th>
                                          <th class="text-right">Other Chg</th>
                                          <th class="text-right">Bill Disc</th>
                                          <th class="text-right">Grand Total</th>
                                          <th class="text-right">Paid</th>
                                          <th class="text-right">Due</th>
                                          <th>Payment</th>
                                       </tr>
                                    </thead>
                                    <tbody id="purchase_bills_tbody"></tbody>
                                 </table>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- Column Guide + Store Quick Values -->
               <div class="row">
                  <div class="col-md-12">
                     <div class="box box-info">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-info-circle"></i> Sheet Column Guide &amp; Accounting Rules</h3>
                        </div>
                        <div class="box-body">
                           <div class="callout callout-info" style="margin-bottom:15px;">
                              <p style="margin-bottom:4px;"><strong>1. Multi-Item Bills:</strong> Give multiple rows the same <code>REFERENCE NO / BILL GROUP</code> (e.g. <code>BILL-1001</code>), <code>PURCHASE DATE</code>, and <code>SUPPLIER NAME</code> to merge them into one single Purchase Bill. Leave <code>REFERENCE NO</code> blank if each row is a separate bill.</p>
                              <p style="margin-bottom:4px;"><strong>2. Duplicate Protection:</strong> If a <code>REFERENCE NO</code> already exists in the system for that Supplier, it is automatically skipped so stock and supplier due are never double-counted.</p>
                              <p style="margin-bottom:0;"><strong>3. Available Payment Types:</strong>
                                <?php foreach($payment_types as $pt){ echo '<span class="label label-primary" style="margin-right:4px;">'.html_escape($pt->payment_type).'</span>'; } ?>
                                &nbsp; | &nbsp; <strong>Accounts:</strong>
                                <?php foreach($accounts_list as $ac){ echo '<span class="label label-default" style="margin-right:4px;">'.html_escape($ac->account_name).'</span>'; } ?>
                              </p>
                           </div>
                           <div class="table-responsive">
                              <table class="table table-bordered table-striped table-condensed">
                                 <thead>
                                    <tr class="bg-gray">
                                       <th>Col #</th>
                                       <th>Header Name</th>
                                       <th>Required</th>
                                       <th>Rule &amp; Example</th>
                                    </tr>
                                 </thead>
                                 <tbody>
                                    <tr><td>1</td><td>REFERENCE NO / BILL GROUP</td><td><span class="label label-default">Optional</span></td><td>Same Reference + Supplier + Date merges lines into 1 bill (e.g. <code>BILL-1001</code>)</td></tr>
                                    <tr><td>2</td><td>PURCHASE DATE</td><td><span class="label label-default">Optional</span></td><td><code>DD-MM-YYYY</code> or <code>YYYY-MM-DD</code> (defaults to today)</td></tr>
                                    <tr><td>3</td><td>SUPPLIER NAME</td><td><span class="label label-danger">Required</span></td><td>Exact Supplier Name, Supplier Code (e.g. <code>SP0001</code>), or Mobile #</td></tr>
                                    <tr><td>4</td><td>PURCHASE STATUS</td><td><span class="label label-default">Optional</span></td><td><code>Received</code> (default), <code>Pending</code>, or <code>Ordered</code></td></tr>
                                    <tr><td>5</td><td>ITEM CODE OR NAME</td><td><span class="label label-danger">Required</span></td><td>Exact Item Code (e.g. <code>IT020001</code>), SKU, Barcode, or Item Name</td></tr>
                                    <tr><td>6</td><td>QUANTITY</td><td><span class="label label-danger">Required</span></td><td>Purchase quantity (&gt; 0)</td></tr>
                                    <tr><td>7</td><td>PURCHASE PRICE</td><td><span class="label label-default">Optional</span></td><td>Unit price (&ge; 0). Blank uses item default purchase price</td></tr>
                                    <tr><td>8</td><td>ITEM DISCOUNT TYPE</td><td><span class="label label-default">Optional</span></td><td><code>Percentage</code> (default) or <code>Fixed</code></td></tr>
                                    <tr><td>9</td><td>ITEM DISCOUNT</td><td><span class="label label-default">Optional</span></td><td>Discount number (&ge; 0, default 0)</td></tr>
                                    <tr><td>10</td><td>TAX NAME</td><td><span class="label label-default">Optional</span></td><td>Store tax name (e.g. <code>Tax 0%</code>, <code>VAT</code>). Blank uses item default tax</td></tr>
                                    <tr><td>11</td><td>TAX TYPE</td><td><span class="label label-default">Optional</span></td><td><code>Exclusive</code> or <code>Inclusive</code></td></tr>
                                    <tr><td>12</td><td>OTHER CHARGES</td><td><span class="label label-default">Optional</span></td><td>Bill-level extra charge (e.g. transport/labour &ge; 0)</td></tr>
                                    <tr><td>13</td><td>DISCOUNT ON ALL TYPE</td><td><span class="label label-default">Optional</span></td><td><code>Percentage</code> (default) or <code>Fixed</code></td></tr>
                                    <tr><td>14</td><td>DISCOUNT ON ALL</td><td><span class="label label-default">Optional</span></td><td>Overall bill discount (&ge; 0, default 0)</td></tr>
                                    <tr><td>15</td><td>PAID AMOUNT</td><td><span class="label label-default">Optional</span></td><td>Amount paid now (&le; Grand Total; 0 = Due)</td></tr>
                                    <tr><td>16</td><td>PAYMENT TYPE</td><td><span class="label label-default">Optional</span></td><td><code>CASH</code>, <code>BANK</code>, <code>CHEQUE</code> (defaults to CASH when Paid &gt; 0)</td></tr>
                                    <tr><td>17</td><td>ACCOUNT NAME</td><td><span class="label label-default">Optional</span></td><td>Account name to debit when Paid &gt; 0 (e.g. <code>Cash</code>, <code>City Bank</code>)</td></tr>
                                    <tr><td>18</td><td>PURCHASE NOTE</td><td><span class="label label-default">Optional</span></td><td>Optional bill note</td></tr>
                                 </tbody>
                              </table>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </section>
         </div>
         <?php $this->load->view('footer');?>
         <div class="control-sidebar-bg"></div>
      </div>

      <?php $this->load->view('comman/code_js_sound');?>
      <?php $this->load->view('comman/code_js');?>

      <script type="text/javascript">
        function escHtml(str) {
          if (str === null || str === undefined) { return ''; }
          return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function renderPurchaseSheetResult(res, isCommit) {
          $('#purchase_result_panel').show();
          var st = res.status || 'error';
          var alertCls = 'alert-info';
          var borderColor = '#3c8dbc';
          var titleHtml = '<i class="fa fa-list-alt"></i> Sheet Verification Result';

          if (st === 'success' || st === 'preview_ok') {
            alertCls = 'alert-success';
            borderColor = '#00a65a';
            titleHtml = isCommit ? '<i class="fa fa-check-circle text-green"></i> Purchase Import Completed' : '<i class="fa fa-check-circle text-green"></i> Math &amp; Validation Passed (Ready to Import)';
          } else if (st === 'partial' || st === 'duplicate_only') {
            alertCls = 'alert-warning';
            borderColor = '#f39c12';
            titleHtml = '<i class="fa fa-exclamation-triangle text-yellow"></i> Partial / Duplicate Notice';
          } else {
            alertCls = 'alert-danger';
            borderColor = '#dd4b39';
            titleHtml = '<i class="fa fa-times-circle text-red"></i> Validation Failed — Nothing Saved';
          }

          $('#purchase_result_box').css('border-top-color', borderColor);
          $('#purchase_result_title').html(titleHtml);
          $('#purchase_result_alert').removeClass('alert-info alert-success alert-warning alert-danger').addClass(alertCls).html(escHtml(res.message || ''));

          var sum = res.summary || null;
          if (sum && (sum.bill_count > 0 || isCommit)) {
            $('#sum_bills_cnt').text(sum.bill_count || 0);
            $('#sum_items_cnt').text(sum.item_count || 0);
            $('#sum_qty_cnt').text(sum.total_qty || 0);
            $('#sum_grand_total').text(Number(sum.grand_total || 0).toFixed(2));
            $('#sum_paid_total').text(Number(sum.paid_total || 0).toFixed(2));
            $('#sum_due_total').text(Number(sum.due_total || 0).toFixed(2));
            $('#purchase_summary_cards').show();
          } else {
            $('#purchase_summary_cards').hide();
          }

          var $errBody = $('#purchase_errors_tbody').empty();
          if (Array.isArray(res.errors) && res.errors.length > 0) {
            res.errors.forEach(function(err) {
              $errBody.append('<tr><td><b>#' + escHtml(err.row) + '</b></td><td><code>' + escHtml(err.field) + '</code></td><td>' + escHtml(err.message) + '</td></tr>');
            });
            $('#purchase_errors_wrap').show();
          } else {
            $('#purchase_errors_wrap').hide();
          }

          var $dupBody = $('#purchase_dups_tbody').empty();
          if (Array.isArray(res.duplicates) && res.duplicates.length > 0) {
            res.duplicates.forEach(function(d) {
              $dupBody.append('<tr><td>#' + escHtml(d.row) + '</td><td>' + escHtml(d.identifier) + '</td><td><span class="label label-warning">' + escHtml(d.reason) + '</span></td></tr>');
            });
            $('#purchase_dups_wrap').show();
          } else {
            $('#purchase_dups_wrap').hide();
          }

          var $billBody = $('#purchase_bills_tbody').empty();
          var list = (isCommit && Array.isArray(res.created_bills) && res.created_bills.length > 0) ? null : res.bills;
          if (isCommit && Array.isArray(res.created_bills) && res.created_bills.length > 0) {
            $('#purchase_bills_heading').html('<i class="fa fa-check-square-o text-green"></i> Saved Purchase Bills (Newest at Top of Purchase List)');
            res.created_bills.forEach(function(cb, idx) {
              var previewRow = (Array.isArray(res.bills) && res.bills[idx]) ? res.bills[idx] : {};
              var invUrl = $("#base_url").val() + 'purchase/invoice/' + cb.id;
              var listUrl = $("#base_url").val() + 'purchase' + (cb.segment_id ? ('?segment_id=' + cb.segment_id) : '');
              $billBody.append(
                '<tr>' +
                  '<td>' + (idx + 1) + '</td>' +
                  '<td><a href="' + invUrl + '" target="_blank"><strong>' + escHtml(cb.purchase_code) + '</strong></a>' + (cb.reference_no ? '<br><small class="text-muted">Ref: ' + escHtml(cb.reference_no) + '</small>' : '') + ' <a href="' + listUrl + '" class="label label-primary" style="margin-left:4px;" title="Open in Segment Purchase List"><i class="fa fa-list"></i> List</a></td>' +
                  '<td>' + escHtml(previewRow.purchase_date || '') + '</td>' +
                  '<td>' + escHtml(cb.supplier_name) + '</td>' +
                  '<td><span class="label label-info">' + escHtml(previewRow.status || 'Received') + '</span></td>' +
                  '<td class="text-center">' + escHtml(previewRow.item_count || '-') + ' (' + escHtml(previewRow.total_qty || '-') + ')</td>' +
                  '<td class="text-right">' + escHtml(previewRow.subtotal || '') + '</td>' +
                  '<td class="text-right">' + escHtml(previewRow.other_charges || '0.00') + '</td>' +
                  '<td class="text-right">' + escHtml(previewRow.bill_discount || '0.00') + '</td>' +
                  '<td class="text-right"><strong>' + Number(cb.grand_total).toFixed(2) + '</strong></td>' +
                  '<td class="text-right text-green">' + Number(cb.paid_amount).toFixed(2) + '</td>' +
                  '<td class="text-right text-red">' + Number(cb.due_amount).toFixed(2) + '</td>' +
                  '<td>' + escHtml(previewRow.payment_info || '') + '</td>' +
                '</tr>'
              );
            });
            $('#purchase_bills_wrap').show();
          } else if (Array.isArray(list) && list.length > 0) {
            $('#purchase_bills_heading').html('<i class="fa fa-calculator text-primary"></i> Verified Bills Breakdown (Preview — Not Saved Yet)');
            list.forEach(function(b, idx) {
              $billBody.append(
                '<tr>' +
                  '<td>' + (idx + 1) + '</td>' +
                  '<td><strong>' + escHtml(b.reference_no) + '</strong></td>' +
                  '<td>' + escHtml(b.purchase_date) + '</td>' +
                  '<td>' + escHtml(b.supplier_name) + '</td>' +
                  '<td><span class="label label-info">' + escHtml(b.status) + '</span></td>' +
                  '<td class="text-center">' + escHtml(b.item_count) + ' (' + escHtml(b.total_qty) + ')</td>' +
                  '<td class="text-right">' + escHtml(b.subtotal) + '</td>' +
                  '<td class="text-right">' + escHtml(b.other_charges) + '</td>' +
                  '<td class="text-right">' + escHtml(b.bill_discount) + '</td>' +
                  '<td class="text-right"><strong>' + escHtml(b.grand_total) + '</strong></td>' +
                  '<td class="text-right text-green">' + escHtml(b.paid_amount) + '</td>' +
                  '<td class="text-right text-red">' + escHtml(b.due_amount) + '</td>' +
                  '<td>' + escHtml(b.payment_info) + ' <span class="label label-default">' + escHtml(b.payment_status) + '</span></td>' +
                '</tr>'
              );
            });
            $('#purchase_bills_wrap').show();
          } else {
            $('#purchase_bills_wrap').hide();
          }
        }

        function submitPurchaseSheet(endpoint, isCommit) {
          var base_url = $("#base_url").val();
          if ($("#import_file").val() === '') {
            toastr["warning"]("Please select an Excel (.xlsx) or CSV file first!");
            if (typeof failed !== 'undefined') { failed.currentTime = 0; failed.play(); }
            return;
          }
          if (isCommit && !confirm("Import all verified Purchase bills into the system? Stock, accounts & supplier dues will be updated.")) {
            return;
          }
          var data = new FormData($('#import-purchase-form')[0]);
          if (typeof xss_validation === 'function' && !xss_validation(data)) { return false; }

          $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
          $("#btn_preview_purchase, #import").attr('disabled', true);

          $.ajax({
            type: 'POST',
            url: base_url + endpoint,
            data: data,
            dataType: 'json',
            cache: false,
            contentType: false,
            processData: false,
            success: function(res) {
              renderPurchaseSheetResult(res, isCommit);
              if (res.status === 'success' || res.status === 'preview_ok') {
                toastr["success"](res.message);
                if (isCommit && typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
              } else if (res.status === 'partial' || res.status === 'duplicate_only') {
                toastr["warning"](res.message);
              } else {
                toastr["error"](res.message || "Validation failed.");
                if (typeof failed !== 'undefined') { failed.currentTime = 0; failed.play(); }
              }
            },
            error: function() {
              toastr["error"]("Request failed. Please refresh and try again.");
            },
            complete: function() {
              $("#btn_preview_purchase, #import").attr('disabled', false);
              $(".overlay").remove();
            }
          });
        }

        $("#btn_preview_purchase").on("click", function() {
          submitPurchaseSheet('import/preview_purchase_sheet', false);
        });
        $("#import").on("click", function() {
          submitPurchaseSheet('import/import_purchase_sheet', true);
        });
      </script>
      <script>$(".import_purchase-active-li, .purchase-active-li").addClass("active");</script>
   </body>
</html>
