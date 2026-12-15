<!DOCTYPE html>
<html>
   <head>
      <!-- TABLES CSS CODE -->
      <?php include"comman/code_css.php"; ?>
      <!-- </copy> -->  
   </head>
   <body class="hold-transition skin-blue sidebar-mini">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>
         <!-- Content Wrapper. Contains page content -->
         <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
               <h1>
                  <?=$page_title;?>
                  <small></small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>purchase"><?= $this->lang->line('purchase_list'); ?></a></li>
                  <li class="active"><?=$page_title;?></li>
               </ol>
            </section>
            <!-- Main content -->
            <section class="content">
               <?php $this->load->view('components/purchase_report_header', array('report_mode' => 'purchase', 'CI' => $CI)); ?>
               <div class="row">
                  <!-- right column -->
                  <div class="col-md-12">
                     <!-- Horizontal Form -->
                     <div class="box box-primary ">
                        <div class="box-header with-border" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                           <h3 class="box-title"><i class="fa fa-filter text-primary"></i> Filter Purchases</h3>
                           <div class="pur-preset-bar">
                             <?php foreach ($GLOBALS['__pur_preset_dates'] as $pk => $pv): ?>
                               <button type="button" class="pur-preset-btn <?= ($pk === 'all') ? 'active' : ''; ?>" data-preset="<?= $pk; ?>" data-from="<?= htmlspecialchars($pv['from']); ?>" data-to="<?= htmlspecialchars($pv['to']); ?>">
                                 <?= htmlspecialchars($pv['label']); ?>
                               </button>
                             <?php endforeach; ?>
                           </div>
                        </div>
                        <!-- /.box-header -->
                        <!-- form start -->
                        <form class="form-horizontal" id="report-form" onkeypress="return event.keyCode != 13;">
                           <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
                           <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
                           <input type="hidden" id="view_all_mode" value="yes">
                           <div class="box-body">
                              <div class="form-group">
                                 <!-- Store Code -->
                                 <?php if(store_module() && is_admin()) {$this->load->view('store/store_code',array('show_store_select_box'=>true,'store_id'=>get_current_store_id(),'div_length'=>'col-sm-3','show_all'=>'true','form_group_remove' => 'true')); }else{
                                    echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
                                    }?>
                                 <!-- Store Code end -->
                              </div>
                              <div class="form-group">
                                 <!-- Warehouse Code -->
                                     <?php if(true) {
                                       $this->load->view('warehouse/warehouse_code',array('show_warehouse_select_box'=>true,'div_length'=>'col-sm-3','show_all'=>'true','form_group_remove' => 'true','show_all_option'=>true)); 
                                    }else{
                                     echo "<input type='hidden' name='warehouse_id' id='warehouse_id' value='".get_store_warehouse_id()."'>";
                                     }?>

                                  <!-- Warehouse Code end -->
                                 <label for="supplier_id" class="col-sm-2 control-label"><?= $this->lang->line('supplier_name'); ?></label>
                                 <div class="col-sm-3">
                                    <select class="form-control select2 " id="supplier_id" name="supplier_id" >
                                    </select>
                                    <span id="supplier_id_msg" style="display:none" class="text-danger"></span>
                                 </div>
                              </div>
                              <div class="form-group">
                                 <label for="from_date" class="col-sm-2 control-label"><?= $this->lang->line('from_date'); ?></label>
                                 <div class="col-sm-3">
                                    <div class="input-group date">
                                       <div class="input-group-addon">
                                          <i class="fa fa-calendar"></i>
                                       </div>
                                       <input type="text" class="form-control pull-right datepicker" id="from_date" name="from_date" onkeyup="shift_cursor(event,'to_date')" value="<?php echo show_date('01-01-2020');?>">
                                    </div>
                                    <span id="sales_date_msg" style="display:none" class="text-danger"></span>
                                 </div>
                                 <label for="to_date" class="col-sm-2 control-label"><?= $this->lang->line('to_date'); ?></label>
                                 <div class="col-sm-3">
                                    <div class="input-group date">
                                       <div class="input-group-addon">
                                          <i class="fa fa-calendar"></i>
                                       </div>
                                       <input type="text" class="form-control pull-right datepicker" id="to_date" name="to_date" onkeyup="shift_cursor(event,'category_name')" value="<?php echo show_date(date('d-m-Y'));?>">
                                    </div>
                                    <span id="sales_date_msg" style="display:none" class="text-danger"></span>
                                 </div>
                              </div>
                               <div class="form-group">
                                 <label for="payment_status" class="col-sm-2 control-label">Payment Status</label>
                                 <div class="col-sm-3">
                                    <select class="form-control" id="payment_status" name="payment_status">
                                       <option value="">All Status</option>
                                       <option value="Paid">Paid</option>
                                       <option value="Partial">Partial</option>
                                       <option value="Unpaid">Unpaid</option>
                                    </select>
                                 </div>
                                 <label for="filter_item_id" class="col-sm-2 control-label"><?= $this->lang->line('item_name'); ?></label>
                                 <div class="col-sm-3">
                                    <select class="form-control select2" id="filter_item_id" name="item_id"></select>
                                 </div>
                              </div>
                               <div class="form-group">
                                 <label for="show_account_payble" class="col-sm-2 control-label"><?= $this->lang->line('view_account_payble'); ?></label>
                                 <div class="col-sm-3">
                                    <input type="checkbox" class="form-control" id="show_account_payble" name="show_account_payble" >
                                    <span id="show_account_payble_msg" style="display:none" class="text-danger"></span>
                                 </div>
                                 <label for="pur_invoice_search" class="col-sm-2 control-label">Invoice / Ref No.</label>
                                 <div class="col-sm-3">
                                    <input type="text" class="form-control" id="pur_invoice_search" name="item_search" placeholder="PU No, Reference...">
                                 </div>
                              </div>
                           </div>
                          
                           <!-- /.box-body -->
                           <div class="box-footer">
                              <div class="col-sm-8 col-sm-offset-2 text-center">
                                 <div class="col-md-3 col-md-offset-3">
                                    <button type="button" id="view" class=" btn btn-block btn-success" title="Show Filtered Data"><i class="fa fa-search"></i> Show</button>
                                 </div>
                                 <div class="col-sm-3">
                                    <button type="button" id="reset_filters" class="btn btn-block btn-default" title="Reset Filters"><i class="fa fa-refresh"></i> Reset</button>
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
                           <h3 class="box-title">Records Table</h3>
                           <?php $this->load->view('components/export_btn',array('tableId' => 'report-data'));?>
                        </div>
                        <!-- /.box-header -->
                        <div class="box-body table-responsive no-padding">
                           <table class="table table-bordered table-hover " id="report-data" >
                              <thead>
                                 <tr class="bg-blue">
                                    <th style="">#</th>
                                    <?php if(store_module() && is_admin()){ ?>
                                    <th style=""><?= $this->lang->line('store_name'); ?></th>
                                    <?php } ?>
                                    <?php if(warehouse_module() && warehouse_count()>0){ ?>
                                      <th style=""><?= $this->lang->line('warehouse_name'); ?></th>
                                    <?php } ?>
                                    <th style=""><?= $this->lang->line('invoice_no'); ?></th>
                                    <th style=""><?= $this->lang->line('purchase_date'); ?></th>
                                    <th style=""><?= $this->lang->line('supplier_id'); ?></th>
                                    <th style=""><?= $this->lang->line('supplier_name'); ?></th>
                                    <th style="">Items Purchased (Detail)</th>
                                    <th class="text-center">Qty</th>
                                    <th style=""><?= $this->lang->line('invoice_total'); ?>(<?= $CI->currency(); ?>)</th>
                                    <th style=""><?= $this->lang->line('paid_amount'); ?>(<?= $CI->currency(); ?>)</th>
                                    <th style=""><?= $this->lang->line('due_amount'); ?>(<?= $CI->currency(); ?>)</th>
                                    <th class="text-center">Status</th>
                                 </tr>
                              </thead>
                              <tbody id="tbodyid">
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
         <?php include"footer.php"; ?>
         <!-- Add the sidebar's background. This div must be placed
            immediately after the control sidebar -->
         <div class="control-sidebar-bg"></div>
      </div>
      <!-- ./wrapper -->
      <!-- SOUND CODE -->
      <?php include"comman/code_js_sound.php"; ?>
      <!-- TABLES CODE -->
      <?php include"comman/code_js.php"; ?>
      <!-- TABLE EXPORT CODE -->
      <?php include"comman/code_js_export.php"; ?>
      <script src="<?php echo $theme_link; ?>js/sheetjs.js" type="text/javascript"></script>
      
      <script src="<?php echo $theme_link; ?>js/purchase-report-common.js?v=<?= @filemtime(FCPATH.'theme/js/purchase-report-common.js'); ?>"></script>
      <script src="<?php echo $theme_link; ?>js/report-purchase.js?v=<?= @filemtime(FCPATH.'theme/js/report-purchase.js'); ?>"></script>
      <script>
         var enableSelect2Pagination = true;
         function getsupplierSelectionId() {
           return '#supplier_id';
         }
         function getItemSelectionId() {
           return '#filter_item_id';
         }
      </script>
      <script src="<?php echo $theme_link; ?>js/ajaxselect/supplier_select_ajax.js?v=<?= @filemtime(FCPATH.'theme/js/ajaxselect/supplier_select_ajax.js'); ?>"></script>
      <script src="<?php echo $theme_link; ?>js/ajaxselect/item_select_ajax.js?v=<?= @filemtime(FCPATH.'theme/js/ajaxselect/item_select_ajax.js'); ?>"></script>

      <script type="text/javascript">
         var base_url=$("#base_url").val();
         $("#store_id").on("change",function(){
           var store_id=$(this).val();
           
           autoLoadFirstsupplier();

           $.post(base_url+"sales/get_warehouse_select_list",{store_id:store_id},function(result){
              result='<option value="">All</option>'+result;
              $("#warehouse_id").html('').append(result).select2();
          });
         });
      </script>
      <!-- Make sidebar menu hughlighter/selector -->
      <script>$(".<?php echo basename(__FILE__,'.php');?>-active-li").addClass("active");</script>
   </body>
</html>
