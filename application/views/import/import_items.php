<!DOCTYPE html>
<html>
   <head>
      <!-- TABLES CSS CODE -->
      <?php $this->load->view('comman/code_css');?>
      <!-- </copy> -->  
   </head>
   <body class="hold-transition skin-blue sidebar-mini">
      <div class="wrapper">
         <?php $this->load->view('sidebar');?>
         <?php
            if(!isset($brand_name)){
                 $brand_code=$brand_name=$description="";
            }
            ?>
         <!-- Content Wrapper. Contains page content -->
         <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
               <h1>
                  <?=$page_title;?>
                  <small>Add/Update Brand</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>items"><?= $this->lang->line('items_list'); ?></a></li>
                  <li class="active"><?=$page_title;?></li>
               </ol>
            </section>
            <!-- Main content -->
            <section class="content">
               <div class="row">
                  <!-- right column -->
                  <div class="col-md-12">
                     <!-- Horizontal Form -->
                     <div class="box box-primary ">
                        <div class="box-header with-border">
                           <h3 class="box-title">Please Enter Valid Data</h3>
                        </div>
                        <!-- /.box-header -->
                        <!-- form start -->
                        <form class="form-horizontal" id="import-form" enctype="multipart/form-data" method="POST">
                           <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
                           <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
                           <div class="box-body">
                               <!-- Store Code -->
                                    <?php 
                                       echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
                                     ?>
                                <!-- Store Code end -->

                              <!-- Warehouse Code -->
                              <?php 
                               if(warehouse_module() && warehouse_count()>1) {$this->load->view('warehouse/warehouse_code',array('show_warehouse_select_box'=>true,'div_length'=>'col-sm-3','show_select_option'=>false)); }else{
                                echo "<input type='hidden' name='warehouse_id' id='warehouse_id' value='".get_store_warehouse_id()."'>";
                               }
                              ?>
                              <!-- Warehouse Code end -->
                              <div class="form-group">
                                 <label for="segment_id" class="col-sm-2 control-label">Default Product Segment</label>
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
                                    <span class="help-block" style="margin-bottom:0;">Applied if column #21 (PRODUCT SEGMENT) in CSV is blank.</span>
                                 </div>
                              </div>
                              <div class="form-group">
                                 <label for="import_file" class="col-sm-2 control-label"><?= $this->lang->line('import_items'); ?><label class="text-danger">*</label></label>
                                 <div class="col-sm-4">
                                    <input type="file" id="import_file" name="import_file" accept=".csv,.xlsx">
                                    <span id="import_file_msg" style="display:block;" class="text-danger">
                                      Note: File must be in Excel (.xlsx) or CSV (.csv) format. Duplicate Item Name, SKU, or Barcode will be automatically skipped and reported in a popup.
                                    </span>
                                 </div>
                                 <div class="col-sm-4">
                                    <a href="<?= base_url('import/download/items');?>" class="btn btn-info">
                                      <i class="fa fa-file-excel-o"></i> <?= $this->lang->line('download_example_format'); ?> (Styled Excel)
                                    </a>
                                    <a href="<?= base_url('import/download/items?format=csv');?>" class="btn btn-default btn-sm" style="margin-left:4px;" title="Download Plain CSV">
                                      <i class="fa fa-file-text-o"></i> CSV
                                    </a>
                                 </div>
                              </div>
                           </div>
                           <!-- /.box-footer -->
                           <div class="box-footer">
                              <div class="col-sm-8 text-center">
                                 <div class="col-md-3 ">
                                    <button type="button" id="import" class=" btn btn-block btn-success" title="Save Data"><i class="fa fa-arrow-circle-o-left "></i> Import</button>
                                 </div>
                                 <div class="col-sm-3">
                                    <a href="<?=base_url('dashboard');?>">
                                    <button type="button" class="col-sm-3 btn btn-block btn-warning close_btn" title="Go Dashboard">Close</button>
                                    </a>
                                 </div>
                              </div>
                           </div>
                           <!-- /.box-footer -->
                        </form>
                     </div>
                     <!-- /.box -->
                  </div>
                  <!--/.col (right) -->
               </div>
               <!-- /.row -->
            </section>
            <!-- /.content -->
             <section class="content">
      <div class="row">
        <!-- right column -->
        <div class="col-md-12">
         
          <div class="box">
            <div class="box-header">
              <h3 class="box-title"><?= $this->lang->line('import_instructions'); ?></h3>
              <a href="<?= base_url('import/download/items');?>"><button type="button" class="btn btn-info pull-right btnExport" title="Download Styled Excel Demo Sheet"><i class="fa fa-file-excel-o"></i> <?= $this->lang->line('download_example_format'); ?> (Excel)</button>
              </a>
            </div>
            <!-- /.box-header -->
            <div class="box-body table-responsive no-padding">

              <table class="table table-bordered table-hover " id="report-data" >
                <thead>
                <tr>
                  <th style="">#</th>
                  <th style=""><?= $this->lang->line('column_name'); ?></th>
                  <th style=""><?= $this->lang->line('value'); ?></th>
                  <th style=""><?= $this->lang->line('description'); ?></th>
                </tr>
                </thead>
                <tbody id="tbodyid">
                  <?php $i=1; ?>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('item_name'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('category_name'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('sku'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></span></td>
                    <td>Unique SKU (duplicates skipped)</td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('hsn'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('unit_name'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('alert_quantity'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                    <td></td>
                  </tr>
                
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('brand_name'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('lot_number'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                    <td></td>
                  </tr>
                
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('price_before_tax'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('tax_name'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('tax_value'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('tax_type'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td>"Inclusive" or "Exclusive"</td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('sales_price'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('opening_stock'); ?></td>
                    <td style="color:green;"><span class="label label-success"><?= $this->lang->line('required'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('barcode'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                      <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('seller_points'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                      <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('description'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                      <td></td>
                  </tr>

                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('discount_type'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                      <td>"Percentage" or "Fixed"</td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('discount'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></td>
                      <td></td>
                  </tr>

                  <tr>
                    <td><?=$i++;?></td>
                    <td><?= $this->lang->line('mrp'); ?></td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></span></td>
                    <td></td>
                  </tr>
                  <tr>
                    <td><?=$i++;?></td>
                    <td>Product Segment</td>
                    <td style="font-style: italic;"><span class="label label-default"><?= $this->lang->line('optional'); ?></span></td>
                    <td>"Rotavator", "Harvester", or "Spare Parts" (defaults to selected Segment above)</td>
                  </tr>
                  
                </tbody>
              </table>
              
              
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
        </div>
      </div>
    </section>
         </div>
         <!-- /.content-wrapper -->

         <!-- Bulk Import Result Popup Modal -->
         <div class="modal fade" id="importResultModal" tabindex="-1" role="dialog" aria-labelledby="importResultModalLabel">
           <div class="modal-dialog modal-lg" role="document">
             <div class="modal-content">
               <div class="modal-header" id="importResultHeader" style="background-color:#3c8dbc; color:#fff;">
                 <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.9;"><span aria-hidden="true">&times;</span></button>
                 <h4 class="modal-title" id="importResultModalLabel"><i class="fa fa-check-circle"></i> CSV Import Summary</h4>
               </div>
               <div class="modal-body">
                 <div class="row text-center" style="margin-bottom:15px;">
                   <div class="col-sm-4">
                     <div class="small-box bg-green" style="margin-bottom:0;">
                       <div class="inner" style="padding:12px;">
                         <h3 id="res_inserted_count" style="margin:0;">0</h3>
                         <p style="margin:0;">নতুন যুক্ত হয়েছে (Imported)</p>
                       </div>
                     </div>
                   </div>
                   <div class="col-sm-4">
                     <div class="small-box bg-yellow" style="margin-bottom:0;">
                       <div class="inner" style="padding:12px;">
                         <h3 id="res_duplicate_count" style="margin:0;">0</h3>
                         <p style="margin:0;">ডুপ্লিকেট বাদ (Duplicates)</p>
                       </div>
                     </div>
                   </div>
                   <div class="col-sm-4">
                     <div class="small-box bg-red" style="margin-bottom:0;">
                       <div class="inner" style="padding:12px;">
                         <h3 id="res_invalid_count" style="margin:0;">0</h3>
                         <p style="margin:0;">ভুল/খালি সারি (Invalid)</p>
                       </div>
                     </div>
                   </div>
                 </div>
                 <div id="res_message_box" class="alert alert-info" style="font-size:15px; font-weight:600;"></div>
                 <div id="res_duplicate_section" style="display:none;">
                   <h4 style="margin-top:10px;"><i class="fa fa-exclamation-triangle text-yellow"></i> ডুপ্লিকেট আইটেমের তালিকা (Duplicate Records Skipped)</h4>
                   <div class="table-responsive" style="max-height:280px; overflow-y:auto; border:1px solid #ddd;">
                     <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                       <thead>
                         <tr>
                           <th style="width:80px;">CSV Row</th>
                           <th>Item / Identifier</th>
                           <th>Duplicate Reason</th>
                         </tr>
                       </thead>
                       <tbody id="res_duplicates_tbody"></tbody>
                     </table>
                   </div>
                 </div>
               </div>
               <div class="modal-footer">
                 <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                 <a href="<?= base_url('items');?>" class="btn btn-primary" id="res_view_list_btn"><i class="fa fa-list"></i> View Items List</a>
               </div>
             </div>
           </div>
         </div>

         <?php $this->load->view('footer');?>
         <!-- Add the sidebar's background. This div must be placed
            immediately after the control sidebar -->
         <div class="control-sidebar-bg"></div>
      </div>
      <!-- ./wrapper -->
      <!-- SOUND CODE -->
      <?php $this->load->view('comman/code_js_sound');?>
      <!-- TABLES CODE -->
      <?php $this->load->view('comman/code_js');?>
      <script type="text/javascript">
        function escapeHtml(text) {
          return $('<div>').text(text == null ? '' : String(text)).html();
        }

        function showImportResultModal(res) {
          var inserted = parseInt(res.inserted_count || 0, 10);
          var dupCount = parseInt(res.duplicate_count || 0, 10);
          var invalidCount = parseInt(res.invalid_count || 0, 10);
          var status = res.status || 'error';

          $('#res_inserted_count').text(inserted);
          $('#res_duplicate_count').text(dupCount);
          $('#res_invalid_count').text(invalidCount);

          var headerColor = '#00a65a';
          var headerIcon = 'fa-check-circle';
          var alertClass = 'alert-success';
          if (status === 'partial') {
            headerColor = '#f39c12';
            headerIcon = 'fa-exclamation-triangle';
            alertClass = 'alert-warning';
          } else if (status === 'duplicate_only') {
            headerColor = '#dd4b39';
            headerIcon = 'fa-ban';
            alertClass = 'alert-warning';
          } else if (status === 'error') {
            headerColor = '#dd4b39';
            headerIcon = 'fa-times-circle';
            alertClass = 'alert-danger';
          }

          $('#importResultHeader').css('background-color', headerColor);
          $('#importResultModalLabel').html('<i class="fa ' + headerIcon + '"></i> Items CSV Import Result');

          var msgHtml = escapeHtml(res.message || '');
          if (dupCount > 0) {
            msgHtml += '<br><span style="display:inline-block;margin-top:6px;">মোট <strong>' + dupCount + '</strong> টি ডুপ্লিকেট আইটেম পাওয়া গেছে এবং সেগুলো বাদ দেওয়া হয়েছে (ডুপ্লিকেট আপলোড হয়নি)।</span>';
          }
          $('#res_message_box').removeClass('alert-info alert-success alert-warning alert-danger').addClass(alertClass).html(msgHtml);

          var $tbody = $('#res_duplicates_tbody').empty();
          if (Array.isArray(res.duplicates) && res.duplicates.length > 0) {
            res.duplicates.forEach(function(item) {
              $tbody.append(
                '<tr>' +
                  '<td>#' + escapeHtml(item.row) + '</td>' +
                  '<td>' + escapeHtml(item.identifier) + '</td>' +
                  '<td><span class="label label-warning">' + escapeHtml(item.reason) + '</span></td>' +
                '</tr>'
              );
            });
            $('#res_duplicate_section').show();
          } else {
            $('#res_duplicate_section').hide();
          }

          $('#importResultModal').modal('show');
        }

        //Post the file
        $("#import").on("click",function(e) {
          var base_url = $("#base_url").val();
          if($("#import_file").val()==''){
            toastr["warning"]("Please select file to Import!");
            failed.currentTime = 0; 
            failed.play();
            return;
          }

          if(confirm("Are you sure you want to import items from this CSV?")){
            e.preventDefault();
            var data = new FormData($('#import-form')[0]);
            /*Check XSS Code*/
            if(!xss_validation(data)){ return false; }
            
            $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
            $("#import").attr('disabled',true);
            $.ajax({
              type: 'POST',
              url: base_url+'import/import_items_csv',
              data: data,
              dataType: 'json',
              cache: false,
              contentType: false,
              processData: false,
              success: function(res){
                if (typeof res === 'string') {
                  try { res = JSON.parse(res); } catch(err) {
                    res = { status: 'error', inserted_count: 0, duplicate_count: 0, invalid_count: 0, duplicates: [], message: res };
                  }
                }
                if (res.inserted_count > 0 && res.duplicate_count === 0) {
                  toastr["success"](res.message || "Items imported successfully!");
                } else if (res.duplicate_count > 0) {
                  toastr["warning"](res.duplicate_count + " duplicate item(s) detected and skipped.");
                } else {
                  toastr["error"](res.message || "Import failed.");
                }
                showImportResultModal(res);
              },
              error: function(xhr){
                var msg = "Request failed. Please refresh the page and try again.";
                if (xhr && xhr.responseText) {
                  try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) { msg = parsed.message; }
                  } catch(e2) {}
                }
                showImportResultModal({
                  status: 'error',
                  inserted_count: 0,
                  duplicate_count: 0,
                  invalid_count: 0,
                  duplicates: [],
                  message: msg
                });
              },
              complete: function(){
                $("#import").attr('disabled',false);
                $(".overlay").remove();
              }
            });
          }
        });
      </script>
      <!-- Make sidebar menu hughlighter/selector -->
      <script>$(".<?php echo basename(__FILE__,'.php');?>-active-li").addClass("active");</script>
   </body>
</html>

