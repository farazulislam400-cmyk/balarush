<!DOCTYPE html>
<html>

<head>
<!-- FORM CSS CODE -->
<?php include"comman/code_css.php"; ?>
<!-- </copy> --> 
<style type="text/css">
   table.table-bordered > thead > tr > th {
   /* border:1px solid black;*/
   text-align: center;
   }
   .table > tbody > tr > td, 
   .table > tbody > tr > th, 
   .table > tfoot > tr > td, 
   .table > tfoot > tr > th, 
   .table > thead > tr > td, 
   .table > thead > tr > th 
   {
   padding-left: 2px;
   padding-right: 2px;  

   }
</style> 
</head>


<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
 
 
 <?php include"sidebar.php"; ?>
 
 <?php
    $sales_code=$customer_name='';
    $orig_sale = null;
    $orig_due = 0.0;
    $orig_eff_total = 0.0;
    $orig_eff_paid  = 0.0;
    $orig_fixed_disc_note = 0.0;
    $seg_id_ctx = isset($segment_id) ? (int)$segment_id : (int)$this->input->get('segment_id');
    if(!isset($existing_returns)){ $existing_returns = array(); }

    if($oper=='return_against_sales'){

          $return_id='';
          $q2 = $this->db->query("select * from db_sales where id=".(int)$sales_id);
          $orig_sale = $q2->row();
          $customer_id=$orig_sale->customer_id;
          $return_date=show_date(date("d-m-Y"));
          $sales_code=$orig_sale->sales_code;
          $return_status='Return';
          $warehouse_id=$orig_sale->warehouse_id;
          $reference_no='';
          $prev_ret_sum = get_sales_return_summary_for_sale($sales_id);
          $orig_eff_total = max(0.0, (float)$orig_sale->grand_total - $prev_ret_sum->total_returned_value);
          $orig_eff_paid  = max(0.0, (float)$orig_sale->paid_amount - $prev_ret_sum->total_refund_paid);
          $orig_due       = max(0.0, $orig_eff_total - $orig_eff_paid);
          if($orig_sale->discount_to_all_type === 'in_fixed' && (float)$orig_sale->tot_discount_to_all_amt > 0){
            $orig_fixed_disc_note = (float)$orig_sale->tot_discount_to_all_amt;
            $orig_items_sum = (float)$this->db->query("SELECT COALESCE(SUM(total_cost),0) AS s FROM db_salesitems WHERE sales_id=?", array((int)$sales_id))->row()->s;
            $discount_input = ($orig_items_sum > 0) ? round(($orig_fixed_disc_note / $orig_items_sum) * 100, 4) : 0;
            $discount_type = 'in_percentage';
          } else {
            $discount_input=store_number_format($orig_sale->discount_to_all_input,0);
            $discount_type=$orig_sale->discount_to_all_type;
          }
          $other_charges_input='0';
          $other_charges_tax_id='';
          $store_id=$orig_sale->store_id;
          if($seg_id_ctx <= 0 && !empty($orig_sale->segment_id)){ $seg_id_ctx = (int)$orig_sale->segment_id; }
          $return_note='';

          $coupon_id=$orig_sale->coupon_id;
          $coupon_code = (!empty($coupon_id)) ? get_customer_coupon_details($coupon_id)->code : '';

          $items_count = $this->db->query("select count(*) as items_count from db_salesitems where sales_id=".(int)$sales_id)->row()->items_count;
    }
    if($oper=='edit_existing_return'){
          $q2 = $this->db->query("select * from db_salesreturn where id=".(int)$return_id);
          $ret_row = $q2->row();
          $sales_id=$ret_row->sales_id;
          $customer_id=$ret_row->customer_id;
          $return_date=show_date($ret_row->return_date);
          $return_status=$ret_row->return_status;
          $return_code=$ret_row->return_code;
          $warehouse_id=$ret_row->warehouse_id;
          $reference_no=$ret_row->reference_no;
          $discount_input=store_number_format($ret_row->discount_to_all_input,0);
          $discount_type=$ret_row->discount_to_all_type;
          $other_charges_input=store_number_format($ret_row->other_charges_input,0);
          $other_charges_tax_id=$ret_row->other_charges_tax_id;
          $return_note=$ret_row->return_note;
          $store_id=$ret_row->store_id;

          $items_count = $this->db->query("select count(*) as items_count from db_salesitemsreturn where return_id=".(int)$return_id)->row()->items_count;
          if(!empty($sales_id)){
            $orig_sale = $this->db->query("select * from db_sales where id=".(int)$sales_id)->row();
            $sales_code = $orig_sale ? $orig_sale->sales_code : '';
            if($orig_sale){
              $orig_due = max(0.0, (float)$orig_sale->grand_total - (float)$orig_sale->paid_amount);
              if($seg_id_ctx <= 0 && !empty($orig_sale->segment_id)){ $seg_id_ctx = (int)$orig_sale->segment_id; }
            }
          }

          $coupon_id=$ret_row->coupon_id;
          $coupon_code = (!empty($coupon_id)) ? get_customer_coupon_details($coupon_id)->code : '';

    }
    if($oper=='create_new_return'){
          $customer_id  = $return_date = $return_status = $warehouse_id =
          $reference_no  =
          $other_charges_input          = $other_charges_tax_id =
          $discount_input = $discount_type  = $return_note= $store_id='';
          $return_date=show_date(date("d-m-Y"));
          $coupon_code='';
    }

    if(!empty($customer_id)){
      $customer_name=$this->db->select('customer_name')->where('id',$customer_id)->get('db_customers')->row()->customer_name;
    }
    ?>

 

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- **********************MODALS***************** -->
    <?php include"modals/modal_customer.php"; ?>
    <?php include"modals/modal_sales_item.php"; ?>
    <?php include"modals/modal_item.php"; ?>
    <?php include"modals/modal_item_or_service.php"; ?>
   <?php /*include"modals/modal_service.php";*/ ?>
    <!-- **********************MODALS END***************** -->
    <!-- Content Header (Page header) -->
    <section class="content-header">
         <h1>
            <?=$page_title;?>
            <small><?=$subtitle;?></small>
         </h1>
         <ol class="breadcrumb">
            <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
            <li><a href="<?php echo $base_url; ?>sales_return"><?= $this->lang->line('sales_return_list'); ?></a></li>
            <li class="active"><?= $page_title; ?></li>
         </ol>
      </section>

    <!-- Main content -->
     <section class="content">
               <div class="row">
                <!-- ********** ALERT MESSAGE START******* -->
               <?php include"comman/code_flashdata.php"; ?>
               <!-- ********** ALERT MESSAGE END******* -->
                  <!-- right column -->
                  <div class="col-md-12">
                     <!-- Horizontal Form -->
                     <div class="box box-primary " >
                        <!-- style="background: #68deac;" -->
                        
                        <!-- form start -->
                         <!-- OK START -->
                        <?= form_open('#', array('class' => 'form-horizontal', 'id' => 'sales-form', 'enctype'=>'multipart/form-data', 'method'=>'POST'));?>
                           <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
                           <input type="hidden" value='1' id="hidden_rowcount" name="hidden_rowcount">
                           <input type="hidden" value='0' id="hidden_update_rowid" name="hidden_update_rowid">

                          
                           <div class="box-body">
                              <?php if($oper=='create_new_return') { ?>
                              <div class="callout callout-info" style="background:#f0f7ff !important; color:#1e293b !important; border-left:4px solid #06296e; margin-bottom:15px;">
                                <div class="row" style="align-items:center;">
                                  <div class="col-md-4">
                                    <b style="color:#06296e;"><i class="fa fa-file-text-o"></i> Select Sales Invoice <span class="text-danger">*</span></b><br>
                                    <small class="text-muted">Click the box to load all invoices, or type the Invoice No. (e.g. SL8167) to select &amp; update it.</small>
                                  </div>
                                  <div class="col-md-8">
                                    <select class="form-control" id="search_sales_invoice" style="width:100%;"></select>
                                  </div>
                                </div>
                              </div>
                              <?php } elseif(!empty($orig_sale)) { ?>
                              <div class="callout callout-info" style="background:#f0f7ff !important; color:#1e293b !important; border-left:4px solid #06296e; margin-bottom:15px;">
                                <div class="row">
                                  <div class="col-sm-3">
                                    <small class="text-muted">Sales Invoice (Same Invoice No.)</small><br>
                                    <a href="<?= base_url('sales/invoice/'.$orig_sale->id); ?>" target="_blank" style="font-size:15px;font-weight:700;color:#06296e;">#<?= htmlspecialchars($orig_sale->sales_code); ?></a>
                                    <span class="label label-primary" style="margin-left:4px;"><?= show_date($orig_sale->sales_date); ?></span>
                                    <?php if($oper=='return_against_sales'){ ?>
                                      <br><a href="<?= base_url('sales_return/create'.($seg_id_ctx > 0 ? '?segment_id='.$seg_id_ctx : '')); ?>" style="font-size:11px;"><i class="fa fa-exchange"></i> Change Invoice</a>
                                    <?php } ?>
                                  </div>
                                  <div class="col-sm-3">
                                    <small class="text-muted">Original Invoice Total</small><br>
                                    <b style="font-size:15px;"><?= $CI->currency(store_number_format($orig_sale->grand_total)); ?></b>
                                  </div>
                                  <div class="col-sm-3">
                                    <small class="text-muted">Original Paid</small><br>
                                    <b style="font-size:15px;color:#00a65a;"><?= $CI->currency(store_number_format($orig_sale->paid_amount)); ?></b>
                                  </div>
                                  <div class="col-sm-3">
                                    <small class="text-muted">Original Sale Due</small><br>
                                    <b style="font-size:15px;color:#dd4b39;"><?= $CI->currency(store_number_format($orig_due)); ?></b>
                                  </div>
                                </div>
                                <?php if($orig_fixed_disc_note > 0){ ?>
                                <div class="text-info" style="margin-top:6px;font-size:12px;">
                                  <i class="fa fa-info-circle"></i> Original invoice had a Fixed Overall Discount of <b><?= $CI->currency(store_number_format($orig_fixed_disc_note)); ?></b> (applied proportionally at <b><?= $discount_input; ?>%</b> for accurate return calculation).
                                </div>
                                <?php } ?>
                                <?php if(!empty($existing_returns)){ ?>
                                <div style="margin-top:8px;padding-top:6px;border-top:1px dashed #cbd5e1;font-size:12px;">
                                  <b>Previous Returns Recorded on #<?= htmlspecialchars($orig_sale->sales_code); ?>:</b>
                                  <?php foreach($existing_returns as $er){ ?>
                                    <a href="<?= base_url('sales_return/invoice/'.$er->id); ?>" target="_blank" class="label label-warning" style="margin-right:4px;">
                                      <?= htmlspecialchars($er->return_code); ?> (<?= show_date($er->return_date); ?> &mdash; <?= store_number_format($er->grand_total); ?>)
                                    </a>
                                  <?php } ?>
                                </div>
                                <?php } ?>
                              </div>
                              <?php } ?>
                              <!-- Store Code -->
                              <?php 
                              /*if(store_module() && is_admin()) {$this->load->view('store/store_code',array('show_store_select_box'=>true,'store_id'=>$store_id,'div_length'=>'col-sm-3')); }else{*/
                                echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
                              /*}*/
                              ?>
                              <!-- Store Code end -->
                              <!-- Warehouse Code -->
                              <?php 
                               if(warehouse_module() && warehouse_count()>1) {$this->load->view('warehouse/warehouse_code',array('show_warehouse_select_box'=>true,'warehouse_id'=>$warehouse_id,'div_length'=>'col-sm-3','show_select_option'=>false)); }else{
                                echo "<input type='hidden' name='warehouse_id' id='warehouse_id' value='".get_store_warehouse_id()."'>";
                               }
                              ?>
                              <!-- Warehouse Code end -->
                              
                              <div class="form-group">
                              <?php if(!empty($sales_code)) { ?>
                                 <label for="" class="col-sm-2 control-label"><?= $this->lang->line('sales_code'); ?><label class="text-danger">*</label> </label>
                                  <label class="col-sm-3 control-label" style="text-align: left;"><?= $sales_code;?></label>
                                <?php } ?>
                                <?php if(!empty($customer_name)) { ?>
                                 <label for="" class="col-sm-2 control-label"><?= $this->lang->line('customer_name'); ?><label class="text-danger">*</label> </label>
                                  <label class="col-sm-3 control-label" style="text-align: left;"><?= $customer_name;?></label>
                                  <input type="hidden" name="customer_id" id='customer_id' value="<?=$customer_id;?>">
                                <?php } ?>
                              </div>

                              <div class="form-group">
                                <?php if(!empty($return_code)) { ?>
                                 <label for="" class="col-sm-2 control-label"><?= $this->lang->line('invoice'); ?><label class="text-danger">*</label> </label>
                                  <label class="col-sm-3 control-label" style="text-align: left;">#<?= $return_code;?></label>
                                <?php } ?>

                                <?php if(empty($customer_id)) {?>
                                 <label for="customer_id" class="col-sm-2 control-label">Customer Filter</label>
                                 <div class="col-sm-3">
                                    <select class="form-control select2" id="customer_id" name="customer_id" data-placeholder="All Customers (Optional)" style="width: 100%;">
                                    </select>
                                    <span id="customer_id_msg" style="display:none" class="text-danger"></span>
                                 </div>
                               <?php } ?>

                              

                                 <label for="return_date" class="col-sm-2 control-label"><?= $this->lang->line('date'); ?> <label class="text-danger">*</label></label>
                                 <div class="col-sm-3">
                                    <div class="input-group date">
                                       <div class="input-group-addon">
                                          <i class="fa fa-calendar"></i>
                                       </div>
                                       <input type="text" class="form-control pull-right datepicker"  id="return_date" name="return_date" readonly onkeyup="shift_cursor(event,'return_status')" value="<?= $return_date;?>">
                                    </div>
                                    <span id="return_date_msg" style="display:none" class="text-danger"></span>
                                 </div>
                              </div>

                              
                              <div class="form-group">
                                 <label for="return_status" class="col-sm-2 control-label"><?= $this->lang->line('status'); ?> <label class="text-danger">*</label></label>
                                 <div class="col-sm-3">
                                       <select class="form-control select2" id="return_status" name="return_status"  style="width: 100%;" onkeyup="shift_cursor(event,'mobile')">
                                          <!-- <option value="">-Select-</option> -->
                                          <?php 
                                               $return_select = ($return_status=='Return') ? 'selected' : ''; 
                                               $cancel_select = ($return_status=='Cancel') ? 'selected' : ''; 
                                          ?>
                                            <option <?= $return_select; ?> value="Return">Return</option>
                                            <option <?= $cancel_select; ?> value="Cancel">Cancel</option>
                                       </select>
                                    <span id="return_status_msg" style="display:none" class="text-danger"></span>
                                 </div>
                                  <label for="reference_no" class="col-sm-2 control-label"><?= $this->lang->line('reference_no'); ?> </label>
                                 <div class="col-sm-3">
                                    <input type="text" value="<?php echo  $reference_no; ?>" class="form-control " id="reference_no" name="reference_no" placeholder="" >
                  <span id="reference_no_msg" style="display:none" class="text-danger"></span>
                                 </div>
                                 
                              </div>
                              
                           </div>
                           <!-- /.box-body -->
                           
                           <div class="row">
                              <div class="col-md-12">
                                <div class="col-md-12">
                                  <div class="box">
                                    <div class="box-info">
                                      <div class="box-header">
                                        <div class="col-md-7" style="padding-top:4px;">
                                          <h4 style="margin:0;color:#06296e;font-weight:700;"><i class="fa fa-list-alt"></i> <?= ($oper=='return_against_sales') ? 'Invoice Items — Enter Return Quantity &amp; Update Invoice' : 'Invoice Items'; ?></h4>
                                        </div>
                                        <?php if($oper=='return_against_sales') { ?>
                                        <div class="col-md-5 text-right" style="padding-top:2px;">
                                          <button type="button" class="btn btn-xs btn-primary" onclick="fill_all_returnable_qty()" title="Fill Max Returnable Qty for all items"><i class="fa fa-check-square-o"></i> Return All Items</button>
                                          <button type="button" class="btn btn-xs btn-default" onclick="clear_all_return_qty()" title="Reset all return quantities to 0"><i class="fa fa-eraser"></i> Reset to 0</button>
                                        </div>
                                        <?php } ?>
                                      </div>
                                      <div class="box-body">
                                        <div class="table-responsive" style="width: 100%">
                                        <table class="table table-hover table-bordered" style="width:100%" id="sales_table">
                                             <thead class="custom_thead">
                                                <tr class="bg-primary" >
                                                   <th style="width:22%"><?= $this->lang->line('item_name'); ?></th>
                                                   <th class="text-center" style="width:8%">Bought</th>
                                                   <th style="width:17%;min-width:170px;">Return Qty</th>
                                                   <th class="text-center" style="width:7%">Kept</th>
                                                   <th style="width:11%">Unit Price</th> 
                                                   <th style="width:10%">Discount(<?=$CI->currency()?>)</th>
                                                   <th style="width:9%">Tax</th>
                                                   <th style="width:12%">Return Total</th>
                                                   <th style="width:4%">Del</th>
                                                </tr>
                                             </thead>
                                             <tbody>
                                               <?php if($oper=='create_new_return'){ ?>
                                               <tr>
                                                 <td colspan="9" class="text-center text-muted" style="padding:24px;">
                                                   <i class="fa fa-arrow-up"></i> Click <b>Select Sales Invoice</b> above to load all invoices, then choose an Invoice No. to load its sold items for return &amp; update.
                                                 </td>
                                               </tr>
                                               <?php } ?>
                                             </tbody>
                                          </table>
                                      </div>
                                      </div>
                                    </div>
                                  </div>
                                  

                                </div>
                              </div>
                              
                              
                              <!-- LEFT: LIVE INVOICE & BALANCE CALCULATION -->
                              <div class="col-md-6">
                                <div class="box box-solid" style="border:1px solid #cbd5e1; border-radius:6px; margin-bottom:15px;">
                                  <div class="box-header with-border" style="background:#f8fafc;">
                                    <h4 class="box-title" style="font-size:15px;font-weight:700;color:#06296e;"><i class="fa fa-calculator"></i> Return &amp; Invoice Balance Summary</h4>
                                  </div>
                                  <div class="box-body">
                                    <table class="table table-condensed" style="margin-bottom:8px;">
                                      <tbody>
                                        <?php if(!empty($orig_sale)){ ?>
                                        <tr>
                                          <td>1. Active Invoice Total (#<?= htmlspecialchars($sales_code); ?>)</td>
                                          <td class="text-right"><b><?= $CI->currency(); ?> <span id="sum_orig_total"><?= store_number_format($orig_eff_total); ?></span></b></td>
                                        </tr>
                                        <?php } ?>
                                        <tr>
                                          <td><?= !empty($orig_sale) ? '2. Less: Returning Goods Value Now' : 'Returning Goods Value'; ?> <small class="text-muted">(<b class="total_quantity text-success">0</b> pcs)</small></td>
                                          <td class="text-right text-red"><b>- <?= $CI->currency(); ?> <span id="total_amt">0.00</span></b></td>
                                        </tr>
                                        <?php if(!empty($orig_sale)){ ?>
                                        <tr style="background:#f0f7ff;">
                                          <td style="color:#06296e;"><b>3. New Updated Invoice Total</b></td>
                                          <td class="text-right" style="color:#06296e;font-size:16px;"><b><?= $CI->currency(); ?> <span id="sum_new_total"><?= store_number_format($orig_eff_total); ?></span></b></td>
                                        </tr>
                                        <tr>
                                          <td>4. Already Paid by Customer</td>
                                          <td class="text-right text-green"><b><?= $CI->currency(); ?> <span id="sum_orig_paid"><?= store_number_format($orig_eff_paid); ?></span></b></td>
                                        </tr>
                                        <tr id="sum_outcome_row" style="border-top:2px solid #cbd5e1;font-size:15px;">
                                          <td><b id="sum_outcome_label">Remaining Balance Due</b></td>
                                          <td class="text-right"><b id="sum_outcome_val" class="text-red"><?= $CI->currency(store_number_format($orig_due)); ?></b></td>
                                        </tr>
                                        <?php } ?>
                                      </tbody>
                                    </table>

                                    <!-- Hidden calculation fields preserved for form submit -->
                                    <div style="display:none;">
                                      <span id="subtotal_amt">0.00</span>
                                      <span id="other_charges_amt">0.00</span>
                                      <span id="coupon_discount_amt">0.00</span>
                                      <span id="discount_to_all_amt">0.00</span>
                                      <span id="round_off_amt">0.00</span>
                                    </div>

                                    <div class="form-group" style="margin-top:10px;margin-bottom:6px;">
                                      <label for="return_note" class="col-sm-3 control-label">Return Note</label>
                                      <div class="col-sm-9">
                                        <input type="text" class="form-control" id="return_note" name="return_note" value="<?= htmlspecialchars($return_note); ?>" placeholder="Reason for return (optional)...">
                                        <span id="return_note_msg" style="display:none" class="text-danger"></span>
                                      </div>
                                    </div>

                                    <div style="margin-top:6px;">
                                      <a href="javascript:void(0)" onclick="$('#adv_return_charges').slideToggle('fast');" style="font-size:12px;"><i class="fa fa-sliders"></i> Optional: Adjust Charges / Overall Discount</a>
                                    </div>
                                    <div id="adv_return_charges" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed #cbd5e1;">
                                      <div class="form-group">
                                        <label for="other_charges_input" class="col-sm-4 control-label"><?= $this->lang->line('other_charges'); ?></label>
                                        <div class="col-sm-4">
                                          <input type="text" class="form-control text-right only_currency" id="other_charges_input" name="other_charges_input" onkeyup="final_total();" value="<?= $other_charges_input; ?>">
                                        </div>
                                        <div class="col-sm-4">
                                          <select class="form-control" id="other_charges_tax_id" name="other_charges_tax_id" onchange="final_total();" style="width:100%;">
                                            <?= get_tax_select_list($other_charges_tax_id,get_current_store_id());?>
                                          </select>
                                        </div>
                                      </div>
                                      <div class="form-group">
                                        <label for="discount_to_all_input" class="col-sm-4 control-label"><?= $this->lang->line('discount_on_all'); ?></label>
                                        <div class="col-sm-4">
                                          <input type="text" class="form-control text-right only_currency" id="discount_to_all_input" name="discount_to_all_input" onkeyup="enable_or_disable_item_discount();" value="<?= $discount_input; ?>">
                                        </div>
                                        <div class="col-sm-4">
                                          <select class="form-control" onchange="final_total();" id='discount_to_all_type' name="discount_to_all_type">
                                            <option value='in_percentage'>Per%</option>
                                            <option value='in_fixed'>Fixed</option>
                                          </select>
                                        </div>
                                        <script type="text/javascript">
                                          <?php if($discount_type!=''){ ?>
                                            document.getElementById('discount_to_all_type').value='<?= $discount_type; ?>';
                                          <?php }?>
                                        </script>
                                      </div>
                                      <input type="hidden" id="coupon_code" name="coupon_code" value="<?= $coupon_code; ?>">
                                      <span class="coupon_type" style="display:none;">---</span>
                                      <span class="coupon_value" style="display:none;">0.00</span>
                                    </div>
                                  </div>
                                </div>
                              </div>

                              <!-- RIGHT: CLEAR SETTLEMENT (CASH REFUND vs KEEP DUE) -->
                              <div class="col-md-6">
                                <div class="box box-solid" style="border:1px solid #cbd5e1; border-radius:6px; margin-bottom:15px;">
                                  <div class="box-header with-border" style="background:#f8fafc;">
                                    <h4 class="box-title" style="font-size:15px;font-weight:700;color:#06296e;"><i class="fa fa-money"></i> Refund &amp; Due Settlement</h4>
                                  </div>
                                  <div class="box-body">
                                    <!-- Case A: Due Adjustment (no overpay) -->
                                    <div id="settlement_due_box" style="<?= (!empty($orig_sale) && $orig_due > 0) ? '' : 'display:none;'; ?> padding:10px 12px; background:#f0fdf4; border-left:4px solid #00a65a; border-radius:4px; margin-bottom:12px;">
                                      <b style="color:#15803d;"><i class="fa fa-check-circle"></i> Adjusted Against Customer Due (No Cash Refund)</b>
                                      <div id="settlement_due_text" style="font-size:12px;color:#334155;margin-top:4px;">
                                        Enter Return Quantity above to see the updated due amount automatically.
                                      </div>
                                      <label style="margin-top:8px;font-weight:600;font-size:12px;cursor:pointer;">
                                        <input type="checkbox" id="force_manual_refund" onclick="toggle_manual_refund()"> Record a Cash / Bank refund anyway
                                      </label>
                                    </div>

                                    <!-- Case B: Customer Paid -> Choice between Refund Now or Keep as Credit -->
                                    <div id="settlement_refund_choice" style="<?= (!empty($orig_sale) && $orig_due <= 0) ? '' : 'display:none;'; ?> margin-bottom:12px;">
                                      <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">How do you want to settle the refundable amount?</div>
                                      <div class="row">
                                        <div class="col-sm-6">
                                          <label id="card_refund_now" style="display:block;padding:8px 10px;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;background:#fff;">
                                            <input type="radio" id="refund_mode_now" name="refund_mode" value="refund_now" checked onclick="apply_refund_mode()"> <b>Refund Cash / Bank Now</b>
                                            <div style="font-size:11px;color:#64748b;">Give full or partial money back now</div>
                                          </label>
                                        </div>
                                        <div class="col-sm-6">
                                          <label id="card_keep_credit" style="display:block;padding:8px 10px;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;background:#fff;">
                                            <input type="radio" id="refund_mode_credit" name="refund_mode" value="keep_credit" onclick="apply_refund_mode()"> <b>Keep as Customer Due / Credit</b>
                                            <div style="font-size:11px;color:#64748b;">Keep unpaid / pay later</div>
                                          </label>
                                        </div>
                                      </div>
                                    </div>

                                    <div id="refund_payment_fields" style="padding:10px;background:#f8fafc;border-radius:4px;border:1px solid #e2e8f0;<?= (!empty($orig_sale) && $orig_due > 0) ? 'display:none;' : ''; ?>">
                                      <div class="row">
                                        <div class="col-md-4">
                                          <label for="amount">Refund Paid Now (<?= $CI->currency(); ?>)</label>
                                          <input type="text" class="form-control text-right paid_amt only_currency text-bold" id="amount" name="amount" placeholder="0.00" onkeyup="update_settlement_summary()" value="">
                                          <span id="amount_msg" style="display:none" class="text-danger"></span>
                                        </div>
                                        <div class="col-md-4">
                                          <label for="payment_type"><?= $this->lang->line('payment_type'); ?></label>
                                          <select class="form-control" id='payment_type' name="payment_type">
                                            <?php
                                              $q1=$this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                                              if($q1->num_rows()>0){
                                                foreach($q1->result() as $res1){
                                                  $sel = (strcasecmp(trim($res1->payment_type), 'Cash') === 0) ? 'selected' : '';
                                                  echo "<option {$sel} value='".htmlspecialchars($res1->payment_type)."'>".htmlspecialchars($res1->payment_type)."</option>";
                                                }
                                              } else {
                                                echo "<option value=''>None</option>";
                                              }
                                            ?>
                                          </select>
                                          <span id="payment_type_msg" style="display:none" class="text-danger"></span>
                                        </div>
                                        <div class="col-md-4">
                                          <label for="account_id"><?= $this->lang->line('account'); ?></label>
                                          <select class="form-control" id='account_id' name="account_id">
                                            <option value="">-None-</option>
                                            <?= get_accounts_select_list(get_store_details()->default_account_id);?>
                                          </select>
                                          <span id="account_id_msg" style="display:none" class="text-danger"></span>
                                        </div>
                                      </div>
                                      <div style="margin-top:8px;">
                                        <input type="text" class="form-control input-sm" id="payment_note" name="payment_note" placeholder="Payment / Refund note (optional)...">
                                      </div>
                                    </div>

                                    <div id="refund_status_badge" style="margin-top:10px;padding:8px 10px;background:#eef2ff;border-radius:4px;font-size:12px;color:#1e293b;">
                                      Refund Paid Today: <b><?= $CI->currency(); ?> <span id="badge_refund_paid">0.00</span></b> &nbsp;|&nbsp;
                                      Unpaid Return Credit: <b class="text-red"><?= $CI->currency(); ?> <span id="badge_return_due">0.00</span></b>
                                    </div>

                                    <?php if(!empty($return_id)){ ?>
                                    <div style="margin-top:12px;">
                                      <table class="table table-bordered table-condensed" id="payments_table" style="font-size:12px;margin-bottom:0;">
                                        <thead><tr class="bg-gray"><th>#</th><th>Date</th><th>Type</th><th class="text-right">Paid</th><th>Action</th></tr></thead>
                                        <tbody>
                                          <?php
                                            $q3 = $this->db->query("select * from db_salespaymentsreturn where return_id=".(int)$return_id);
                                            if($q3->num_rows()>0){
                                              $pi=1; $total_paid=0;
                                              foreach($q3->result() as $res3){
                                                echo "<tr id='payment_row_{$res3->id}'><td>{$pi}</td><td>".show_date($res3->payment_date)."</td><td>".htmlspecialchars($res3->payment_type)."</td><td class='text-right' id='paid_amt_{$pi}'>".store_number_format($res3->payment)."</td><td class='text-center'><i class='fa fa-trash text-red pointer' onclick='delete_payment({$res3->id})'></i></td></tr>";
                                                $total_paid += $res3->payment; $pi++;
                                              }
                                              echo "<tr class='bg-gray text-bold'><td colspan='3' class='text-right'>Total</td><td class='text-right' data-rowcount='{$pi}' id='paid_amt_tot'>".store_number_format($total_paid)."</td><td></td></tr>";
                                            } else {
                                              echo "<tr><td colspan='5' class='text-center text-muted'>No Previous Payments</td></tr>";
                                            }
                                          ?>
                                        </tbody>
                                      </table>
                                    </div>
                                    <?php } ?>
                                  </div>
                                </div>
                              </div>

                              <?php if($CI->is_sms_enabled()){ ?>
                              <div class="col-xs-12">
                                <div class="checkbox icheck">
                                  <label><input type="checkbox" class="form-control" id="send_sms" name="send_sms"> <?= $this->lang->line('send_sms_to_customer'); ?></label>
                                </div>
                              </div>
                              <?php } ?>
                           </div>
                                       <!-- /.box-body -->
                                    </div>
                                 <!-- /.box -->
                              </div> 
                           </div>
                           
                           <!-- /.box-body -->
                           <div class="box-footer col-sm-12">
                              <center>
                                <?php

                                if($oper=='return_against_sales'){
                                  $btn_id='save';
                                  $btn_name="Confirm Return & Update Invoice";
                                  echo '<input type="hidden" name="sales_id" id="sales_id" value="'.$sales_id.'"/>';
                                }
                                if($oper=='edit_existing_return'){
                                  $btn_id='update';
                                  $btn_name="Update";
                                  echo '<input type="hidden" name="return_id" id="return_id" value="'.$return_id.'"/>';
                                  echo '<input type="hidden" name="sales_id" id="sales_id" value="'.$sales_id.'"/>';
                                }
                                if($oper=='create_new_return'){
                                  $btn_id='create';
                                  $btn_name="Create";
                                }

                                /*if(isset($sales_id)){
                                  $btn_id='update';
                                  $btn_name="Update";
                                  echo '<input type="hidden" name="sales_id" id="sales_id" value="'.$sales_id.'"/>';
                                }
                                else{
                                  $btn_id='save';
                                  $btn_name="Save";
                                }*/

                                ?>
                                 <div class="col-md-3 col-md-offset-3">
                                    <button type="button" id="<?php echo $btn_id;?>" class="btn btn-block btn-success payments_modal" title="Save Data"><?php echo $btn_name;?></button>
                                 </div>
                                 <div class="col-sm-3"><a href="<?= base_url()?>dashboard">
                                    <button type="button" class="btn btn-block btn-warning" title="Go Dashboard">Close</button>
                                  </a>
                                </div>
                              </center>
                           </div>
                           

                           <?= form_close(); ?>
                           <!-- OK END -->
                     </div>
                  </div>
                  <!-- /.box-footer -->
                 
               </div>
               <!-- /.box -->
             </section>
            <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  
 <?php include"footer.php"; ?>
<!-- SOUND CODE -->
<?php include"comman/code_js_sound.php"; ?>
<!-- GENERAL CODE -->
<?php include"comman/code_js.php"; ?>

<script src="<?php echo $theme_link; ?>js/modals.js"></script>
<script src="<?php echo $theme_link; ?>js/modals/modal_item.js"></script>
  <!-- Add the sidebar's background. This div must be placed
       immediately after the control sidebar -->
  <div class="control-sidebar-bg"></div>
</div>
<!-- ./wrapper -->

      <script>
         var origSaleTotal = <?= isset($orig_eff_total) ? round((float)$orig_eff_total, 2) : 0; ?>;
         var origSalePaid  = <?= isset($orig_eff_paid) ? round((float)$orig_eff_paid, 2) : 0; ?>;
         var origSaleDue   = <?= isset($orig_due) ? round((float)$orig_due, 2) : 0; ?>;
         var hasLinkedSale = <?= !empty($orig_sale) ? 'true' : 'false'; ?>;
         var currentSegmentId = <?= isset($seg_id_ctx) ? (int)$seg_id_ctx : 0; ?>;
      </script>
      <script src="<?php echo $theme_link; ?>js/sales-return.js?v=<?= @filemtime(FCPATH.'theme/js/sales-return.js'); ?>"></script>  
      <script src="<?php echo $theme_link; ?>js/ajaxselect/customer_select_ajax.js?v=<?= @filemtime(FCPATH.'theme/js/ajaxselect/customer_select_ajax.js'); ?>"></script>  
      <script>
         $(document).ready(function () {
            if ($("#search_sales_invoice").length) {
               $("#search_sales_invoice").select2({
                  placeholder: "Click to view all invoices or type Invoice No. (e.g. SL8167), Customer Name...",
                  allowClear: true,
                  minimumInputLength: 0,
                  ajax: {
                     url: "<?= base_url('sales_return/ajax_search_sales_invoices'); ?>",
                     dataType: 'json',
                     delay: 150,
                     cache: false,
                     data: function (params) {
                        return {
                           q: params.term || '',
                           customer_id: $("#customer_id").val() || '',
                           segment_id: currentSegmentId || '',
                           page: params.page || 1
                        };
                     },
                     processResults: function (data, params) {
                        params.page = params.page || 1;
                        return {
                           results: data.results || [],
                           pagination: data.pagination || { more: false }
                        };
                     }
                  },
                  templateResult: function (item) {
                     if (!item.id) { return item.text; }
                     var retBadge = item.returned ? ' <span class="label label-warning" style="font-size:10px;">Has Return</span>' : '';
                     var $el = $(
                        '<div style="padding:4px 2px;border-bottom:1px solid #f1f5f9;">' +
                          '<div><b>' + item.sales_code + '</b> &mdash; <span class="text-primary">' + item.sales_date + '</span> &mdash; <b>' + item.customer + '</b>' + (item.mobile ? ' (' + item.mobile + ')' : '') + retBadge + '</div>' +
                          '<div style="font-size:11px;color:#475569;">Total: <b>' + item.total + '</b> | Paid: <b style="color:#00a65a;">' + item.paid + '</b> | Due: <b style="color:#dd4b39;">' + item.due + '</b>' + (item.items ? ' &mdash; <i>' + item.items + '</i>' : '') + '</div>' +
                        '</div>'
                     );
                     return $el;
                  }
               }).on("select2:select", function (e) {
                  var d = e.params.data;
                  if (d && d.id) {
                     var targetUrl = "<?= base_url('sales_return/add/'); ?>" + d.id;
                     var segParam = currentSegmentId || d.segment_id || 0;
                     if (segParam > 0) { targetUrl += "?segment_id=" + segParam; }
                     window.location.href = targetUrl;
                  }
               });
            }
         });
      </script>
      
      <script>
         //Customer Selection Box Search
         function load_customer_select2(){
            var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";
            
            if(customer_id != ""){
               //If has customer id in customer_id variable
               //Then don't load the customer select2
               return false;
            }
            //Load customer select2
            return true;
         }
         function getCustomerSelectionId() {
           return '#customer_id';
         }

         $(document).ready(function () {

            var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";
            if (customer_id !== '') {
               autoLoadFirstCustomer(customer_id);
            }

         });
         //Customer Selection Box Search - END

         function save_operation() {
            <?php if($oper=='edit_existing_return'){ ?>
               return false;
            <?php }else{ ?>
               return true;
            <?php } ?>
         }
         
        var base_url=$("#base_url").val();
        $("#store_id").on("change",function(){
          var store_id=$(this).val();
          $.post(base_url+"sales/get_customers_select_list",{store_id:store_id},function(result){
              $("#customer_id").html('').append(result).select2();
              $("#sales_table > tbody").empty();
              final_total();
          });
          $.post(base_url+"sales/get_tax_select_list",{store_id:store_id},function(result){
              $("#other_charges_tax_id").html('').append(result).select2();
              final_total();
          });
        });

        /*Warehouse*/
        $("#warehouse_id").on("change",function(){
          var warehouse_id=$(this).val();
          $("#sales_table > tbody").empty();
          final_total();
        });
        /*Warehouse end*/
        
         $(".close_btn").on("click",function(){
           if(confirm('Are you sure you want to navigate away from this page?')){
               window.location='<?php echo $base_url; ?>dashboard';
             }
         });
         //Initialize Select2 Elements
             $(".select2").select2();
         //Date picker
             $('.datepicker').datepicker({
               autoclose: true,
            format: 'dd-mm-yyyy',
              todayHighlight: true
             });
          
        /*if($("#warehouse_id").val()==''){
          $("#item_search").attr({
            disabled: true,
          });
          toastr["warning"]("Please Select Warehouse!!");
          failed.currentTime = 0; 
          failed.play();
         
        }*/
         
         /* ---------- CALCULATE TAX -------------*/
        

         function calculate_tax(i){ //i=Row
            set_tax_value(i);

           //Find the Tax type and Tax amount
           var tax_type = $("#tr_tax_type_"+i).val();
           var tax_amount = $("#td_data_"+i+"_11").val();

           var qty=$("#td_data_"+i+"_3").val();
           var sales_price=parseFloat($("#td_data_"+i+"_10").val());
           $("#td_data_"+i+"_4").val(sales_price);
           /*Discounr*/
           var discount_amt=$("#td_data_"+i+"_8").val();
               discount_amt   =(isNaN(parseFloat(discount_amt)))    ? 0 : parseFloat(discount_amt);

           var amt=parseFloat(qty) * sales_price;//Taxable

           var total_amt=amt-discount_amt;
           total_amt = (tax_type=='Inclusive') ? total_amt : parseFloat(total_amt) + parseFloat(tax_amount);
           
           //Set Unit cost
           $("#td_data_"+i+"_9").val('').val(to_Fixed(total_amt));
        
           final_total();
         }
        
         /* ---------- CALCULATE GST END -------------*/

         /*Calculate Coupon Discount Amount*/
         const discount_coupon_tot = function(subtotal) {
             var coupon_value=parseFloat($(".coupon_value").text());
                 coupon_value = isNaN(coupon_value) ? 0 : coupon_value;

             var coupon_type=$(".coupon_type").text();

             var discount_amt =0;
             if(coupon_type!='' && coupon_value>0){
                 if(coupon_type=='Percentage'){
                     discount_amt=(subtotal*coupon_value)/100;
                 }
                 else{//Fixed
                     discount_amt=coupon_value;
                 }
             }
             return discount_amt;
         }

        
         /* ---------- Final Description of amount ------------*/
         function final_total(){
           

           var rowcount=$("#hidden_rowcount").val();
           var subtotal=parseFloat(0);
           
           var other_charges_per_amt=parseFloat(0);
           var other_charges_total_amt=0;
           var taxable=0;
          if($("#other_charges_input").val()!=null && $("#other_charges_input").val()!=''){
             
              other_charges_tax_id =$('option:selected', '#other_charges_tax_id').attr('data-tax');
             other_charges_input=$("#other_charges_input").val();
             if(other_charges_tax_id>0){

               other_charges_per_amt=(other_charges_tax_id * other_charges_input)/100;
             }
             
             taxable=parseFloat(other_charges_per_amt)+parseFloat(other_charges_input);//Other charges input
             other_charges_total_amt=parseFloat(other_charges_per_amt)+parseFloat(other_charges_input);
           }
           else{
             //$("#other_charges_amt").html('0.00');
           }
           

          


         
           var tax_amt=0;
           var actual_taxable=0;
           var total_quantity=0;
         
           for(i=1;i<=rowcount;i++){
         
             if(document.getElementById("td_data_"+i+"_3")){
               //customer_id must exist
               if($("#td_data_"+i+"_3").val()!=null && $("#td_data_"+i+"_3").val()!=''){
                    actual_taxable=actual_taxable+ + +(parseFloat($("#td_data_"+i+"_13").val()) * parseFloat($("#td_data_"+i+"_3").val()));
                    subtotal=subtotal+ + +parseFloat($("#td_data_"+i+"_9").val());
                    if($("#td_data_"+i+"_7").val()>=0){
                      tax_amt=tax_amt+ + +$("#td_data_"+i+"_7").val();
                    }   
                    total_quantity +=parseFloat($("#td_data_"+i+"_3").val());
                }
                   
             }//if end
           }//for end
           
          
          //Show total Sales Quantitys
           $(".total_quantity").html(format_qty(total_quantity));

           //Apply Output on screen
           //subtotal
           if((subtotal!=null || subtotal!='') && (subtotal!=0)){
             
             //subtotal
             $("#subtotal_amt").html(to_Fixed(subtotal));
             
             //other charges total amount
             $("#other_charges_amt").html(to_Fixed(other_charges_total_amt));
             
             //other charges total amount
            

             taxable=taxable+subtotal;
             
              //Calculate Coupon Discount
            var coupon_amt = discount_coupon_tot(taxable);
            taxable-=coupon_amt;


             //discount_to_all_amt
            // if($("#discount_to_all_input").val()!=null && $("#discount_to_all_input").val()!=''){
                 var discount_input=parseFloat($("#discount_to_all_input").val());
                 discount_input = isNaN(discount_input) ? 0 : discount_input;
                 var discount=0;
                 if(discount_input>0){
                     var discount_type=$("#discount_to_all_type").val();
                     if(discount_type=='in_fixed'){
                       taxable-=discount_input;
                       discount=discount_input;
                       //Minus
                     }
                     else if(discount_type=='in_percentage'){
                         discount=(taxable*discount_input)/100;
                        taxable-=discount;
             
                     }
                 }
                 else{
                    //discount += $("#")
                 }
                   discount=parseFloat(discount);
                   
                    $("#discount_to_all_amt").html(to_Fixed(discount));  
                    $("#hidden_discount_to_all_amt").val(to_Fixed(discount));  
             //}
             //subtotal_round=Math.round(taxable);
             subtotal_round=round_off(taxable);//round_off() method custom defined
             subtotal_diff=subtotal_round-taxable;


             $("#coupon_discount_amt").html(to_Fixed(coupon_amt));  

             $("#round_off_amt").html(to_Fixed(subtotal_diff)); 

             $("#total_amt").html(to_Fixed(subtotal_round)); 
             $("#hidden_total_amt").val(to_Fixed(subtotal_round)); 
           }
           else{
             $("#subtotal_amt").html('0.00'); 
             $("#other_charges_amt").html('0.00');
             $("#coupon_discount_amt").html('0.00');
             $("#tax_amt").html('0.00'); 
             $("#discount_to_all_amt").html('0.00');
             $("#hidden_discount_to_all_amt").val('0.00');
             $("#round_off_amt").html('0.00');
             $("#total_amt").html('0.00');
             $("#hidden_total_amt").val('0.00');
           }
           if (typeof update_settlement_ui === 'function') {
             update_settlement_ui();
           }
           
          // adjust_payments();
          //alert("final_total() end");
         }
         /* ---------- Final Description of amount end ------------*/
          
         function removerow(id){//id=Rowid
           
         $("#row_"+id).remove();
         final_total();
         failed.currentTime = 0;
        failed.play();
         }
               
     

    function enable_or_disable_item_discount(){
      /*var discount_input=parseFloat($("#discount_to_all_input").val());
      discount_input = isNaN(discount_input) ? 0 : discount_input;
      if(discount_input>0){
        $(".item_discount").attr({
          'readonly': true,
          'style': 'border-color:red;cursor:no-drop',
        });
      }
      else{
        $(".item_discount").attr({
          'readonly': false,
          'style': '',
        });
      }*/

      var rowcount=$("#hidden_rowcount").val();
      for(k=1;k<=rowcount;k++){
       if(document.getElementById("tr_item_id_"+k)){
         calculate_tax(k);
       }//if end
     }//for end

      //final_total();
    }


    //Sale Items Modal Operations Start
    function show_sales_item_modal(row_id){
      $('#sales_item').modal('toggle');
      $("#popup_tax_id").select2();

      //Find the item details
      var item_name = $("#td_data_"+row_id+"_1").html();
      var tax_type = $("#tr_tax_type_"+row_id).val();
      var tax_id = $("#tr_tax_id_"+row_id).val();
      var description = $("#description_"+row_id).val();

      /*Discount*/
      var item_discount_input = $("#item_discount_input_"+row_id).val();
      var item_discount_type = $("#item_discount_type_"+row_id).val();

      //Set to Popup
      $("#item_discount_input").val(item_discount_input);
      $("#item_discount_type").val(item_discount_type).select2();

      $("#popup_item_name").html(item_name);
      $("#popup_tax_type").val(tax_type).select2();
      $("#popup_tax_id").val(tax_id).select2();
      $("#popup_description").val(description);
      $("#popup_row_id").val(row_id);
    }

    function set_info(){
      var row_id = $("#popup_row_id").val();
      var tax_type = $("#popup_tax_type").val();
      var tax_id = $("#popup_tax_id").val();
      var description = $("#popup_description").val();
      var tax_name = ($('option:selected', "#popup_tax_id").attr('data-tax-value'));
      var tax = parseFloat($('option:selected', "#popup_tax_id").attr('data-tax'));

      /*Discounr*/
      var item_discount_input = $("#item_discount_input").val();
      var item_discount_type = $("#item_discount_type").val();

      //Set it into row 
      $("#item_discount_input_"+row_id).val(item_discount_input);
      $("#item_discount_type_"+row_id).val(item_discount_type);

      $("#tr_tax_type_"+row_id).val(tax_type);
      $("#tr_tax_id_"+row_id).val(tax_id);
      $("#tr_tax_value_"+row_id).val(tax);//%
      $("#description_"+row_id).val(description);
      $("#td_data_"+row_id+"_12").html(tax_name);
      
      calculate_tax(row_id);
      $('#sales_item').modal('toggle');
    }
    function set_tax_value(row_id){
      //get the sales price of the item
      var tax_type = $("#tr_tax_type_"+row_id).val();
      var tax = $("#tr_tax_value_"+row_id).val(); //%
      var qty=$("#td_data_"+row_id+"_3").val();
          qty = (isNaN(qty)) ? 0 :qty;
      var sales_price = parseFloat($("#td_data_"+row_id+"_10").val());
          sales_price = (isNaN(sales_price)) ? 0 :sales_price;
          sales_price = sales_price * qty;

      /*Discount*/
      var item_discount_type = $("#item_discount_type_"+row_id).val();
      var item_discount_input = parseFloat($("#item_discount_input_"+row_id).val());
          item_discount_input = (isNaN(item_discount_input)) ? 0 :item_discount_input;

      //Calculate discount      
      var discount_amt=(item_discount_type=='Percentage') ? ((sales_price) * item_discount_input)/100 : (item_discount_input*qty);
      sales_price-=parseFloat(discount_amt);

      var tax_amount = (tax_type=='Inclusive') ? calculate_inclusive(sales_price,tax) : calculate_exclusive(sales_price,tax);
      
      $("#td_data_"+row_id+"_8").val(to_Fixed(discount_amt));

      $("#td_data_"+row_id+"_11").val(to_Fixed(tax_amount));

    }
    //Sale Items Modal Operations End

      </script>


      <!-- Return against sales Entry -->
      <script type="text/javascript">
        <?php if($oper=='return_against_sales') { ?>
          $(document).ready(function(){
                var base_url='<?= base_url();?>';
                var sales_id='<?= $sales_id;?>';
                $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
                $.post(base_url+"sales_return/sales_list/"+sales_id,{},function(result){
                  //alert(result);
                  $('#sales_table tbody').append(result);
                  $("#hidden_rowcount").val(parseInt(<?=$items_count;?>)+1);
                  success.currentTime = 0;
                  success.play();
                  get_coupon_details();
                  enable_or_disable_item_discount();
                  $(".overlay").remove();
              }); 
             });
        <?php } ?>
      </script>
      <!-- EDIT OPERATIONS -->
      <script type="text/javascript">
         <?php if($oper=='edit_existing_return') { ?> 
             $(document).ready(function(){
                $("#store_id").attr('readonly',true);
                var base_url='<?= base_url();?>';
                var return_id='<?= $return_id;?>';
                $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
                $.post(base_url+"sales_return/return_sales_list/"+return_id,{},function(result){
                  //alert(result);
                  $('#sales_table tbody').append(result);
                  $("#hidden_rowcount").val(parseInt(<?=$items_count;?>)+1);
                  success.currentTime = 0;
                  success.play();
                  get_coupon_details();
                  enable_or_disable_item_discount();
                  $(".overlay").remove();
              }); 
             });
         <?php }?>
      </script>
      <!-- UPDATE OPERATIONS end-->

      <!-- Make sidebar menu hughlighter/selector -->
      <script>$(".<?php echo basename(__FILE__,'.php');?>-active-li").addClass("active");</script>
      
</body>
</html>
