<!DOCTYPE html>
<html>
   <head>
      <!-- TABLES CSS CODE -->
      <?php include"comman/code_css.php"; ?>
      <style>
         .bs-kpi-card {
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
            margin-bottom: 20px;
         }
         .bs-kpi-card .inner {
            padding: 15px 18px;
         }
         .bs-kpi-card h3 {
            font-size: 26px;
            font-weight: 700;
            margin: 0 0 5px 0;
         }
         .bs-kpi-card p {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
         }
         .table td {
            vertical-align: middle !important;
         }
      </style>
   </head>
   <body class="hold-transition skin-blue sidebar-mini fixed">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>

         <div class="content-wrapper">
            <section class="content-header">
               <h1>
                  <?= $page_title; ?>
                  <small>Loose & Incomplete Set Tracking & Reassembly Register</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>items"><?= $this->lang->line('items'); ?></a></li>
                  <li class="active">Broken Sets</li>
               </ol>
            </section>

            <section class="content">
               <input type="hidden" id="base_url" value="<?php echo $base_url; ?>">

               <!-- KPI SUMMARY ROW -->
               <div class="row">
                  <div class="col-md-4 col-sm-6 col-xs-12">
                     <div class="small-box bg-yellow bs-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_incomplete"><?= number_format($incomplete_count); ?></h3>
                           <p>Incomplete Sets (Broken)</p>
                        </div>
                        <div class="icon">
                           <i class="fa fa-cubes"></i>
                        </div>
                        <a href="javascript:void(0)" class="small-box-footer filter-status" data-status="Incomplete">Filter Incomplete Sets <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>

                  <div class="col-md-4 col-sm-6 col-xs-12">
                     <div class="small-box bg-aqua bs-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_loose"><?= number_format($total_loose_units); ?></h3>
                           <p>Total Loose Units in Stock</p>
                        </div>
                        <div class="icon">
                           <i class="fa fa-cogs"></i>
                        </div>
                        <a href="javascript:void(0)" class="small-box-footer filter-status" data-status="Incomplete">View Loose Details <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>

                  <div class="col-md-4 col-sm-6 col-xs-12">
                     <div class="small-box bg-green bs-kpi-card">
                        <div class="inner">
                           <h3 id="kpi_reassembled"><?= number_format($reassembled_count); ?></h3>
                           <p>Reassembled Full Sets</p>
                        </div>
                        <div class="icon">
                           <i class="fa fa-check-circle"></i>
                        </div>
                        <a href="javascript:void(0)" class="small-box-footer filter-status" data-status="Reassembled">View History <i class="fa fa-arrow-circle-right"></i></a>
                     </div>
                  </div>
               </div>

               <!-- MAIN TABLE BOX -->
               <div class="box box-primary">
                  <div class="box-header with-border">
                     <h3 class="box-title"><i class="fa fa-list text-primary"></i> Broken Cartons & Loose Parts Register</h3>
                     <div class="box-tools pull-right">
                        <div class="btn-group">
                           <button type="button" class="btn btn-sm btn-default filter-btn active" data-status="Incomplete">Incomplete Sets</button>
                           <button type="button" class="btn btn-sm btn-default filter-btn" data-status="Reassembled">Reassembled History</button>
                           <button type="button" class="btn btn-sm btn-default filter-btn" data-status="">All Records</button>
                        </div>
                        <a href="<?php echo $base_url; ?>pos" class="btn btn-sm btn-primary btn-flat" style="margin-left: 8px;">
                           <i class="fa fa-shopping-cart"></i> Go to POS Terminal
                        </a>
                     </div>
                  </div>

                  <div class="box-body table-responsive">
                     <table id="tbl_broken_sets" class="table table-bordered table-striped custom_hover" style="width:100%;">
                        <thead class="bg-gray">
                           <tr>
                              <th width="3%">#</th>
                              <th width="14%">Item Name & Code</th>
                              <th width="11%">Carton / Set No.</th>
                              <th width="18%">Product to Add</th>
                              <th width="6%" class="text-center">Set Size</th>
                              <th width="5%" class="text-center">Sold</th>
                              <th width="7%" class="text-center">Loose Left</th>
                              <th width="6%" class="text-center">Missing</th>
                              <th width="12%">Customer & Memo</th>
                              <th width="8%">Broken Date</th>
                              <th width="8%">Status</th>
                              <th width="8%" class="text-center">Action</th>
                           </tr>
                        </thead>
                        <tbody></tbody>
                     </table>
                  </div>
               </div>
            </section>
         </div>

         <!-- REASSEMBLE MODAL -->
         <div class="modal fade" id="modal_reassemble">
            <div class="modal-dialog">
               <div class="modal-content">
                  <div class="modal-header bg-green color-palette">
                     <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                     </button>
                     <h4 class="modal-title"><i class="fa fa-cubes"></i> Reassemble Broken Set into Complete Set</h4>
                  </div>
                  <div class="modal-body">
                     <input type="hidden" id="mdl_reassemble_id">
                     <div class="callout callout-info" style="margin-bottom:15px;">
                        <h4 id="mdl_item_name" style="margin:0 0 5px 0;">Item Name</h4>
                        <p style="margin:0;">Carton / Set No: <strong id="mdl_carton_no">BOX-00</strong></p>
                     </div>
                     <p style="font-size:15px; color:#333;">
                        Do you want to add <strong class="text-danger" id="mdl_missing_qty" style="font-size:18px;">1</strong> pcs to this carton to restore it as <strong>1 Complete Set</strong>?
                     </p>
                     <p class="text-muted" style="font-size:12px;">
                        <i class="fa fa-info-circle text-primary"></i> Upon confirmation, <strong>+1 Complete Set</strong> will automatically be added back to main inventory stock, and this broken carton record will be closed.
                     </p>
                  </div>
                  <div class="modal-footer">
                     <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
                     <button type="button" class="btn btn-success btn-flat" id="btn_confirm_reassemble">
                        <i class="fa fa-check"></i> Yes, Reassemble Set
                     </button>
                  </div>
               </div>
            </div>
         </div>

         <!-- VIEW SALES MEMO MODAL -->
         <div class="modal fade" id="modal_view_memo">
            <div class="modal-dialog modal-lg" style="width: 82%; max-width: 950px;">
               <div class="modal-content" style="border-radius: 6px; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">
                  <div class="modal-header bg-primary color-palette" style="border-top-left-radius: 6px; border-top-right-radius: 6px;">
                     <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.8;">
                        <span aria-hidden="true">&times;</span>
                     </button>
                     <h4 class="modal-title" id="modal_view_memo_title"><i class="fa fa-file-text-o"></i> Sales Memo Details</h4>
                  </div>
                  <div class="modal-body" id="modal_view_memo_body" style="padding:0; max-height: 75vh; overflow-y: auto;">
                     <!-- Content loaded via AJAX -->
                  </div>
                  <div class="modal-footer" style="background:#f4f6f9; border-bottom-left-radius: 6px; border-bottom-right-radius: 6px;">
                     <button type="button" class="btn btn-default pull-left" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
                     <button type="button" class="btn btn-info btn-flat" id="btn_modal_print_pos">
                        <i class="fa fa-print"></i> Print POS Receipt
                     </button>
                     <button type="button" class="btn btn-success btn-flat" id="btn_modal_print_a4">
                        <i class="fa fa-file-pdf-o"></i> Print A4 Invoice
                     </button>
                     <a href="#" target="_blank" class="btn btn-primary btn-flat" id="btn_modal_view_full">
                        <i class="fa fa-external-link"></i> Full Invoice Page
                     </a>
                  </div>
               </div>
            </div>
         </div>

         <?php include"footer.php"; ?>
      </div>

      <!-- TABLES CODE -->
      <?php include"comman/code_js.php"; ?>
      <?php include"comman/code_js_export.php"; ?>

      <script>
      (function($) {
         'use strict';
         var base_url = $('#base_url').val();
         var currentStatus = 'Incomplete';
         var tableInstance = null;

         function loadBrokenSetsTable() {
            if (tableInstance) {
               tableInstance.destroy();
            }

            tableInstance = $('#tbl_broken_sets').DataTable({
               processing: true,
               ajax: {
                  url: base_url + 'broken_sets/get_list',
                  type: 'POST',
                  data: function(d) {
                     d.status = currentStatus;
                  }
               },
               columns: [
                  { data: 'sl' },
                  { data: 'item_info' },
                  { data: 'carton_no' },
                  { data: 'product_to_add' },
                  { data: 'full_set_qty', className: 'text-center' },
                  { data: 'broken_qty', className: 'text-center' },
                  { data: 'remaining_loose_qty', className: 'text-center' },
                  { data: 'missing_qty', className: 'text-center' },
                  { data: 'customer' },
                  { data: 'break_date' },
                  { data: 'status' },
                  { data: 'action', className: 'text-center' }
               ],
               dom: '<"row margin-bottom-12"<"col-sm-12"<"pull-left"l><"pull-right"fr><"pull-right margin-left-10 "B>>>tip',
               buttons: {
                  buttons: [
                     { extend: 'copy', className: 'btn bg-teal color-palette btn-flat btn-sm' },
                     { extend: 'excel', className: 'btn bg-teal color-palette btn-flat btn-sm' },
                     { extend: 'pdf', className: 'btn bg-teal color-palette btn-flat btn-sm', orientation: 'landscape' },
                     { extend: 'print', className: 'btn bg-teal color-palette btn-flat btn-sm' },
                     { extend: 'csv', className: 'btn bg-teal color-palette btn-flat btn-sm' }
                  ]
               },
               pageLength: 25,
               order: []
            });
         }

         $(document).ready(function() {
            loadBrokenSetsTable();

            // Filter status buttons
            $('.filter-btn').on('click', function() {
               $('.filter-btn').removeClass('btn-primary active').addClass('btn-default');
               $(this).removeClass('btn-default').addClass('btn-primary active');
               currentStatus = $(this).data('status');
               loadBrokenSetsTable();
            });

            $('.filter-status').on('click', function() {
               var st = $(this).data('status');
               $('.filter-btn[data-status="' + st + '"]').trigger('click');
            });

            // Open Reassemble modal
            $(document).on('click', '.btn-reassemble', function() {
               var id = $(this).data('id');
               var carton = $(this).data('carton');
               var missing = $(this).data('missing');
               var name = $(this).data('name');

               $('#mdl_reassemble_id').val(id);
               $('#mdl_item_name').text(name);
               $('#mdl_carton_no').text(carton);
               $('#mdl_missing_qty').text(missing);

               $('#modal_reassemble').modal('show');
            });

            // Confirm Reassemble
            $('#btn_confirm_reassemble').on('click', function() {
               var id = $('#mdl_reassemble_id').val();
               if (!id) return;

               var $btn = $(this);
               $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

               $.ajax({
                  url: base_url + 'broken_sets/reassemble_set',
                  type: 'POST',
                  dataType: 'json',
                  data: { id: id },
                  success: function(res) {
                     $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Yes, Reassemble Set');
                     $('#modal_reassemble').modal('hide');

                     if (res.status === 'success') {
                        toastr.success(res.message);
                        loadBrokenSetsTable();
                        // Update KPI counts
                        $.getJSON(base_url + 'broken_sets/get_open_count', function(data) {
                           $('#kpi_incomplete').text(data.count || 0);
                        });
                     } else {
                        toastr.error(res.message || 'Operation failed!');
                     }
                  },
                  error: function() {
                     $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Yes, Reassemble Set');
                     toastr.error('Failed to communicate with server!');
                  }
               });
            });

            // View Sales Memo on Customer Click
            $(document).on('click', '.btn-view-memo', function(e) {
               e.preventDefault();
               var sales_id = $(this).data('sales-id');
               var sales_code = $(this).data('sales-code');
               if (!sales_id) {
                  toastr.warning('No memo record found!');
                  return;
               }

               $('#modal_view_memo_title').html('<i class="fa fa-file-text-o"></i> Sales Memo Details <span class="label label-warning" style="font-size:12px; margin-left:6px;">' + (sales_code ? sales_code : '#' + sales_id) + '</span>');
               $('#modal_view_memo_body').html('<div class="text-center" style="padding:40px;"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i><br><p class="text-muted" style="margin-top:10px;">Loading memo details, please wait...</p></div>');
               $('#btn_modal_print_pos').data('sales-id', sales_id);
               $('#btn_modal_print_a4').data('sales-id', sales_id);
               $('#btn_modal_view_full').attr('href', base_url + 'sales/invoice/' + sales_id);
               $('#modal_view_memo').modal('show');

               $.ajax({
                  url: base_url + 'broken_sets/view_memo_modal/' + sales_id,
                  type: 'GET',
                  success: function(html) {
                     $('#modal_view_memo_body').html(html);
                  },
                  error: function() {
                     $('#modal_view_memo_body').html('<div class="alert alert-danger" style="margin:20px;"><i class="fa fa-exclamation-triangle"></i> Failed to load sales memo. Could not connect to server.</div>');
                  }
               });
            });

            // Print POS receipt from modal
            $('#btn_modal_print_pos').on('click', function() {
               var sid = $(this).data('sales-id');
               if (sid) {
                  window.open(base_url + 'pos/print_invoice_pos/' + sid, '_blank', 'scrollbars=1,resizable=1,height=600,width=500');
               }
            });

            // Print A4 invoice from modal
            $('#btn_modal_print_a4').on('click', function() {
               var sid = $(this).data('sales-id');
               if (sid) {
                  window.open(base_url + 'sales/print_invoice/' + sid, '_blank', 'scrollbars=1,resizable=1,height=700,width=800');
               }
            });
         });
      })(jQuery);
      </script>
   </body>
</html>
