<!DOCTYPE html>
<html>

<head>
<!-- TABLES CSS CODE -->
<?php include"comman/code_css.php"; ?>
<!-- iCheck -->
  <link rel="stylesheet" href="<?php echo $theme_link; ?>plugins/iCheck/square/blue.css">
  <link rel="stylesheet" href="<?= base_url('theme/css/pos.css') ?>">
</head>

<!-- ADD THE CLASS layout-top-nav TO REMOVE THE SIDEBAR. -->
<body class="hold-transition skin-blue sidebar-mini fixed">
<div class="wrapper">
  <?php include"sidebar.php"; ?>

  <?php $css = ($this->session->userdata('language')=='Arabic' || $this->session->userdata('language')=='Urdu') ? 'margin-right: 0 !important;': '';?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper" style="<?=$css;?>">
    <!-- Content Header (Page header) -->
   <!--  <section class="content-header">
      <h1>
        General Form Elements
        <small>Preview</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="#">Forms</a></li>
        <li class="active">General Elements</li>
      </ol>
    </section> -->

    <!-- **********************MODALS***************** -->
    <?php include"modals/modal_customer.php"; ?>
    <?php include"modals/modal_sales_item.php"; ?>
    <?php include"modals/modal_item.php"; ?>
    <?php include"modals/modal_item_or_service.php"; ?>
    
    <?php /*include"modals/modal_service.php";*/ ?>

    
    <!-- **********************MODALS END***************** -->
    <!-- Main content -->
    <section class="content">
      <div class="row">
        <!-- left column -->
        <div class="col-md-7" id="pos_left_col">
         
          <!-- general form elements -->
          <div class="box box-primary">
            <!-- form start -->
            <form class="form-horizontal" id="pos-form" >
            <div class="box-header with-border" style="padding: 8px 12px; display: flex; justify-content: space-between; align-items: center;">
              <h3 class="box-title" style="font-size: 15px; font-weight: bold; color: #06296e; margin: 0; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa fa-shopping-cart"></i> <span>POS Terminal</span>
                <?php if(!empty($_GET['segment_id'])): 
                  $seg_label = get_product_segment_name((int)$_GET['segment_id']);
                  if(!empty($seg_label)): ?>
                    <span class="label label-warning" style="font-size: 12px; font-weight: 600; padding: 3px 8px; border-radius: 3px;"><i class="fa fa-tag"></i> <?= $seg_label ?></span>
                  <?php endif; ?>
                <?php endif; ?>
              </h3>
              <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="btn_toggle_items_grid" class="btn btn-sm btn-info btn-flat" style="font-weight: 600; font-size: 12px; padding: 4px 10px; margin: 0; display: inline-flex; align-items: center; gap: 5px;" title="Toggle Product Grid">
                  <i class="fa fa-columns"></i> <span id="lbl_toggle_grid">Hide Grid</span>
                </button>
                <?php if(isset($sales_id)): ?>
                  <?php if($CI->permissions('sales_add')) { ?>
                    <a href='<?= $base_url;?>pos' class="btn btn-sm btn-primary btn-flat" style="padding: 4px 10px; margin: 0;">New Invoice</a>
                  <?php } ?>
                <?php endif; ?>
              </div>
            </div>
            <!-- /.box-header -->
            
              <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
              <input type="hidden" value='0' id="hidden_rowcount" name="hidden_rowcount">
              <input type="hidden" value='' id="hidden_invoice_id" name="hidden_invoice_id">
              <input type="hidden" value='0' id="pos_amend_sales_id" name="amend_sales_id">
              <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
              <input type="hidden" class="scroll_or_not" value="true">

              
              <input type="hidden" value='' id="walk_in_customer_name" value="<?=get_walk_in_customer_name();?>">
              <input type="hidden" id="pos_segment_id" name="segment_id" value="<?= isset($_GET['segment_id']) ? (int)$_GET['segment_id'] : '' ?>">
              
              <!-- **********************MODALS***************** -->
             <?php include"modals_pos_payment/modal_payments_multi.php"; ?>

             <?php include"modals/modal_terms.php"; ?>

              <!-- ********************** INVOICE DETAILS MODAL ***************** -->
              <div class="modal fade" id="invoice-details-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header header-custom" style="background:#06296e; color:#fff;">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                        <span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title"><i class="fa fa-file-text-o"></i> Invoice Details & Options</h4>
                    </div>
                    <div class="modal-body">
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group" style="padding: 0 10px;">
                            <label for="sales_date">Sales Date</label>
                            <div class="input-group">
                              <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                              <input type="text" class="form-control datepicker" id="sales_date" name="sales_date" value="<?= show_date(date('d-m-Y')); ?>">
                            </div>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group" style="padding: 0 10px;">
                            <label for="due_date">Due Date</label>
                            <div class="input-group">
                              <span class="input-group-addon"><i class="fa fa-calendar-check-o"></i></span>
                              <input type="text" class="form-control datepicker" id="due_date" name="due_date" placeholder="DD-MM-YYYY">
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group" style="padding: 0 10px;">
                            <label for="other_charges_input">Other / Transport Charges</label>
                            <div class="input-group">
                              <span class="input-group-addon"><b>৳</b></span>
                              <input type="text" class="form-control only_currency" id="other_charges_input" name="other_charges_input" value="0" placeholder="0.00" onkeyup="final_total(); adjust_payments();">
                            </div>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group" style="padding: 0 10px;">
                            <label for="pos_print_format">Default Print Format</label>
                            <select class="form-control" id="pos_print_format" onchange="syncPosPrintPref(this.value)">
                              <option value="a4">Full A4 Invoice (210&times;297mm)</option>
                              <option value="half_a4">Half A4 Invoice (অর্ধেক A4)</option>
                              <option value="pos">POS Thermal Slip (80mm)</option>
                            </select>
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group" style="padding: 0 10px;">
                            <label for="sales_note_input">Sales / Delivery Note</label>
                            <textarea class="form-control" id="sales_note_input" name="sales_note" rows="2" placeholder="Enter sales note or delivery instructions..."></textarea>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-primary" data-dismiss="modal"><i class="fa fa-check"></i> Done / OK</button>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ********************** INVOICE DETAILS MODAL END ************* -->

              <!-- ********************** AMENDMENT REFUND SETTLEMENT MODAL ***************** -->
              <div class="modal fade" id="amend-refund-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header" style="background:#b45309;color:#fff;">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;"><span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title"><i class="fa fa-undo"></i> Invoice Return / Refund Settlement</h4>
                    </div>
                    <div class="modal-body">
                      <div style="display:flex;justify-content:space-between;background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;padding:10px 12px;margin-bottom:12px;">
                        <div><small class="text-muted">Orig. Paid (Held)</small><br><b id="ar_orig_paid" style="font-size:15px;">0.00</b></div>
                        <div><small class="text-muted">New Updated Total</small><br><b id="ar_new_total" style="font-size:15px;">0.00</b></div>
                        <div><small class="text-muted">Refundable to Customer</small><br><b id="ar_refundable" class="text-green" style="font-size:16px;">0.00</b></div>
                      </div>

                      <div class="row" style="margin-bottom:10px;">
                        <div class="col-sm-6">
                          <label id="ar_card_now" style="display:block;padding:8px 10px;border:1px solid #0284c7;border-radius:4px;cursor:pointer;background:#f0f9ff;">
                            <input type="radio" id="ar_mode_now" name="amend_refund_mode" value="refund_now" checked> <b>Refund Cash / Bank Now</b>
                            <div style="font-size:11px;color:#64748b;">Give full or partial money back now</div>
                          </label>
                        </div>
                        <div class="col-sm-6">
                          <label id="ar_card_credit" style="display:block;padding:8px 10px;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;background:#fff;">
                            <input type="radio" id="ar_mode_credit" name="amend_refund_mode" value="keep_credit"> <b>Keep as Customer Credit</b>
                            <div style="font-size:11px;color:#64748b;">Keep unpaid / pay later</div>
                          </label>
                        </div>
                      </div>

                      <div id="ar_payment_fields" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;padding:10px;">
                        <div class="row">
                          <div class="col-sm-4">
                            <label for="amend_refund_amount">Refund Paid Now (<?= $CI->currency(); ?>)</label>
                            <input type="text" class="form-control only_currency text-right text-bold" id="amend_refund_amount" name="amend_refund_amount" value="0.00" onkeyup="update_amend_refund_summary()">
                          </div>
                          <div class="col-sm-4">
                            <label for="amend_refund_payment_type">Payment Type</label>
                            <select class="form-control" id="amend_refund_payment_type" name="amend_refund_payment_type">
                              <?php
                                $pq1 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                                if($pq1->num_rows() > 0){
                                  foreach($pq1->result() as $pr1){
                                    $sel = (strcasecmp(trim($pr1->payment_type), 'Cash') === 0) ? 'selected' : '';
                                    echo "<option {$sel} value='".htmlspecialchars($pr1->payment_type)."'>".htmlspecialchars($pr1->payment_type)."</option>";
                                  }
                                } else {
                                  echo "<option value='Cash'>Cash</option>";
                                }
                              ?>
                            </select>
                          </div>
                          <div class="col-sm-4">
                            <label for="amend_refund_account_id">Account</label>
                            <select class="form-control" id="amend_refund_account_id" name="amend_refund_account_id">
                              <option value="">-None-</option>
                              <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                            </select>
                          </div>
                        </div>
                        <div style="margin-top:8px;">
                          <label for="amend_refund_amount">Notes &amp; Options</label>
                        </div>
                      </div>

                      <div style="margin-top:8px;">
                        <label for="amend_refund_note" style="font-size:12px; color:#334155;">Return / Refund Note (saved on Return &amp; Invoice)</label>
                        <input type="text" class="form-control input-sm" id="amend_refund_note" name="amend_refund_note" placeholder="Write return reason, condition, or refund note (optional)...">
                      </div>

                      <div style="margin-top:10px;padding:6px 10px;background:#eef2ff;border-radius:4px;font-size:12px;">
                        Refund Paid Today: <b id="ar_badge_paid">0.00</b> &nbsp;|&nbsp; Pay Later Credit Due: <b id="ar_badge_credit" class="text-red">0.00</b>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                      <button type="button" id="btn_confirm_amend_refund" class="btn btn-success"><i class="fa fa-check"></i> Apply Settlement (Save at Bottom)</button>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ********************** AMENDMENT REFUND SETTLEMENT MODAL END ************* -->

              <!-- ********************** STANDALONE COLLECT PREVIOUS DUE MODAL ***************** -->
              <div class="modal fade" id="collect-due-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header" style="background:#047857;color:#fff;">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;"><span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title"><i class="fa fa-money"></i> Collect Previous / Old Due Payment</h4>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" id="cdm_customer_id" value="0">
                      <div style="display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:4px;padding:10px 12px;margin-bottom:12px;">
                        <div>
                          <small class="text-muted">Customer</small><br>
                          <b id="cdm_customer_name" style="font-size:15px;">-</b>
                        </div>
                        <div class="text-right">
                          <small class="text-muted">Current Previous Due</small><br>
                          <b id="cdm_live_due" class="text-red" style="font-size:16px;">0.00</b>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="cdm_amount">Amount Receiving Now (<?= $CI->currency(); ?>) *</label>
                            <input type="text" class="form-control only_currency text-right text-bold" id="cdm_amount" placeholder="0.00" onkeyup="update_cdm_remaining()">
                          </div>
                        </div>
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="cdm_payment_date">Payment Date</label>
                            <input type="text" class="form-control datepicker" id="cdm_payment_date" value="<?= show_date(date('d-m-Y')); ?>">
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="cdm_payment_type">Payment Type *</label>
                            <select class="form-control" id="cdm_payment_type">
                              <?php
                                $pq_cdm = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                                if($pq_cdm->num_rows() > 0){
                                  foreach($pq_cdm->result() as $pr_c){
                                    $sel_c = (strcasecmp(trim($pr_c->payment_type), 'Cash') === 0) ? 'selected' : '';
                                    echo "<option {$sel_c} value='".htmlspecialchars($pr_c->payment_type)."'>".htmlspecialchars($pr_c->payment_type)."</option>";
                                  }
                                } else {
                                  echo "<option value='Cash'>Cash</option>";
                                }
                              ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="cdm_account_id">Account</label>
                            <select class="form-control" id="cdm_account_id">
                              <option value="">-None-</option>
                              <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                            </select>
                          </div>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="cdm_note">Payment Note (Optional)</label>
                        <input type="text" class="form-control input-sm" id="cdm_note" placeholder="e.g., Old due deposit received in cash...">
                      </div>
                      <div style="padding:6px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;font-size:12px;">
                        Remaining Due After Payment: <b id="cdm_remaining_due" class="text-primary">0.00</b>
                        <span class="pull-right text-muted">Allocated FIFO to oldest unpaid invoices</span>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                      <button type="button" id="btn_submit_collect_due" class="btn btn-success"><i class="fa fa-check"></i> Save Due Payment &amp; View Invoices</button>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ********************** STANDALONE COLLECT PREVIOUS DUE MODAL END ************* -->

              <!-- ********************** STANDALONE PAY CUSTOMER RETURN REFUND MODAL ***************** -->
              <div class="modal fade" id="pay-refund-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header" style="background:#b45309;color:#fff;">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;"><span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title"><i class="fa fa-reply"></i> Pay Back Customer Refund Credit (Pay Later Settlement)</h4>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" id="prm_customer_id" value="0">
                      <input type="hidden" id="prm_sales_id" value="0">
                      <div style="display:flex;justify-content:space-between;align-items:center;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:10px 12px;margin-bottom:12px;">
                        <div>
                          <small class="text-muted">Customer</small><br>
                          <b id="prm_customer_name" style="font-size:15px;">-</b>
                        </div>
                        <div class="text-right">
                          <small class="text-muted">Shop Owes Refund Credit</small><br>
                          <b id="prm_credit_due" style="font-size:16px; color:#b45309;">0.00</b>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="prm_amount">Refund Paying Now (<?= $CI->currency(); ?>) *</label>
                            <input type="text" class="form-control only_currency text-right text-bold" id="prm_amount" placeholder="0.00" onkeyup="update_prm_remaining()">
                          </div>
                        </div>
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="prm_payment_date">Refund Date</label>
                            <input type="text" class="form-control datepicker" id="prm_payment_date" value="<?= show_date(date('d-m-Y')); ?>">
                          </div>
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="prm_payment_type">Payment Type *</label>
                            <select class="form-control" id="prm_payment_type">
                              <?php
                                $pq_prm = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                                if($pq_prm->num_rows() > 0){
                                  foreach($pq_prm->result() as $pr_r){
                                    $sel_r = (strcasecmp(trim($pr_r->payment_type), 'Cash') === 0) ? 'selected' : '';
                                    echo "<option {$sel_r} value='".htmlspecialchars($pr_r->payment_type)."'>".htmlspecialchars($pr_r->payment_type)."</option>";
                                  }
                                } else {
                                  echo "<option value='Cash'>Cash</option>";
                                }
                              ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-sm-6">
                          <div class="form-group">
                            <label for="prm_account_id">Account</label>
                            <select class="form-control" id="prm_account_id">
                              <option value="">-None-</option>
                              <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                            </select>
                          </div>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="prm_note">Refund Note (Optional)</label>
                        <input type="text" class="form-control input-sm" id="prm_note" placeholder="e.g., Paid back earlier return balance in cash...">
                      </div>
                      <div style="padding:6px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:4px;font-size:12px;">
                        Remaining Unpaid Refund Credit: <b id="prm_remaining_due" class="text-primary">0.00</b>
                        <span class="pull-right text-muted">Settles oldest unpaid return slips FIFO</span>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                      <button type="button" id="btn_submit_pay_refund" class="btn btn-warning"><i class="fa fa-check"></i> Confirm Refund Payment &amp; View Invoices</button>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ********************** STANDALONE PAY CUSTOMER RETURN REFUND MODAL END ************* -->

              <datalist id="pos_return_reason_list">
                <option value="Damaged / Defective">
                <option value="Wrong Size / Model">
                <option value="Not Matching Requirement">
                <option value="Customer Changed Mind">
                <option value="Quality / Leakage Issue">
              </datalist>

              <!-- ********************** ATTACH CUSTOMER FOR DUE SALE MODAL ***************** -->
              <div class="modal fade" id="due-customer-prompt-modal" tabindex='-1'>
                <div class="modal-dialog modal-sm" style="width:420px; max-width:95%;">
                  <div class="modal-content">
                    <div class="modal-header" style="background:#d97706;color:#fff;">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;"><span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title"><i class="fa fa-user-plus"></i> Customer Required for Credit / Due</h4>
                    </div>
                    <div class="modal-body">
                      <p style="font-size:12px; color:#334155; margin-bottom:10px;">
                        This invoice is currently set to <b>Walk-in customer</b>. Enter the customer's <b>Mobile #</b> below to attach them (or create a new customer) for Credit / Due:
                      </p>
                      <div class="form-group">
                        <label for="dcp_mobile_input">Customer Mobile # *</label>
                        <div class="input-group">
                          <span class="input-group-addon"><i class="fa fa-phone text-green"></i></span>
                          <input type="text" class="form-control" id="dcp_mobile_input" placeholder="e.g. 017XXXXXXXX..." autocomplete="off">
                        </div>
                      </div>
                      <div id="dcp_status" style="font-size:11px; min-height:16px; color:#64748b;"></div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                      <button type="button" id="btn_dcp_find_attach" class="btn btn-warning"><i class="fa fa-check"></i> Find / Add Customer &amp; Continue</button>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ********************** ATTACH CUSTOMER FOR DUE SALE MODAL END ************* -->

              <!-- **********************MODALS END***************** -->
              <!-- **********************MODALS***************** -->
              <div class="modal fade" id="discount-modal" tabindex='-1'>
                <div class="modal-dialog">
                  <div class="modal-content">
                    <div class="modal-header">
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span></button>
                      <h4 class="modal-title">Set Discount</h4>
                    </div>
                    <div class="modal-body">
                      
                        <div class="row">
                          <div class="col-md-6">
                            <div class="box-body">
                              <div class="form-group">
                                <label for="discount_input">Discount</label>
                                <input type="text" class="form-control" id="discount_input" name="discount_input" placeholder="" value="0">
                              </div>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="box-body">
                              <div class="form-group">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" id='discount_type' name="discount_type">
                                  <option value='in_percentage'>Per%</option>
                                  <option value='in_fixed'>Fixed</option>
                                </select>
                              </div>
                            </div>
                          </div>
                        </div>
                     
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
                      <button type="button" class="btn btn-primary discount_update">Update</button>
                    </div>
                  </div>
                  <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
              </div>
              <!-- /.modal -->
              <!-- **********************MODALS END***************** -->
              <div class="box-body">                
              <!-- Store Code -->
              <?php $store_id=''; ?>
            <?php 
             /*if(store_module() && is_admin()) {$this->load->view('store/store_code',array('show_store_select_box_2'=>true,'store_id'=>$store_id)); }else{*/
                echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
              /*}*/
              ?>
            <!-- Store Code end -->

              <!-- Quick Customer Mobile & Invoice Amendment Lookup Bar -->
              <div class="row" style="margin-bottom: 8px; padding: 6px 4px 4px 4px; background: #f8fafc; border: 1px solid #dbeafe; border-radius: 4px; margin-left: 0; margin-right: 0;">
                <div class="col-md-6" style="padding-left: 4px; padding-right: 6px;">
                  <div class="input-group input-group-sm" data-toggle="tooltip" title="Type Customer Mobile # (Auto-finds customer or opens Add New)">
                    <span class="input-group-addon" style="background:#ecfdf5; border-color:#a7f3d0;"><i class="fa fa-phone text-green"></i></span>
                    <input type="text" class="form-control" id="pos_mobile_lookup" placeholder="Customer Mobile # (Auto Find / Add)..." autocomplete="off" style="border-color:#a7f3d0; font-weight:600;">
                    <span class="input-group-addon pointer" data-toggle="modal" data-target="#customer-modal" title="Add New Customer Manually" style="background:#fff; border-color:#a7f3d0;"><i class="fa fa-user-plus text-primary"></i></span>
                  </div>
                  <div id="pos_mobile_status" style="font-size:11px; min-height:18px; margin-top:3px; color:#475569;">
                    Customer: <b id="pos_cust_badge_name">Walk-in customer</b> &nbsp;|&nbsp; <?= $this->lang->line('previous_due'); ?>: <b class="customer_previous_due text-red"><?=store_number_format(0)?></b>
                  </div>
                </div>
                <div class="col-md-6" style="padding-left: 6px; padding-right: 4px; <?= !$CI->permissions('pos_amendment') ? 'display:none;' : ''; ?>">
                  <div class="input-group input-group-sm" data-toggle="tooltip" title="Search &amp; Load Existing Invoice to Return, Add Items, or Collect Due">
                    <span class="input-group-addon" style="background:#eff6ff; border-color:#bfdbfe;"><i class="fa fa-file-text-o text-primary"></i></span>
                    <select class="form-control" id="pos_invoice_lookup" style="width: 100%;"></select>
                    <span class="input-group-btn" id="pos_amend_clear_wrap" style="display:none;">
                      <button type="button" id="btn_pos_amend_clear" class="btn btn-danger btn-flat" title="Exit Invoice Edit &amp; Start New Sale"><i class="fa fa-times"></i></button>
                    </span>
                  </div>
                  <div style="font-size:11px; min-height:18px; margin-top:3px; color:#64748b;">Select Invoice # to Return/Add, OR use <b>Collect Old Due</b> when paying old balance</div>
                </div>
              </div>

              <!-- Hidden Customer Select2 preserved for internal POS scripts -->
              <div style="display:none;">
                <select class="form-control select2" id="customer_id" name="customer_id" style="width: 100%;"></select>
                <span class="customer_points text-success" style="display: none;"></span>
              </div>

              <div class="row" style="margin-bottom: 6px;">
                <div class="col-md-4">
                  <div class="input-group input-group-sm" data-toggle="tooltip" title="Warehouse">
                    <span class="input-group-addon" ><i class="fa fa-building text-red"></i></span>
                     <select class="form-control select2" id="warehouse_id" name="warehouse_id" style="width: 100%;">
                          <?= get_warehouse_select_list($warehouse_id,get_current_store_id()); ?>
                      </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="input-group input-group-sm" data-toggle="tooltip" title="Invoice Initial Code">
                    <span class="input-group-addon"><i class="fa fa-th-list"></i></span>
                    <input type="text" class="form-control" placeholder="Code" id="init_code" name="init_code" value="<?= $init_code ?>">
                  </div>
                </div>
                <div class="col-md-1" style="padding-left:0;">
                  <input type="text" class="form-control input-sm" data-toggle="tooltip" title="Invoice Count ID" placeholder="#" id="count_id" name="count_id" value="<?= $count_id ?>">
                </div>
                <div class="col-md-5">
                  <div class="input-group input-group-sm" data-toggle="tooltip" title="Select / Scan Items">
                    <span class="input-group-addon" ><i class="fa fa-barcode"></i></span>
                     <input type="text" class="form-control" placeholder="Item name / Barcode / Itemcode..." id="item_search">
                     <span class="input-group-addon pointer show_item_service" title="New Item?"><i class="fa fa-plus text-primary"></i></span>
                  </div>
                </div>
              </div><!-- row end -->
             
              <!-- Active Invoice Amendment Header Card -->
              <div id="pos_amend_banner" style="display:none; margin-bottom:6px; background:#fff; border:1px solid #93c5fd; border-left:4px solid #1d4ed8; border-radius:4px; padding:7px 10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; border-bottom:1px solid #e2e8f0; padding-bottom:5px; margin-bottom:5px;">
                  <div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                    <a href="#" target="_blank" class="label label-primary" style="font-size:13px; padding:4px 8px; text-decoration:none; color:#fff;" id="amend_lbl_code" title="Open Invoice &amp; Full Customer Invoice History in New Tab">#SL...</a>
                    <span class="label label-info" style="font-size:11px;" id="amend_lbl_date"></span>
                    <span style="font-weight:600; color:#1e293b;" id="amend_lbl_customer"></span>
                    <a href="#" target="_blank" id="amend_all_invoices_link" class="btn btn-xs btn-info btn-flat" title="Browse All Customer Invoices (Prev/Next &amp; Print)"><i class="fa fa-history"></i> All Invoices</a>
                    <button type="button" onclick="handle_banner_due_action()" id="btn_banner_pay_due" class="btn btn-xs btn-success btn-flat" style="display:none; font-weight:600;" title="Collect Due / Pay Balance"><i class="fa fa-money"></i> Collect Due / Pay</button>
                    <button type="button" onclick="open_amendment_settlement('refund_now')" id="btn_banner_pay_refund" class="btn btn-xs btn-warning btn-flat" style="display:none;" title="Shop Pays Refund Back to Customer"><i class="fa fa-reply"></i> Pay Refund to Customer</button>
                  </div>
                  <button type="button" onclick="exit_amendment_mode(false)" class="btn btn-xs btn-default btn-flat"><i class="fa fa-times text-danger"></i> Exit to New Sale</button>
                </div>
                <div class="row" style="font-size:12px;">
                  <div class="col-xs-3"><span class="text-muted">Orig. Net Total</span><br><b style="font-size:14px;" id="amend_lbl_orig_net">0.00</b> <span id="amend_lbl_orig_due_tag" style="font-size:10px; display:block;"></span></div>
                  <div class="col-xs-3"><span class="text-muted">Paid Held</span><br><b style="font-size:14px; color:#00a65a;" id="amend_lbl_paid_held">0.00</b></div>
                  <div class="col-xs-3"><span class="text-muted">New Updated Total</span><br><b style="font-size:14px; color:#06296e;" id="amend_lbl_new_total">0.00</b></div>
                  <div class="col-xs-3"><span class="text-muted">Settlement Balance</span><br><b style="font-size:14px;" id="amend_lbl_diff">Even (0.00)</b></div>
                </div>
                <div class="row" style="margin-top:5px;">
                  <div class="col-xs-12">
                    <div class="input-group input-group-sm">
                      <span class="input-group-addon" style="background:#fef3c7; border-color:#fcd34d; color:#92400e; font-weight:600;"><i class="fa fa-sticky-note-o"></i> Return / Update Note</span>
                      <input type="text" class="form-control" id="amend_banner_note" name="amend_banner_note" placeholder="Write return reason, exchange detail, or payment note (saved on return &amp; invoice)..." style="border-color:#fcd34d;">
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-12">
                  <div class="form-group" style="margin-bottom: 4px;">
                    <div class="col-sm-12" style="overflow-y:auto; max-height: 230px; min-height: 120px; border:1px solid #337ab7; padding:0;" >
                      <table class="table table-condensed table-bordered items_table" style="margin-bottom:0; width:100%;">
                        <thead class="bg-gray" style="background:#06296e; color:#fff;">
                          <tr style="height: 32px;">
                            <th style="width: 30%; min-width: 130px; color:#fff; vertical-align: middle;"><?= $this->lang->line('item_name'); ?></th>
                            <th style="width: 7%; min-width: 42px; text-align: center; color:#fff; vertical-align: middle;"><?= $this->lang->line('stock'); ?></th>
                            <th style="width: 14%; min-width: 85px; text-align: center; color:#fff; vertical-align: middle;"><?= $this->lang->line('quantity'); ?></th>
                            <th class="amend-col" style="display:none; width: 13%; min-width: 90px; text-align: center; color:#fff; background:#991b1b; vertical-align: middle;">Return Qty</th>
                            <th style="width: 11%; min-width: 70px; text-align: right; color:#fff; vertical-align: middle;"><?= $this->lang->line('price'); ?></th>
                            <th style="width: 7%; min-width: 48px; text-align: right; color:#fff; vertical-align: middle;"><?= $this->lang->line('discount'); ?></th>
                            <th style="width: 6%; min-width: 42px; text-align: right; color:#fff; vertical-align: middle;"><?= $this->lang->line('tax'); ?></th>
                            <th style="width: 11%; min-width: 78px; text-align: right; color:#fff; vertical-align: middle;"><?= $this->lang->line('subtotal'); ?></th>
                            <th style="width: 3%; min-width: 24px; text-align: center; color:#fff; vertical-align: middle;"><i class="fa fa-trash"></i></th>
                          </tr>
                        </thead>
                        <tbody id="pos-form-tbody" style="font-size: 13px; font-weight: normal;">
                          <!-- body code -->
                        </tbody>        
                        <tfoot>
                          <!-- footer code -->
                        </tfoot>              
                      </table>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                 <!-- SMS Sender while saving -->
                      <?php 
                         //Change Return
                          $send_sms_checkbox='disabled';
                          if($CI->is_sms_enabled()){
                            if(!isset($sales_id)){
                              $send_sms_checkbox='checked';  
                            }else{
                              $send_sms_checkbox='';
                            }
                          }

                    ?>
                   
                    <div class="col-md-12">
                      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; margin-top: 4px; margin-bottom: 6px;">
                        <!-- Left: SMS Checkbox -->
                        <div style="display: flex; align-items: center;">
                          <label style="margin: 0; font-weight: normal; cursor: pointer; display: inline-flex; align-items: center; font-size: 13px; color: #333;">
                            <input type="checkbox" <?=$send_sms_checkbox;?> id="send_sms" name="send_sms" style="margin: 0 6px 0 0; vertical-align: middle;">
                            <span><?= $this->lang->line('send_sms_to_customer'); ?></span>
                            <i class="fa fa-info-circle text-muted hover-q" style="margin-left: 5px; cursor: pointer;" data-container="body" data-toggle="popover" data-placement="top" data-content="If checkbox is Disabled, enable SMS API from settings. Walk-in customers will not receive SMS." data-html="true" data-trigger="hover" title="Send SMS Info"></i>
                          </label>
                        </div>

                        <!-- Center: Paper Size Selector (Full A4 / Half A4 / POS Slip) -->
                        <div style="display: flex; align-items: center; gap: 6px;">
                          <span style="font-size: 12px; font-weight: 600; color: #475569;"><i class="fa fa-print"></i> Print:</span>
                          <div class="btn-group btn-group-xs" id="pos_print_pref_btns" role="group" aria-label="Invoice Paper Size">
                            <button type="button" class="btn btn-primary pos-print-pref-btn" data-pref="a4" onclick="syncPosPrintPref('a4')" title="Print on Full A4 Paper">Full A4</button>
                            <button type="button" class="btn btn-default pos-print-pref-btn" data-pref="half_a4" onclick="syncPosPrintPref('half_a4')" title="Print on Half A4 Paper (210x148.5mm)">Half A4</button>
                            <button type="button" class="btn btn-default pos-print-pref-btn" data-pref="pos" onclick="syncPosPrintPref('pos')" title="Print on 80mm POS Slip">80mm</button>
                          </div>
                        </div>

                        <!-- Right: Action Links -->
                        <div style="display: flex; align-items: center; gap: 18px;">
                          <span class="control-label hide div2 text-blue" style="margin: 0; font-size: 12px;">
                            <?= $this->lang->line('couponApplied'); ?>: <span class="coupon_value">0.00 </span> <span class="coupon_type"></span>
                          </span>

                          <a href="javascript:void(0);" class="text-primary pointer" data-toggle="modal" data-target="#invoice-details-modal" style="font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;" title="Sales Date, Due Date, Transport Charges & Note">
                            <i class="fa fa-file-text-o"></i> <span>Invoice Details</span>
                          </a>

                          <a href="javascript:void(0);" class="text-muted pointer" data-toggle="modal" data-target="#terms-modal" style="font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;" title="<?= $this->lang->line('edit_invoice_tc')?>">
                            <i class="fa fa-list-alt"></i> <span>T&C</span>
                          </a>
                        </div>
                      </div>
                    </div>
                </div>
           
              <!-- Inline Amendment Settlement & Deposit Strip (Shown when an existing invoice is loaded) -->
              <div id="pos_amend_settlement_bar" style="display:none; margin:4px 0 6px 0; padding:8px 10px; background:#f8fafc; border:1px solid #93c5fd; border-left:4px solid #047857; border-radius:4px;">
                <!-- Collect / Deposit Panel (Invoice Balance Due + Old Due) -->
                <div id="pas_collect_panel" style="display:none;">
                  <div class="row" style="align-items:center;">
                    <div id="pas_inv_pay_wrap" class="col-md-12" style="display:none; margin-bottom:4px;">
                      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                        <span class="label label-danger" style="font-size:11px; padding:4px 7px;">Payable: <b id="pas_lbl_payable">0.00</b></span>
                        <label style="margin:0; font-weight:600;">Pay Now:</label>
                        <div class="input-group input-group-sm" style="width:140px;">
                          <input type="text" class="form-control text-right text-bold only_currency" id="inline_amend_pay_amt" value="0.00" placeholder="0.00">
                          <span class="input-group-btn"><button type="button" id="btn_inline_full_pay" class="btn btn-success btn-flat" title="Fill Full Payable">Full</button></span>
                        </div>
                        <select class="form-control input-sm" id="inline_amend_pay_type" style="width:110px;">
                          <?php
                            $pq_in1 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                            if($pq_in1->num_rows() > 0){
                              foreach($pq_in1->result() as $pr_i1){
                                $sel_i1 = (strcasecmp(trim($pr_i1->payment_type), 'Cash') === 0) ? 'selected' : '';
                                echo "<option {$sel_i1} value='".htmlspecialchars($pr_i1->payment_type)."'>".htmlspecialchars($pr_i1->payment_type)."</option>";
                              }
                            } else { echo "<option value='Cash'>Cash</option>"; }
                          ?>
                        </select>
                        <select class="form-control input-sm" id="inline_amend_pay_acc" style="width:110px;">
                          <option value="">-Account-</option>
                          <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                        </select>
                        <label style="margin:0; font-weight:600; color:#92400e;">Extra Discount (৳):</label>
                        <input type="text" class="form-control input-sm text-right only_currency" id="inline_amend_discount" style="width:82px; border-color:#fcd34d;" value="0" placeholder="0.00" title="Extra Discount / Waiver Given Today (৳)">
                        <span id="pas_inv_pay_hint" style="font-size:11px; color:#475569;"></span>
                      </div>
                    </div>

                    <div id="pas_old_due_wrap" class="col-md-12" style="display:none;">
                      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                        <span class="label label-warning" style="font-size:11px; padding:4px 7px;">Prev. Customer Due: <b id="pas_lbl_old_due">0.00</b></span>
                        <label style="margin:0; font-weight:600;">Deposit Old Due:</label>
                        <div class="input-group input-group-sm" style="width:140px;">
                          <input type="text" class="form-control text-right text-bold only_currency" id="inline_amend_old_due" value="0.00" placeholder="0.00">
                          <span class="input-group-btn"><button type="button" id="btn_inline_full_old_due" class="btn btn-warning btn-flat" title="Fill Full Old Due">All</button></span>
                        </div>
                        <select class="form-control input-sm" id="inline_old_due_type" style="width:110px;">
                          <?php
                            $pq_in2 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                            if($pq_in2->num_rows() > 0){
                              foreach($pq_in2->result() as $pr_i2){
                                $sel_i2 = (strcasecmp(trim($pr_i2->payment_type), 'Cash') === 0) ? 'selected' : '';
                                echo "<option {$sel_i2} value='".htmlspecialchars($pr_i2->payment_type)."'>".htmlspecialchars($pr_i2->payment_type)."</option>";
                              }
                            } else { echo "<option value='Cash'>Cash</option>"; }
                          ?>
                        </select>
                        <select class="form-control input-sm" id="inline_old_due_acc" style="width:120px;">
                          <option value="">-Account-</option>
                          <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Refund Settlement Panel (When Customer Returns / Overpaid) -->
                <div id="pas_refund_panel" style="display:none;">
                  <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                    <span class="label label-success" style="font-size:11px; padding:4px 7px;">Refundable: <b id="pas_lbl_refundable">0.00</b></span>
                    <label style="margin:0; cursor:pointer; font-weight:600;"><input type="radio" name="inline_refund_mode" id="pas_rm_now" value="refund_now" checked> Refund Now</label>
                    <label style="margin:0; cursor:pointer; font-weight:600;"><input type="radio" name="inline_refund_mode" id="pas_rm_credit" value="keep_credit"> Pay Later (Credit)</label>
                    <div id="pas_refund_amt_wrap" style="display:inline-flex; align-items:center; gap:6px;">
                      <input type="text" class="form-control input-sm text-right text-bold only_currency" id="inline_amend_refund_amt" style="width:95px;" value="0.00">
                      <select class="form-control input-sm" id="inline_amend_refund_type" style="width:100px;">
                        <?php
                          $pq_in3 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                          if($pq_in3->num_rows() > 0){
                            foreach($pq_in3->result() as $pr_i3){
                              $sel_i3 = (strcasecmp(trim($pr_i3->payment_type), 'Cash') === 0) ? 'selected' : '';
                              echo "<option {$sel_i3} value='".htmlspecialchars($pr_i3->payment_type)."'>".htmlspecialchars($pr_i3->payment_type)."</option>";
                            }
                          } else { echo "<option value='Cash'>Cash</option>"; }
                        ?>
                      </select>
                      <select class="form-control input-sm" id="inline_amend_refund_acc" style="width:110px;">
                        <option value="">-Account-</option>
                        <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                      </select>
                    </div>
                    <span style="font-size:11px; color:#334155;">Paid: <b id="pas_lbl_ref_paid">0.00</b> | Pay Later Due: <b id="pas_lbl_ref_credit" class="text-red">0.00</b></span>
                    <button type="button" onclick="open_amendment_settlement('refund_now')" class="btn btn-xs btn-default btn-flat" title="Open Refund Settlement Popup"><i class="fa fa-sliders"></i> Popup</button>
                  </div>
                </div>

                <!-- Even / Ready Status -->
                <div id="pas_even_panel" style="display:none; font-size:11px; color:#475569;">
                  <i class="fa fa-check-circle text-green"></i> <b>Settled (0.00 balance):</b> Adjust <b>Return Qty</b>, add new products, or write a note, then click <b>Save &amp; Update</b> below to generate invoice.
                </div>
              </div>

              </div>
              <!-- /.box-body -->

              <div class="box-footer bg-gray">
                <div class="row">
                  <div class="col-md-3 text-right">
                          <label> <?= $this->lang->line('quantity'); ?>:</label><br>
                          <span class="text-bold tot_qty"></span>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('total_amount'); ?>:</label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_amt text-bold"></span>');?>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('total_discount'); ?>:<a class="fa fa-pencil-square-o cursor-pointer" data-toggle="modal" data-target="#discount-modal"></a></label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_disc text-bold"></span>');?>
                  </div>
                  <div class="col-md-3 text-right">
                          <label><?= $this->lang->line('grand_total'); ?>:</label><br>
                          <?= $CI->currency('<span style="font-size: 19px;" class="tot_grand text-bold"></span>');?>
                  </div>
                </div>
               
               <div class="row">
                
                  <?php if(isset($sales_id)){ $btn_id='update';$btn_name="Cash"; ?>
                    <input type="hidden" name="sales_id" id="sales_id" value="<?php echo $sales_id;?>"/>
                  <?php } else{ $btn_id='save';$btn_name="Cash";} ?>

                  <div id="pos_regular_footer_btns" class="col-md-12 text-right" style="padding: 0px;">

                    <div class="col-sm-2 col-xs-4" style="padding: 2px;">
                      <button type="button" id="hold_invoice" name="" class="btn bg-maroon btn-block btn-flat btn-lg btnhold" title="Hold Invoice [Alt+H]">
                        <i class="fa fa-hand-paper-o" aria-hidden="true"></i> Hold
                      </button>
                      <button type="button" id="btn_pos_amend_save" class="btn btn-primary btn-block btn-flat btn-lg btnhold" style="display:none; font-size:14px; font-weight:bold; padding-left:4px; padding-right:4px;" title="Save Changes &amp; Print Updated Invoice">
                        <i class="fa fa-print" aria-hidden="true"></i> Save &amp; Update
                      </button>
                    </div>
                    <div class="col-sm-3 col-xs-4" style="padding: 2px;">
                      <button type="button" id="btn_due_sale" class="btn bg-orange btn-block btn-flat btn-lg btnhold" title="Credit / Due Sale">
                            <i class="fa fa-clock-o" aria-hidden="true"></i> Due Sale
                          </button>
                    </div>
                    <div class="col-sm-2 col-xs-4" style="padding: 2px;">
                      <button type="button" id="" name="" class="btn btn-primary btnhold btn-block btn-flat btn-lg show_payments_modal" title="Multiple Payments [Alt+M]">
                            <i class="fa fa-credit-card" aria-hidden="true"></i> Multiple
                          </button>
                    </div>
                    <div class="col-sm-3 col-xs-6" style="padding: 2px;">
                      <button type="button" id="<?php echo "show_cash_modal";?>" name="" class="btn btnhold btn-success btn-block btn-flat btn-lg Alt_c" title="By Cash & Save [Alt+C]">
                            <i class="fa fa-money" aria-hidden="true"></i> <?php echo $btn_name;?>
                          </button>
                    </div>
                    <div class="col-sm-2 col-xs-6" style="padding: 2px;">
                      <button type="button" id="pay_all" name="" class="btn bg-purple btnhold btn-block btn-flat btn-lg Alt_a" title="Pay All [Alt+A]">
                            <i class="fa fa-check-circle" aria-hidden="true"></i> Pay All
                          </button>
                    </div>
                          
                  </div>
                </div>
              </div>
            </form>
          </div>
          <!-- /.box -->
        </div>
        <!--/.col (left) -->
        <!-- right column -->
        <div class="col-md-5" id="pos_right_col">
          <!-- Horizontal Form -->
          <div class="box box-info" id="pos_items_box">
            <div class="box-header with-border" style="padding: 8px 12px; display: flex; justify-content: space-between; align-items: center;">
              <h3 class="box-title" style="font-size: 14px; font-weight: bold; color: #0073b7; margin: 0; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa fa-cubes"></i> <span>Product Grid</span>
              </h3>
              <div class="box-tools pull-right" style="margin: 0;">
                <button type="button" class="btn btn-box-tool btn_toggle_items_grid_close" title="Hide Grid" style="padding: 2px 6px;"><i class="fa fa-times text-danger fa-lg"></i></button>
              </div>
            </div>
            <!-- form start -->
            
              <div class="box-body">
                
              <div class="row">

                <div class="col-md-6">
                  <div class="input-group input-group-md">
                      <select class="form-control select2" id="category_id" name="category_id"  style="width: 100%;"  >
                        <option value="">-All Categories-</option>
                        <?= get_categories_select_list();  ?>
                      </select>
                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_categories" title="Reset Categories" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>


                <div class="col-md-6">
                  <div class="input-group input-group-md">
                      <select class="form-control select2" id="brand_id" name="brand_id"  style="width: 100%;"  >
                        <option value="">-All Brands-</option>
                        <?= get_brands_select_list();  ?>
                      </select>
                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_brands" title="Reset Brand" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>                

              </div><!-- row end -->

              <br>
              <div class="row">

                <div class="col-md-12">
                  <div class="input-group input-group-md">
                   
                      <input type="text" class="form-control" data-toggle="tooltip" title="Enter Item Name" placeholder="Item Name" id="item_name" name="item_name">

                          <span class="input-group-btn">
                            <button type="button" class="btn text-blue btn-flat reset_item_name" title="Reset Item Name" data-toggle="tooltip" data-placement="top">
                              <i class="fa fa-undo"></i>
                            </button>
                          </span>
                    </div>
                </div>               

              </div><!-- row end -->

              <div class="row">
                <div class="col-md-12">
                  <!-- <div class="form-group"> -->
                   <!--  <div class="col-sm-12"> -->
                      <!-- <style type="text/css">
                        
                      </style> -->
                     

                            <section class="content .sec_div" >
                              <div class="row search_div" style="overflow-y: scroll;min-height: 100px;height: 550px">
                              </div>
                              <h4 class='text-danger text-center error_div' style="display: none;">No More Records Found</h4>
                            </section>
                            <div class="ajax-load text-center" style="display:none;">
                                <button type="button" class="btn btn-default btn-lrg ajax" title="Ajax Request">
                                <i class="fa fa-spin fa-refresh"></i>&nbsp; Loading More Data
                              </button>
                              </div>
                      
                         
                    <!-- </div> -->
                  <!-- </div> -->
                </div>
              </div>
           
              <!-- Inline Amendment Settlement & Deposit Strip (Shown when an existing invoice is loaded) -->
              <div id="pos_amend_settlement_bar" style="display:none; margin:4px 0 6px 0; padding:8px 10px; background:#f8fafc; border:1px solid #93c5fd; border-left:4px solid #047857; border-radius:4px;">
                <!-- Collect / Deposit Panel (Invoice Balance Due + Old Due) -->
                <div id="pas_collect_panel" style="display:none;">
                  <div class="row" style="align-items:center;">
                    <div id="pas_inv_pay_wrap" class="col-md-12" style="display:none; margin-bottom:4px;">
                      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                        <span class="label label-danger" style="font-size:11px; padding:4px 7px;">Payable: <b id="pas_lbl_payable">0.00</b></span>
                        <label style="margin:0; font-weight:600;">Pay Now:</label>
                        <div class="input-group input-group-sm" style="width:140px;">
                          <input type="text" class="form-control text-right text-bold only_currency" id="inline_amend_pay_amt" value="0.00" placeholder="0.00">
                          <span class="input-group-btn"><button type="button" id="btn_inline_full_pay" class="btn btn-success btn-flat" title="Fill Full Payable">Full</button></span>
                        </div>
                        <select class="form-control input-sm" id="inline_amend_pay_type" style="width:110px;">
                          <?php
                            $pq_in1 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                            if($pq_in1->num_rows() > 0){
                              foreach($pq_in1->result() as $pr_i1){
                                $sel_i1 = (strcasecmp(trim($pr_i1->payment_type), 'Cash') === 0) ? 'selected' : '';
                                echo "<option {$sel_i1} value='".htmlspecialchars($pr_i1->payment_type)."'>".htmlspecialchars($pr_i1->payment_type)."</option>";
                              }
                            } else { echo "<option value='Cash'>Cash</option>"; }
                          ?>
                        </select>
                        <select class="form-control input-sm" id="inline_amend_pay_acc" style="width:110px;">
                          <option value="">-Account-</option>
                          <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                        </select>
                        <label style="margin:0; font-weight:600; color:#92400e;">Extra Discount (৳):</label>
                        <input type="text" class="form-control input-sm text-right only_currency" id="inline_amend_discount" style="width:82px; border-color:#fcd34d;" value="0" placeholder="0.00" title="Extra Discount / Waiver Given Today (৳)">
                        <span id="pas_inv_pay_hint" style="font-size:11px; color:#475569;"></span>
                      </div>
                    </div>

                    <div id="pas_old_due_wrap" class="col-md-12" style="display:none;">
                      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                        <span class="label label-warning" style="font-size:11px; padding:4px 7px;">Prev. Customer Due: <b id="pas_lbl_old_due">0.00</b></span>
                        <label style="margin:0; font-weight:600;">Deposit Old Due:</label>
                        <div class="input-group input-group-sm" style="width:140px;">
                          <input type="text" class="form-control text-right text-bold only_currency" id="inline_amend_old_due" value="0.00" placeholder="0.00">
                          <span class="input-group-btn"><button type="button" id="btn_inline_full_old_due" class="btn btn-warning btn-flat" title="Fill Full Old Due">All</button></span>
                        </div>
                        <select class="form-control input-sm" id="inline_old_due_type" style="width:110px;">
                          <?php
                            $pq_in2 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                            if($pq_in2->num_rows() > 0){
                              foreach($pq_in2->result() as $pr_i2){
                                $sel_i2 = (strcasecmp(trim($pr_i2->payment_type), 'Cash') === 0) ? 'selected' : '';
                                echo "<option {$sel_i2} value='".htmlspecialchars($pr_i2->payment_type)."'>".htmlspecialchars($pr_i2->payment_type)."</option>";
                              }
                            } else { echo "<option value='Cash'>Cash</option>"; }
                          ?>
                        </select>
                        <select class="form-control input-sm" id="inline_old_due_acc" style="width:120px;">
                          <option value="">-Account-</option>
                          <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Refund Settlement Panel (When Customer Returns / Overpaid) -->
                <div id="pas_refund_panel" style="display:none;">
                  <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; font-size:12px;">
                    <span class="label label-success" style="font-size:11px; padding:4px 7px;">Refundable: <b id="pas_lbl_refundable">0.00</b></span>
                    <label style="margin:0; cursor:pointer; font-weight:600;"><input type="radio" name="inline_refund_mode" id="pas_rm_now" value="refund_now" checked> Refund Now</label>
                    <label style="margin:0; cursor:pointer; font-weight:600;"><input type="radio" name="inline_refund_mode" id="pas_rm_credit" value="keep_credit"> Pay Later (Credit)</label>
                    <div id="pas_refund_amt_wrap" style="display:inline-flex; align-items:center; gap:6px;">
                      <input type="text" class="form-control input-sm text-right text-bold only_currency" id="inline_amend_refund_amt" style="width:95px;" value="0.00">
                      <select class="form-control input-sm" id="inline_amend_refund_type" style="width:100px;">
                        <?php
                          $pq_in3 = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                          if($pq_in3->num_rows() > 0){
                            foreach($pq_in3->result() as $pr_i3){
                              $sel_i3 = (strcasecmp(trim($pr_i3->payment_type), 'Cash') === 0) ? 'selected' : '';
                              echo "<option {$sel_i3} value='".htmlspecialchars($pr_i3->payment_type)."'>".htmlspecialchars($pr_i3->payment_type)."</option>";
                            }
                          } else { echo "<option value='Cash'>Cash</option>"; }
                        ?>
                      </select>
                      <select class="form-control input-sm" id="inline_amend_refund_acc" style="width:110px;">
                        <option value="">-Account-</option>
                        <?= get_accounts_select_list(get_store_details()->default_account_id); ?>
                      </select>
                    </div>
                    <span style="font-size:11px; color:#334155;">Paid: <b id="pas_lbl_ref_paid">0.00</b> | Pay Later Due: <b id="pas_lbl_ref_credit" class="text-red">0.00</b></span>
                    <button type="button" onclick="open_amendment_settlement('refund_now')" class="btn btn-xs btn-default btn-flat" title="Open Refund Settlement Popup"><i class="fa fa-sliders"></i> Popup</button>
                  </div>
                </div>

                <!-- Even / Ready Status -->
                <div id="pas_even_panel" style="display:none; font-size:11px; color:#475569;">
                  <i class="fa fa-check-circle text-green"></i> <b>Settled (0.00 balance):</b> Adjust <b>Return Qty</b>, add new products, or write a note, then click <b>Save &amp; Update</b> below to generate invoice.
                </div>
              </div>

              </div>
              <!-- /.box-body -->

              
           
          </div>
          <!-- /.box -->
          
          <!-- /.box -->
        </div>
        <!--/.col (right) -->
      </div>
      <!-- /.row -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <?php include"footer.php";?>
</div>
<!-- ./wrapper -->

<!-- SOUND CODE -->
<?php include"comman/code_js_sound.php"; ?>
<!-- GENERAL CODE -->
<?php include"comman/code_js.php"; ?>

<!-- iCheck -->
<script src="<?php echo $theme_link; ?>plugins/iCheck/icheck.min.js"></script>

<script src="<?php echo $theme_link; ?>js/fullscreen.js"></script>
<script src="<?php echo $theme_link; ?>js/modals.js?v=<?= @filemtime(FCPATH.'theme/js/modals.js') ?: '1'; ?>"></script>
<script src="<?php echo $theme_link; ?>js/modals/modal_item.js"></script>
<script src="<?php echo $theme_link; ?>js/ajaxselect/customer_select_ajax.js"></script>  

<!-- DROP DOWN -->
<script src="<?php echo $theme_link; ?>dist/js/bootstrap3-typeahead.min.js"></script>  
<!-- DROP DOWN END-->

<script type="text/javascript">
  
  var warehouse_module=false;
  <?php if(warehouse_module() && warehouse_count()>1){ ?> 
    warehouse_module=true;
  <?php } ?>

  var store_module=false;
  <?php if(store_module()){ ?> 
    store_module=true;
  <?php } ?>
</script>
<script src="<?php echo $theme_link; ?>js/pos.js?v=<?= @filemtime(FCPATH.'theme/js/pos.js') ?: '1'; ?>"></script>
<script>
(function(){
  var _origPosSave = window.save;
  window.save = function(print, pay_all) {
    if (document.getElementById("pos_amend_sales_id") && (parseInt($("#pos_amend_sales_id").val()) || 0) > 0) {
      if (typeof save_amendment_from_pos === "function") {
        save_amendment_from_pos(print, pay_all);
      }
      return false;
    }
    if (typeof _origPosSave === "function") {
      return _origPosSave(print, pay_all);
    }
    return false;
  };
  $("#pay_all").off("click").on("click", function() {
    window.save(true, true);
  });
})();

function syncPosPrintPref(pref) {
  if (pref !== 'a4' && pref !== 'half_a4' && pref !== 'pos') {
    pref = 'a4';
  }
  $("#pos_print_format").val(pref);
  $(".pos-print-pref-btn").each(function() {
    var active = ($(this).attr("data-pref") === pref);
    $(this).toggleClass("btn-primary", active).toggleClass("btn-default", !active);
  });
  try {
    localStorage.setItem("balarus_pos_print_pref", pref);
  } catch (e) {}
}

function open_pos_invoice_window(salesId, usePopupSize) {
  var pref = $("#pos_print_format").val() || "a4";
  if (pref === "pos") {
    var winOpts = usePopupSize ? "scrollbars=1,resizable=1,height=450,width=450" : "";
    return window.open(base_url + "pos/print_invoice_pos/" + salesId, "_blank", winOpts);
  }
  var paper = (pref === "half_a4") ? "half_a4" : "a4";
  return window.open(base_url + "sales/print_invoice/" + salesId + "?paper=" + paper, "_blank");
}

$(document).ready(function() {
  var savedPref = "a4";
  try {
    savedPref = localStorage.getItem("balarus_pos_print_pref") || "a4";
  } catch (e) {}
  syncPosPrintPref(savedPref);
});

        //Customer Selection Box Search
         function getCustomerSelectionId() {
           return '#customer_id';
         }

         $(document).ready(function () {

            // var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";

            // autoLoadFirstCustomer(customer_id);

         });
         //Customer Selection Box Search - END


    var base_url=$("#base_url").val();
    /*$("#store_id").on("change",function(){
      var store_id=$(this).val();
      $.post(base_url+"sales/get_customers_select_list",{store_id:store_id},function(result){
          $("#customer_id").html('').append(result).select2();
          <?php if(isset($sales_id) && empty($sales_id)){ ?>
            $(".items_table > tbody").empty();
          <?php } ?>
          final_total();
      });
    });*/

     $(".close_btn").on("click",function(){
       if(confirm('Are you sure you want to navigate away from this page?')){
           window.location='<?php echo $base_url; ?>dashboard';
         }
     });


  /*Warehouse*/
    $("#warehouse_id").on("change",function(){
      var warehouse_id=$(this).val();
      $(".items_table > tbody").empty();
      get_details(null,true);
      final_total();
    });
    /*Warehouse end*/

  //RIGHT SIT DIV:-> FILTER ITEM INTO THE ITEMS LIST
  function search_it(){
  
  /*var input = $("#search_it").val();
  var item_count=$(".search_div .search_item").length;
  var error_count=item_count;
  for(i=0; i<item_count; i++){
    console.log("item_count ->"+i+" =>"+$("#item_"+i).html());
    console.log($("#item_"+i).html().toUpperCase().indexOf(input.toUpperCase()));
    if($("#item_"+i).html().toUpperCase().indexOf(input.toUpperCase())>-1){
      console.log("found");
      $("#item_"+i).show();
      $("#item_parent_"+i).show();
    }
    else{
     console.log("not-found"); 
     $("#item_"+i).hide();
     $("#item_parent_"+i).hide();
     error_count--;
    }
    if(error_count==0){
      $(".error_div").show();
    }
    else{
      $(".error_div").hide();
    }
    
  }*/
  }




//LEFT SIDE: ON CLICK ITEM ADD TO INVOICE LIST
function addrow(id='',item_obj=''){


    var item_id = (item_obj=='') ? $('#div_'+id).attr('data-item-id') : item_obj.item_id; 

    //CHECK SAME ITEM ALREADY EXIST IN ITEMS TABLE 
    var item_check=check_same_item(item_id);
    if(!item_check){return false;}
    var rowcount        =$("#hidden_rowcount").val();//0,1,2...
    var item_name = (item_obj=='') ? $('#div_'+id).attr('data-item-name') : item_obj.item_name; 

    var stock   =(item_obj=='') ? $('#div_'+id).attr('data-item-available-qty') : item_obj.stock;
        stock     =(parseFloat(stock)).toFixed(2);

    var tax_type   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-type') : item_obj.tax_type;  
    var tax_id   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-id') : item_obj.tax_id;  
    var tax_value   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-value') : item_obj.tax;
    
    var tax_name   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-name'):item_obj.tax_name;  
    var tax_amt   =(item_obj=='') ? $('#div_'+id).attr('data-item-tax-amt') : item_obj.item_tax_amt; 
    //var purchase_price   =(item_obj=='') ? $('#div_'+id).attr('data-purchase_price') : item_obj.purchase_price; 
    var discount_type   =(item_obj=='') ? $('#div_'+id).attr('data-discount_type') :item_obj.discount_type; 
    var discount   =(item_obj=='') ? $('#div_'+id).attr('data-discount') : item_obj.discount; 
 
    
    var service_bit   =(item_obj=='') ? $('#div_'+id).attr('data-service_bit') : item_obj.service_bit; 
    //var gst_per         =$('#div_'+id).attr('data-item-tax-per');
    //var gst_amt         =$('#div_'+id).attr('data-item-gst-amt');

    var item_cost     =(item_obj=='') ? $('#div_'+id).attr('data-item-cost') : item_obj.purchase_price;  
    var sales_price     =(item_obj=='') ? $('#div_'+id).attr('data-item-sales-price') : item_obj.sales_price ; 
    var sales_price_temp=sales_price;
        sales_price     =to_Fixed(sales_price);

    var quantity        ='<div class="input-group input-group-sm" style="width:100%;"><span class="input-group-btn"><button onclick="decrement_qty('+item_id+','+rowcount+')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-minus text-danger"></i></button></span>';
        quantity       +='<input type="text" value="'+format_qty(1)+'" class="form-control text-center" onchange="item_qty_input('+item_id+','+rowcount+')" id="item_qty_'+item_id+'" name="item_qty_'+item_id+'" style="height:26px; padding:2px 0; font-size:13px; font-weight:bold;">';
        quantity       +='<span class="input-group-btn"><button onclick="increment_qty('+item_id+','+rowcount+')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-plus text-success"></i></button></span></div>';
    var sub_total       =(to_Fixed(1)*to_Fixed(sales_price));//Initial
    var remove_btn      ='<a class="fa fa-fw fa-trash-o text-red" style="cursor: pointer;font-size: 18px;" onclick="removerow('+rowcount+')" title="Delete Item?"></a>';

    var auto_carton_id = 'AUTO-' + (new Date().getTime().toString().slice(-4)) + '-' + (parseInt(rowcount)+1);
    var broken_set_block = '<div class="broken-set-wrap" style="margin-top:2px; font-weight:normal; line-height:1.2;">'
        + '<label style="cursor:pointer; margin-bottom:0; font-size:11px; color:#d9534f;" title="Check to sell loose parts from broken set">'
        + '<input type="checkbox" class="chk-broken-set" onchange="toggle_broken_set_row(' + rowcount + ')" id="is_broken_set_' + rowcount + '" name="is_broken_set_' + rowcount + '" value="1" style="vertical-align:middle; margin-top:-1px;"> '
        + '<i class="fa fa-cubes"></i> Loose / Broken Set'
        + '</label>'
        + '<div id="broken_box_fields_' + rowcount + '" style="display:none; margin-top:2px; background:#fffdf5; border:1px dashed #f0ad4e; border-radius:3px; padding:2px 4px;">'
        + '<div style="margin-bottom:2px;">'
        + '<span style="color:#555; font-size:10px;">Carton/Set No:</span> '
        + '<input type="text" class="form-control input-sm" style="height:20px; padding:1px 4px; font-size:10px; display:inline-block; width:100px;" id="carton_no_' + rowcount + '" name="carton_no_' + rowcount + '" value="' + auto_carton_id + '" placeholder="Scan / Type">'
        + '</div>'
        + '<div>'
        + '<span style="color:#555; font-size:10px;">Total in Set:</span> '
        + '<input type="number" class="form-control input-sm" onchange="update_broken_rem(' + rowcount + ')" onkeyup="update_broken_rem(' + rowcount + ')" style="height:20px; padding:1px 3px; font-size:10px; display:inline-block; width:40px;" id="set_total_qty_' + rowcount + '" name="set_total_qty_' + rowcount + '" value="6" min="2"> '
        + '<span style="color:#777; font-size:10px;">(Loose: <b id="lbl_loose_rem_' + rowcount + '" class="text-danger">5</b>)</span>'
        + '</div>'
        + '</div>'
        + '</div>';

    var canSellOutsidePos = <?= $CI->permissions('external_sales_sell') ? 'true' : 'false'; ?>;
    var isZeroStockOutside = (canSellOutsidePos && parseInt(service_bit) !== 1 && parseFloat(stock) <= 0);
    var extCheckedAttr = isZeroStockOutside ? 'checked="checked"' : '';
    var extDisplayStyle = isZeroStockOutside ? 'display:block;' : 'display:none;';
    var rowBgStyle = isZeroStockOutside ? 'vertical-align:middle; background:#fff9ee;' : 'vertical-align:middle;';
    var external_sale_block = !canSellOutsidePos ? '' : ('<div class="external-sale-wrap" style="margin-top:2px; font-weight:normal; line-height:1.2;">'
        + '<label style="cursor:pointer; margin-bottom:0; font-size:11px; color:#b45309;" title="Check if sourced from outside (will NOT deduct own warehouse stock)">'
        + '<input type="checkbox" class="chk-external-sale" onchange="toggle_external_sale_row(' + rowcount + ')" id="is_external_' + rowcount + '" name="is_external_' + rowcount + '" value="1" ' + extCheckedAttr + ' style="vertical-align:middle; margin-top:-1px;"> '
        + '<i class="fa fa-external-link"></i> বাহির থেকে আনা (Outside)'
        + '</label>'
        + '<div id="external_box_fields_' + rowcount + '" style="' + extDisplayStyle + ' margin-top:2px; background:#fffbeb; border:1px dashed #d97706; border-radius:3px; padding:3px 5px;">'
        + '<div style="display:flex; gap:4px; flex-wrap:wrap; align-items:center;">'
        + '<span style="color:#78350f; font-size:10px;">কেনা দাম:</span>'
        + '<input type="number" step="0.01" min="0" class="form-control input-sm" style="height:20px; padding:1px 4px; font-size:10px; display:inline-block; width:78px;" id="external_cost_' + rowcount + '" name="external_cost_' + rowcount + '" placeholder="Optional">'
        + '<span style="color:#78350f; font-size:10px;">উৎস:</span>'
        + '<input type="text" class="form-control input-sm" style="height:20px; padding:1px 4px; font-size:10px; display:inline-block; width:105px;" id="external_source_' + rowcount + '" name="external_source_' + rowcount + '" placeholder="দোকান/উৎস (Opt)">'
        + '</div>'
        + '</div>'
        + '</div>');

    var newAddTag = (typeof isPosAmendMode === 'function' && isPosAmendMode()) ? '<div><span class="label label-info" style="font-size:10px;">New Item Added Today</span></div>' : '';
    var amendColStyle = (typeof isPosAmendMode === 'function' && isPosAmendMode()) ? '' : 'display:none;';
    var str=' <tr id="row_'+rowcount+'" data-row="0" data-item-id='+item_id+' style="'+rowBgStyle+'">';/*item id*/
        str+='<td id="td_'+rowcount+'_0" style="vertical-align:middle; padding:4px;"><a data-toggle="tooltip" title="Click to Change Tax" class="pointer text-primary text-bold" style="font-size:13px; line-height:1.25; display:inline-block;" id="td_data_'+rowcount+'_0" onclick="show_sales_item_modal('+rowcount+')">'+ item_name +'</a> <i onclick="show_sales_item_modal('+rowcount+')" class="fa fa-edit pointer text-muted" style="margin-left:3px;"></i>' + newAddTag + broken_set_block + external_sale_block + '</td>';/* td_0_0 item name*/ 
        str+='<td id="td_'+rowcount+'_1" class="text-center" style="vertical-align:middle; font-size:13px; font-weight:bold; padding:4px;">'+ stock +'</td>';/* td_0_1 item available qty*/
        str+='<td id="td_'+rowcount+'_2" style="vertical-align:middle; padding:4px;">'+ quantity +'</td>';/* td_0_2 item available qty*/
        str+='<td class="amend-col text-center text-muted" style="vertical-align:middle; padding:4px; background:#fff5f5; '+amendColStyle+'"><span class="label label-info">New Add</span></td>';
            info='<input id="sales_price_'+rowcount+'" onblur="set_to_original('+rowcount+','+item_cost+')" onkeyup="update_price('+rowcount+','+item_cost+')" name="sales_price_'+rowcount+'" type="text" class="form-control text-right" style="height:26px; padding:2px 4px; font-size:13px;" value="'+sales_price+'">';
        str+='<td id="td_'+rowcount+'_3" class="text-right" style="vertical-align:middle; padding:4px;">'+ info +'</td>';/* td_0_3 item sales price*/

        /*Discount*/
         info='<input data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal('+rowcount+')" id="item_discount_'+rowcount+'" readonly name="item_discount_'+rowcount+'" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" value="0">';
         
        str+='<td id="td_'+rowcount+'_6" class="text-right" style="vertical-align:middle; padding:4px;">'+ info +'</td>';

        /*Tax amt*/
        str+='<td id="td_'+rowcount+'_11" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Click to Change" id="td_data_'+rowcount+'_11" onclick="show_sales_item_modal('+rowcount+')" name="td_data_'+rowcount+'_11" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" readonly value="'+tax_amt+'"></td>';

        str+='<td id="td_'+rowcount+'_4" class="text-right" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Total" id="td_data_'+rowcount+'_4" name="td_data_'+rowcount+'_4" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-weight:bold; font-size:13px; color:#023763; background:#fff;" readonly value="'+sub_total+'"></td>';/* td_0_4 item sub_total */
        str+='<td id="td_'+rowcount+'_5" class="text-center" style="vertical-align:middle; padding:4px;">'+ remove_btn +'</td>';/* td_0_5 item gst_amt */

        str+='<input type="hidden" name="tr_item_id_'+rowcount+'" id="tr_item_id_'+rowcount+'" value="'+item_id+'">';
       // str+='<input type="hidden" id="tr_item_per_'+rowcount+'" name="tr_item_per_'+rowcount+'" value="'+gst_per+'">';
        str+='<input type="hidden" id="tr_sales_price_temp_'+rowcount+'" name="tr_sales_price_temp_'+rowcount+'" value="'+sales_price_temp+'">';
        str+='<input type="hidden" id="tr_tax_type_'+rowcount+'" name="tr_tax_type_'+rowcount+'" value="'+tax_type+'">';
        str+='<input type="hidden" id="tr_tax_id_'+rowcount+'" name="tr_tax_id_'+rowcount+'" value="'+tax_id+'">';
        str+='<input type="hidden" id="tr_tax_value_'+rowcount+'" name="tr_tax_value_'+rowcount+'" value="'+tax_value+'">';
        str+='<input type="hidden" id="description_'+rowcount+'" name="description_'+rowcount+'" value="">';
        str+='<input type="hidden" id="service_bit_'+rowcount+'" name="service_bit_'+rowcount+'" value="'+service_bit+'">';
        str+='<input id="item_discount_type_'+rowcount+'" name="item_discount_type_'+rowcount+'" type="hidden" value="'+discount_type+'">';
         str+='<input id="item_discount_input_'+rowcount+'" name="item_discount_input_'+rowcount+'" type="hidden" value="'+discount+'">';
        str+='</tr>';   

    //LEFT SIDE: ADD OR APPEND TO SALES INVOICE TERMINAL
    $('#pos-form-tbody').append(str);

    //LEFT SIDE: INCREMANT ROW COUNT
    $("#hidden_rowcount").val(parseFloat($("#hidden_rowcount").val())+1);
    failed.currentTime = 0;
    failed.play();
    //CALCULATE FINAL TOTAL AND OTHER OPERATIONS
    make_subtotal(item_id,rowcount);
  }

function update_price(row_id,item_cost){
  /*Input*/
  /*var sales_price=$("#sales_price_"+row_id).val();
  if(sales_price!='' || sales_price==0) {sales_price = parseFloat(sales_price); }

  Default set from item master
  var item_price=parseFloat($("#tr_sales_price_temp_"+row_id).val());

  if(sales_price<item_cost){
    //toastr["warning"]("Minimum Sales Price is "+item_cost);
    $("#sales_price_"+row_id).parent().addClass('has-error');
  }else{
    $("#sales_price_"+row_id).parent().removeClass('has-error');
  }*/

  make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
}

function set_to_original(row_id,item_cost) {
  return true;
  /*Input*/
  var sales_price=$("#sales_price_"+row_id).val();
  if(sales_price!='' || sales_price==0) {sales_price = parseFloat(sales_price); }

  /*Default set from item master*/
  var item_price=parseFloat($("#tr_sales_price_temp_"+row_id).val());

  if(sales_price<item_cost){
    toastr["success"]("Default Price Set "+item_price);
    $("#sales_price_"+row_id).parent().removeClass('has-error');
    $("#sales_price_"+row_id).val(item_price);
  }
  make_subtotal($("#tr_item_id_"+row_id).val(),row_id);
}


//INCREMENT ITEM
function increment_qty(item_id,rowcount){
  var service_bit=$("#service_bit_"+rowcount).val();
  var isExternal=$("#is_external_"+rowcount).is(":checked");
  var item_qty=$("#item_qty_"+item_id).val();
  var stock=parseFloat($("#td_"+rowcount+"_1").html()) || 0;
  var origQ=parseFloat($("#tr_amend_orig_qty_"+rowcount).val()) || 0;
  var maxAllowed=(typeof isPosAmendMode==='function' && isPosAmendMode() && origQ>0) ? (origQ + stock) : stock;
  if(service_bit==1 || isExternal || parseFloat(item_qty)<maxAllowed){
    item_qty=parseFloat(item_qty)+1;
    $("#item_qty_"+item_id).val(format_qty(item_qty));
  } else {
    toastr["warning"]("Oops! Maximum available quantity (" + format_qty(maxAllowed) + ") reached.");
  }
  make_subtotal(item_id,rowcount);
  update_broken_rem(rowcount);
}
//DECREMENT ITEM
function decrement_qty(item_id,rowcount){
  var item_qty=parseFloat($("#item_qty_"+item_id).val()) || 0;
  var isAmend = (typeof isPosAmendMode === 'function' && isPosAmendMode() && $("#tr_amend_orig_qty_" + rowcount).length > 0 && parseFloat($("#tr_amend_orig_qty_" + rowcount).val()) > 0);
  var minQ = isAmend ? 0 : 1;
  if(item_qty<=minQ){
    $("#item_qty_"+item_id).val(format_qty(minQ));
    make_subtotal(item_id,rowcount);
    return;
  }
  $("#item_qty_"+item_id).val(format_qty(item_qty-1));
  make_subtotal(item_id,rowcount);
  update_broken_rem(rowcount);
}
//LEFT SIDE: IF ITEM QTY CHANGED MANUALLY
function item_qty_input(item_id,rowcount){
  var item_qty=$("#item_qty_"+item_id).val();
  var service_bit=$("#service_bit_"+rowcount).val();
  var isExternal=$("#is_external_"+rowcount).is(":checked");
  var stock=parseFloat($("#td_"+rowcount+"_1").html()) || 0;
  var origQ=parseFloat($("#tr_amend_orig_qty_"+rowcount).val()) || 0;
  var isAmend = (typeof isPosAmendMode === 'function' && isPosAmendMode() && origQ > 0);
  var maxAllowed = isAmend ? (origQ + stock) : stock;

  if(service_bit!=1){
    if(stock==0 && !isAmend && !isExternal){
      toastr["warning"]("item Not Available in stock!");
    }
    if(!isExternal && parseFloat(item_qty)>maxAllowed){
      $("#item_qty_"+item_id).val(format_qty(maxAllowed));
      toastr["warning"]("Oops! You have only "+stock+" additional items in Stock");
    }
    if(parseFloat(item_qty) <= 0 || isNaN(parseFloat(item_qty))){
      if(isAmend){
        $("#item_qty_"+item_id).val(format_qty(0));
      } else {
        $("#item_qty_"+item_id).val(format_qty(1));
        toastr["warning"]("You must have atlease one Quantity");
      }
    }
  } else if(isAmend && (parseFloat(item_qty) < 0 || isNaN(parseFloat(item_qty)))){
    $("#item_qty_"+item_id).val(format_qty(0));
  }

  make_subtotal(item_id,rowcount);
  update_broken_rem(rowcount);
}

function zero_stock(){
  toastr["error"]("Out of Stock!");
  return;
}
//LEFT SIDE: REMOVE ROW 
function removerow(id){//id=Rowid  
    if(typeof isPosAmendMode === 'function' && isPosAmendMode() && $("#tr_amend_orig_qty_" + id).length > 0 && parseFloat($("#tr_amend_orig_qty_" + id).val()) > 0){
      var iid = $("#tr_item_id_" + id).val();
      $("#item_qty_" + iid).val(format_qty(0));
      $("#row_" + id).css("opacity", "0.68");
      make_subtotal(iid, id);
      toastr["info"]("Item marked for full return (Qty 0). Click + or Restore to undo.");
      return;
    }
    $("#row_"+id).remove();
    failed.currentTime = 0;
    failed.play();
    final_total();
}

//MAKE SUBTOTAL


function make_subtotal(item_id,rowcount){
  set_tax_value(rowcount);

   //Find the Tax type and Tax amount
   var tax_type = $("#tr_tax_type_"+rowcount).val();
   var tax_amount = $("#td_data_"+rowcount+"_11").val();

  var sales_price     =$("#sales_price_"+rowcount).val();
  //var gst_per         =$("#tr_item_per_"+rowcount).val();
  var item_qty        =$("#item_qty_"+item_id).val();

  var tot_sales_price =parseFloat(item_qty)*parseFloat(sales_price);
  //var gst_amt=(tot_sales_price * gst_per)/100;

  var subtotal        =parseFloat(tot_sales_price);
  /*Discounr*/
  var discount_amt    =$("#item_discount_"+rowcount).val();

  subtotal = (tax_type=='Inclusive') ? subtotal : parseFloat(subtotal) + parseFloat(tax_amount);

  subtotal -= parseFloat(discount_amt);
  
  $("#td_data_"+rowcount+"_4").val(to_Fixed(subtotal));
  if(typeof update_amend_row_badge === 'function'){
    update_amend_row_badge(rowcount);
  }
  final_total();
}


function calulate_discount(discount_input,discount_type,total){
  if(discount_type=='in_percentage'){
    return parseFloat((total*discount_input)/100);
  }
  else{//in_fixed
    return parseFloat(discount_input);
  }
}
//LEFT SIDE: FINAL TOTAL


function final_total(){
  var total=0;
  var item_qty=0;
  var rowcount=$("#hidden_rowcount").val();
  var discount_input=$("#discount_input").val();
  var discount_type=$("#discount_type").val();
  /*var other_charges=parseFloat($("#other_charges").val());
      other_charges = (isNaN(other_charges)) ? parseFloat(0) :other_charges;*/

  if($(".items_table tr").length>1){
    for(i=0;i<rowcount;i++){
      if(document.getElementById('tr_item_id_'+i)){
       // set_tax_value(i);
      //var tax_amt = parseFloat($("#td_data_"+i+"_11").val());
      item_id=$("#tr_item_id_"+i).val();
      
      total=parseFloat(total)+parseFloat($("#td_data_"+i+"_4").val());
      //console.log("==>total="+total);
      //console.log("==>tax_amt="+tax_amt);
     // total+=tax_amt;
      //console.log("==>total="+total);
      item_qty=parseFloat(item_qty)+parseFloat($("#item_qty_"+item_id).val());
      item_qty = format_qty(item_qty);
      }
    }//for end
  }//items_table
  
  //total+=other_charges;
  //total =round_off(total);
  
  var discount_amt=0;
  if(total>0){
    var discount_amt=calulate_discount(discount_input,discount_type,total);//return value 
  }

  var subtotal = total-discount_amt;

  var coupon_amt = discount_coupon_tot(subtotal);
      subtotal -=coupon_amt;

  var other_charges = parseFloat($("#other_charges_input").val());
  other_charges = (isNaN(other_charges)) ? 0 : other_charges;
  subtotal += other_charges;
    
  set_total(item_qty,total,discount_amt,subtotal);
}
function set_total(tot_qty=0, tot_amt=0, tot_disc=0, tot_grand=0){
  $(".tot_qty   ").html(tot_qty);
  $(".tot_amt   ").html(to_Fixed(tot_amt));
  $(".tot_disc  ").html(to_Fixed(tot_disc));
  $(".tot_grand ").html(to_Fixed(round_off(tot_grand)));
  if(typeof update_amendment_banner === 'function'){
    update_amendment_banner();
  }
}

//LEFT SIDE: FINAL TOTAL
function adjust_payments(){
  var total=0;
  var item_qty=parseFloat(0);
  var rowcount=$("#hidden_rowcount").val();
  var discount_input=$("#discount_input").val();
  var discount_type=$("#discount_type").val();
  //var discount_amt = parseFloat($(".tot_disc").html());

  if($(".items_table tr").length>1){
    for(i=0;i<rowcount;i++){
      if(document.getElementById('tr_item_id_'+i)){
      total=parseFloat(total)+parseFloat($("#td_data_"+i+"_4").val());
      item_id=$("#tr_item_id_"+i).val();

      row_wise_item_qty = get_float_type_data("#item_qty_"+item_id);

      item_qty+=row_wise_item_qty;

      }
    }//for end
  }//items_table


  //total =round_off(total);
  //Find customers payment

  var payments_row =get_id_value("payment_row_count");
  console.log("payments_row="+payments_row);
  var paid_amount =parseFloat(0);
  for (var i = 1; i <=payments_row; i++) {
    if(document.getElementById("amount_"+i)){
      var amount = parseFloat(get_id_value("amount_"+i));
          amount = isNaN(amount) ? 0 : amount;
          console.log("amount_"+i+"="+amount);
      paid_amount += amount;
    }
  }
  
  //RIGHT SIDE DIV
  var discount_amt=calulate_discount(discount_input,discount_type,total);//return value


  var change_return = 0;
  var subtotal = total-discount_amt;
  var coupon_amt = discount_coupon_tot(subtotal);
      subtotal -= coupon_amt;
  var other_chg_add = parseFloat($("#other_charges_input").val());
  if(!isNaN(other_chg_add) && other_chg_add > 0){ subtotal += other_chg_add; }
  if(typeof isPosAmendMode === 'function' && isPosAmendMode()){
    subtotal = Math.max(0, subtotal - amendOrigNetPaidHeld);
  }

  // Customer Previous Due & Unified Single-Input Allocation
  var prev_due_raw = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, ""));
  var prev_due = isNaN(prev_due_raw) ? 0 : Math.max(0, prev_due_raw);
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    var origInvDueAdj = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
    prev_due = Math.max(0, prev_due - origInvDueAdj);
  }
  var is_walk_in_cust = ($('option:selected', "#customer_id").attr('data-delete_bit') == 1);
  var can_alloc_prev = (prev_due > 0.009 && !is_walk_in_cust && $("#pos_prev_due_box").length > 0);

  if ($("#pos_prev_due_box").length > 0) {
    if (can_alloc_prev) {
      $("#pos_prev_due_box").show();
      $(".prev_due_ledger_row").show();
      $(".modal_prev_due_amt").html(to_Fixed(prev_due));
    } else {
      $("#pos_prev_due_box").hide();
      $(".prev_due_ledger_row").hide();
      $("#prev_due_paid_amt").val("0");
    }
  }

  var bill_payable = parseFloat(round_off(subtotal)) || 0;
  var prev_due_paid = 0;
  var curr_bill_paid = paid_amount;
  if (can_alloc_prev && paid_amount > bill_payable) {
    var excess = paid_amount - bill_payable;
    prev_due_paid = Math.min(excess, prev_due);
    curr_bill_paid = bill_payable;
    change_return = Math.max(0, excess - prev_due_paid);
  } else if (paid_amount > bill_payable) {
    change_return = Math.abs(bill_payable - paid_amount);
    curr_bill_paid = bill_payable;
  }

  var balance = Math.max(0, bill_payable - curr_bill_paid);
  balance = round_off(balance);

  if ($("#prev_due_paid_amt").length > 0) {
    $("#prev_due_paid_amt").val(to_Fixed(prev_due_paid));
    if ($("#payment_type_1").length && $("#payment_type_1").val()) {
      $("#prev_due_payment_type").val($("#payment_type_1").val());
    }
    if ($("#account_id_1").length) {
      $("#prev_due_account_id").val($("#account_id_1").val() || '');
    }
    $("#prev_due_paid_amt_msg").hide().text("");
  }

  $(".sales_div_tot_qty").html(format_qty(item_qty));
  $(".sales_div_tot_amt").html((to_Fixed(total)));
  $(".sales_div_tot_discount").html((to_Fixed(discount_amt))); 
  $(".coupon_discount_div_amt").html((to_Fixed(coupon_amt))); 
  $("#coupon_discount_amt").val(coupon_amt); 
  $(".sales_div_tot_payble").html(round_off(subtotal)); 
  $(".sales_div_tot_paid").html(round_off(curr_bill_paid));
  $(".sales_div_tot_balance ").html(round_off(balance)); 
  
  /**/
  $(".sales_div_change_return").html(to_Fixed(change_return)); 

  var cash_today = parseFloat(curr_bill_paid) + prev_due_paid;
  var net_cust_due = Math.max(0, prev_due - prev_due_paid) + parseFloat(balance);
  $(".sales_div_prev_due").html(to_Fixed(prev_due));
  $(".sales_div_prev_due_paid").html(to_Fixed(prev_due_paid));
  $(".sales_div_grand_cash_today").html(round_off(cash_today));
  $(".sales_div_net_cust_due").html(round_off(net_cust_due));
  
}

$(document).on("click", "#btn_fill_curr_bill", function(){
  var pay_amt = parseFloat(String($(".sales_div_tot_payble").first().text() || "0").replace(/,/g, "")) || 0;
  $("#amount_1").val(to_Fixed(pay_amt));
  adjust_payments();
});

$(document).on("click", "#btn_fill_prev_due", function(){
  var pay_amt = parseFloat(String($(".sales_div_tot_payble").first().text() || "0").replace(/,/g, "")) || 0;
  var prev_due_raw = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, ""));
  var prev_due = isNaN(prev_due_raw) ? 0 : Math.max(0, prev_due_raw);
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    var origInvDueAdj = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
    prev_due = Math.max(0, prev_due - origInvDueAdj);
  }
  $("#amount_1").val(to_Fixed(pay_amt + prev_due));
  adjust_payments();
});

$(document).ready(function(){
  get_coupon_details();
});
function check_same_item(item_id){

  if($(".items_table tr").length>1){
    var rowcount=$("#hidden_rowcount").val();
    for(i=0;i<=rowcount;i++){
            if($("#tr_item_id_"+i).val()==item_id){
              increment_qty(item_id,i);
              failed.currentTime = 0;
              failed.play();
              return false;
            }
      }//end for
  }
  return true;
}

// Broken Set Helper Functions
function toggle_broken_set_row(rowcount) {
  if ($('#is_broken_set_' + rowcount).is(':checked')) {
    $('#broken_box_fields_' + rowcount).slideDown(150);
    update_broken_rem(rowcount);
  } else {
    $('#broken_box_fields_' + rowcount).slideUp(150);
  }
}

function update_broken_rem(rowcount) {
  var total_set = parseFloat($('#set_total_qty_' + rowcount).val()) || 6;
  var item_id = $('#tr_item_id_' + rowcount).val();
  var sold_qty = parseFloat($('#item_qty_' + item_id).val()) || 1;
  var rem = Math.max(0, total_set - sold_qty);
  $('#lbl_loose_rem_' + rowcount).text(rem);
}

// External / Outside Sale Helper Functions
function toggle_external_sale_row(rowcount) {
  if ($('#is_external_' + rowcount).is(':checked')) {
    $('#external_box_fields_' + rowcount).slideDown(150);
    $('#row_' + rowcount).css('background', '#fff9ee');
  } else {
    $('#external_box_fields_' + rowcount).slideUp(150);
    $('#row_' + rowcount).css('background', '');
    // If own stock was 0, re-warn if user unchecks external
    var stock = parseFloat($('#td_' + rowcount + '_1').text()) || 0;
    var svc = parseInt($('#service_bit_' + rowcount).val()) || 0;
    if (svc !== 1 && stock <= 0) {
      toastr["warning"]("এই আইটেমের স্টক ০! নিজস্ব স্টক মাইনাস না করতে চাইলে 'বাহির থেকে আনা' টিক দিয়ে রাখুন।");
    }
  }
}

function refreshExternalSalesBadge() {
  var base_url = $('#base_url').val();
  $.getJSON(base_url + 'external_sales/get_total_count', function(data) {
    if (data && data.count !== undefined) {
      $('#cnt_external_sales_badge').text(data.count);
    }
  });
}

function refreshBrokenSetsBadge() {
  var base_url = $('#base_url').val();
  $.getJSON(base_url + 'broken_sets/get_open_count', function(data) {
    if (data && data.count !== undefined) {
      $('#cnt_broken_sets_badge').text(data.count);
    }
  });
}

$(document).ready(function(){
  refreshBrokenSetsBadge();
  refreshExternalSalesBadge();
  
  $("#store_id").trigger('change');

  var customer_id = "<?= (!empty($customer_id)) ? $customer_id : '';  ?>";

  autoLoadFirstCustomer(customer_id);

  //FIRST TIME: LOAD
  //get_details();

  var first_div= parseFloat($(".content-wrapper").height());
  var second_div= parseFloat($("section").height());
  var items_table= parseFloat($(".items_table").height());
  $(".items_table").parent().css("height",(first_div-second_div)+items_table+230);/**/
  $(".search_div").height(((parseFloat(second_div)-parseFloat(items_table))>500) ? 500 : (second_div-items_table) );/**/
  $(".sec_div").height(((parseFloat(second_div)-parseFloat(items_table))>500) ? (parseFloat(second_div)-parseFloat(items_table)) : (second_div-items_table) );/**/

  



  //FIRST TIME: SET TOTAL ZERO
  set_total();

  //RIGHT DIV: FILTER INPUT BOX
 /* $("#search_it").on("keyup",function(){
    search_it();
  });*/

  //CATEGORY WISE ITEM FETCH FROM SERVER
  var show_only_searched=true;
  $("#category_id,#brand_id").on("change",function () {
      get_details(null,show_only_searched);
  });

  //DISCOUNT UPDATE
  $(".discount_update").on("click",function () {
      final_total();
      $('#discount-modal').modal('toggle');    
  });

  $("#item_name").on("keyup",function () {
      get_details(null,show_only_searched);
  });

  //RIGHT SIDE: CLEAR SEARCH BOX
 /* $(".show_all").on("click",function(){
    $("#search_it").val('').trigger("keyup");
    $("#category_id").val('').trigger("change");
  });*/

  //Reset Category & brand
  $(".reset_categories").on("click",function(){
      $("#category_id").val('').trigger("change");
  });
  $(".reset_brands").on("click",function(){
      $("#brand_id").val('').trigger("change");
  });
  $(".reset_item_name").on("click",function(){
      $("#item_name").val('');
      $("#brand_id").val('').trigger("change");
  });
  
  //UPDATE PROCESS START
 <?php if(isset($sales_id) && !empty($sales_id)){ ?>
    $("#store_id").attr('readonly',true);
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.get("<?php echo $base_url ?>pos/fetch_sales/<?php echo $sales_id ?>",{},function(result){
      console.log(result);

      result=result.split("<<<###>>>");
      $('#pos-form-tbody').append(result[0]);
      $('#discount_input').val(result[1]);
      $('#discount_type').val(result[2]);

      $('#invoice_terms').text(result[7]);
      /*if(store_module){
        $('#store_id').val(result[4]).select2();
      }
      else{*/
        $('#store_id').val(result[4]);
      /*}*/
      console.log("warehouse = "+result[5]);
      if(warehouse_module){
        $('#warehouse_id').val(result[5]).select2();
      }
      else{
        $('#warehouse_id').val(result[5]);
      }

      //$('#customer_id').val(result[3]).select2();
      //$("#customer_id").trigger("change");
      
      
      $("#hidden_rowcount").val(parseInt($(".items_table tr").length)-1);
      final_total();
      get_details();
      $(".overlay").remove();
      
      if(result[5]==1){
        $( "#binvoice" ).prop( "checked", true );
        $('#binvoice').parent('div').addClass('checked');
      }
    });
      //DISABLE THE HOLD BUTTON
      $("#hold_invoice,#show_cash_modal,#pay_all").attr('disabled',true).removeAttr('id');

 <?php } else{?>
  get_details();
 <?php } ?>
  //UPDATE PROCESS END


});//ready() end



//DATEPICKER INITIALIZATION
$('#order_date,#delivery_date,#cheque_date').datepicker({
      autoclose: true,
      format: 'dd-mm-yyyy',
      todayHighlight: true
    });
    $('#customer_dob,#birthday_person_dob').datepicker({
      calendarWeeks: true,
      todayHighlight: true,
      autoclose: true,
      format: 'dd-mm-yyyy',
      startView: 2
    });
    
    //Datemask dd-mm-yyyy
    //$("#customer_dob,#birthday_person_dob").inputmask("dd-mm-yyyy", {"placeholder": "dd-mm-yyyy"});

    //Timepicker
    /*$('.timepicker').timepicker({
      showInputs: false,
    });*/

    //Sale Items Modal Operations Start
    function show_sales_item_modal(row_id){
      $('#sales_item').modal('toggle');
      //$("#popup_tax_id").select2();

      //Find the item details
      var item_name = $("#td_data_"+row_id+"_0").html();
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
      $("#popup_row_id").val(row_id);
      $("#popup_description").val(description);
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
      $("#description_"+row_id).val(description);
      $("#tr_tax_value_"+row_id).val(tax);//%
      //$("#td_data_"+row_id+"_12").html(tax_type+" "+tax_name);
      
      var item_id=$("#tr_item_id_"+row_id).val();
      make_subtotal(item_id,row_id);
      //calculate_tax(row_id);
      $('#sales_item').modal('toggle');
    }
    function set_tax_value(row_id){
      //get the sales price of the item
      var tax_type = $("#tr_tax_type_"+row_id).val();
      var tax = $("#tr_tax_value_"+row_id).val(); //%
      var item_id=$("#tr_item_id_"+row_id).val();
      var qty=($("#item_qty_"+item_id).val());
          qty = (isNaN(qty)) ? 0 :qty;

      var sales_price = parseFloat($("#sales_price_"+row_id).val());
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
      
      $("#item_discount_"+row_id).val(to_Fixed(discount_amt));
      $("#td_data_"+row_id+"_11").val(to_Fixed(tax_amount));
    }
    //Sale Items Modal Operations End

</script>
<script>
  $(function () {
    $('input').iCheck({
      checkboxClass: 'icheckbox_square-blue',
      radioClass: 'iradio_square-blue',
      increaseArea: '20%' // optional
    });
  });
</script>
<script type="text/javascript">
  shortcut.add("Alt+m",function(e) {
        e.preventDefault();
        $(".show_payments_modal").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });

  shortcut.add("Alt+h",function(e) {
        e.preventDefault();
        $("#hold_invoice").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
  shortcut.add("Alt+c",function(e) {
        e.preventDefault();
        $(".Alt_c").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
  shortcut.add("Alt+a",function(e) {
        e.preventDefault();
        $(".Alt_a").trigger('click');
    },{
        'type':'keydown',
        'propagate':true,
        'target':document
      });
</script>

<script>

//Reset Tooltip
function reset_tooltip() {
  $('[data-toggle="tooltip"]').tooltip("destroy");
  $('[data-toggle="tooltip"]').tooltip(); // re-enabling 
}
$('.search_div').on('scroll', function() {
    if ($(this).scrollTop() + $(this).innerHeight() >= $(this)[0].scrollHeight) {

      if($(".scroll_or_not").val()=="true"){

        //Scroll Restriction Enabled
        $(".scroll_or_not").val("false");
        //Ajax Loader
        $('.ajax-load').show();

        setTimeout(function() {
          //Ajax Request
          load_next_details();  
          //Scroll Restriction Disabled
          $(".scroll_or_not").val("true");
          //Ajax Loader End
          $('.ajax-load').hide();    
        }, 1000);
        
        
      }
      
    }
});

function load_next_details(){
  var last_id = $(".item_box:last").attr("data-item-id");
  get_details(last_id);
}



function get_details(last_id='',show_only_searched=false){

  warehouse_id = $("#warehouse_id").val();

  $.ajax({
      url: '<?php echo $base_url; ?>pos/get_details',
      type: "post",
      data:{
        last_id       : (!show_only_searched) ? last_id : '',
        customer_id   : $("#customer_id").val(),
        id            : $("#category_id").val(),
        store_id      : $("#store_id").val(),
        warehouse_id  : $("#warehouse_id").val(),
        item_name     : $("#item_name").val(),
        //search_it  : $("#search_it").val(),
        brand_id  : $("#brand_id").val(),
        segment_id: $("#pos_segment_id").val(),

      },
      beforeSend: function(){
          $('.ajax-load').show();
      }
  }).done(function(data){
      $('.ajax-load').hide();
      
      if(data=='') {
        $(".error_div").show();
      }
      else{
        $(".error_div").hide();
      }


      if(show_only_searched){
        $(".search_div").html('');
      }
      $(".search_div").append(data);
      reset_tooltip();
  }).fail(function(jqXHR, ajaxOptions, thrownError){
      alert('server not responding...');
  });
}

// === DUE / CREDIT SALE HANDLER ===
$("#btn_due_sale").on("click", function (e) {
  if(typeof isPosAmendMode === 'function' && isPosAmendMode()){
    var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
    var diff = newTotal - amendOrigNetPaidHeld;
    if (diff < -0.009) {
      $("#pas_rm_credit").prop("checked", true);
      inlineRefundManuallyEdited = true;
      refresh_inline_refund_badges();
      toastr["info"]("Staged: Keep Refund as Pay Later (Credit). Click 'Save & Update' at bottom to save & generate invoice.");
      $("#btn_pos_amend_save").focus();
      return;
    }
    var cust_select = $("#customer_id");
    var cust_id = cust_select.val();
    var is_walk_in = $('option:selected', cust_select).attr('data-delete_bit') == 1;
    var cust_name = $('option:selected', cust_select).text();
    if (!cust_id || is_walk_in) {
      prompt_customer_for_due_sale(function() {
        $("#btn_due_sale").trigger("click");
      });
      return;
    }
    inlinePayManuallyEdited = true;
    amendUseModalPayRows = false;
    $("#inline_amend_pay_amt").val("0.00").trigger("input");
    $("#pas_inv_pay_hint").html('<span class="text-warning"><b>Credit / Due Sale staged</b> (Click Save &amp; Update)</span>');
    toastr["success"]("Due Sale staged for " + cust_name + " (Pay Now: 0.00). Click 'Save & Update' at bottom to save & print!");
    $("#btn_pos_amend_save").focus();
    return;
  }
  if ($(".items_table tr").length <= 1) {
    toastr["warning"]("Empty Sales List!!");
    return;
  }
  var cust_select = $("#customer_id");
  var cust_id = cust_select.val();
  var is_walk_in = $('option:selected', cust_select).attr('data-delete_bit') == 1;
  var cust_name = $('option:selected', cust_select).text();

  if (!cust_id || is_walk_in) {
    prompt_customer_for_due_sale(function() {
      $("#btn_due_sale").trigger("click");
    });
    return;
  }

  var tot_grand = $(".tot_grand").text();
  var prev_due_raw = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, ""));
  var prev_due = isNaN(prev_due_raw) ? 0 : Math.max(0, prev_due_raw);

  if (prev_due > 0 && $("#pos_prev_due_box").length > 0) {
    swal({
      title: "Credit / Due Sale",
      text: "New Bill: ৳ " + tot_grand + " (" + cust_name + ")\nCustomer has Previous Due: ৳ " + to_Fixed(prev_due) + ".\nIs customer paying old due today?",
      icon: "info",
      buttons: {
        cancel: "Cancel",
        collect: { text: "Collect Old Due & Save", value: "collect", className: "btn-primary" },
        due_only: { text: "Due Sale Only", value: "due_only" }
      }
    }).then((val) => {
      if (val === "collect") {
        $("#amount_1").val("0");
        $("#prev_due_paid_amt").val("0");
        adjust_payments();
        $("#add_payment_row,#payment_type_1").parent().show();
        $("#amount_1").parent().parent().removeClass('col-md-12').addClass('col-md-6');
        $("#multiple-payments-modal").modal('show');
        setTimeout(function(){ $("#amount_1").focus().select(); }, 350);
      } else if (val === "due_only") {
        $("#prev_due_paid_amt").val("0");
        save_due_sale();
      }
    });
  } else {
    swal({
      title: "Credit Sale Confirmation?",
      text: "Confirm credit / due sale of ৳ " + tot_grand + " to " + cust_name + "?",
      icon: "warning",
      buttons: ["Cancel", "Confirm Due Sale"],
      dangerMode: false,
    }).then((willProceed) => {
      if (willProceed) {
        if ($("#prev_due_paid_amt").length > 0) { $("#prev_due_paid_amt").val("0"); }
        save_due_sale();
      }
    });
  }
});

function save_due_sale() {
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    toastr["warning"]("Invoice Edit mode is active. Use Due Sale stage or Save & Update at bottom.");
    return false;
  }
  var base_url = $("#base_url").val();
  var tot_qty = $(".tot_qty").text();
  var tot_amt = $(".tot_amt").text();
  var tot_disc = $(".tot_disc").text();
  var tot_grand = $(".tot_grand").text();

  var paid_amt = 0;
  var balance = tot_grand;
  var command = (document.getElementById("sales_id")) ? 'update' : 'save';

  $("#btn_due_sale").attr('disabled', true);
  var data = new FormData($('#pos-form')[0]);
  if (!xss_validation(data)) { 
    $("#btn_due_sale").attr('disabled', false);
    return false; 
  }

  $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
  $.ajax({
    type: 'POST',
    url: base_url + 'pos/pos_save_update?command=' + command + '&tot_qty=' + tot_qty + '&tot_amt=' + tot_amt + '&tot_disc=' + tot_disc + '&tot_grand=' + tot_grand + '&paid_amt=' + paid_amt + '&balance=' + balance + '&pay_all=false',
    data: data,
    cache: false,
    contentType: false,
    processData: false,
    success: function (result) {
      result = result.split("<<<###>>>");
      if (result[0] == "success") {
        toastr['success']("Credit / Due Sale completed successfully!");
        if (typeof success !== 'undefined') {
          success.currentTime = 0;
          success.play();
        }

        if (typeof open_pos_invoice_window === 'function') {
          open_pos_invoice_window(result[1], false);
        } else {
          window.open(base_url + "sales/print_invoice/" + result[1] + "?paper=a4", "_blank");
        }

        $(".items_table > tbody").empty();
        $("#hidden_rowcount").val(0);
        final_total();
        get_details(null, true);
        hold_invoice_list();
        $("#init_code").val(result[2]);
        $("#count_id").val(result[3]);
        if (result.length > 5 && result[5] !== undefined) {
          $(".customer_previous_due").html(result[5]);
        }
        if ($("#prev_due_paid_amt").length > 0) { $("#prev_due_paid_amt").val("0"); }
        adjust_payments();
      } else if (result[0] == "failed") {
        toastr['error']("Failed to save Credit Sale! Try again.");
      } else {
        alert(result);
      }
      $("#btn_due_sale").attr('disabled', false);
      $(".overlay").remove();
    },
    error: function() {
      toastr['error']("Server did not respond! Try again.");
      $("#btn_due_sale").attr('disabled', false);
      $(".overlay").remove();
    }
  });
}

// === INTELLIGENT AUTO-SCANNER & AUTO-FOCUS HANDLER ===
$(document).ready(function() {
  setTimeout(function() {
    $("#item_search").focus();
  }, 500);
});

// Re-focus on background click so barcode scanner is always ready
$(document).on("click", function(e) {
  var tag = e.target.tagName.toLowerCase();
  if (tag !== 'input' && tag !== 'textarea' && tag !== 'select' && tag !== 'button' && tag !== 'a' && !$(e.target).closest('.modal, .select2-container, .input-group').length) {
    $("#item_search").focus();
  }
});

// Fast Barcode Direct Lookup & Add
function scan_and_add_code(raw_code) {
  var code = $.trim(raw_code);
  if (!code) return;

  var base_url = $("#base_url").val();
  var store_id = $("#store_id").val();
  var warehouse_id = $("#warehouse_id").val();

  if (!warehouse_id) {
    toastr['warning']("Please Select Warehouse!");
    return;
  }

  $("#item_search").addClass('ui-autocomplete-loading');

  $.ajax({
    url: base_url + 'items/get_json_items_details',
    method: 'GET',
    dataType: 'json',
    data: {
      name: code,
      store_id: store_id,
      warehouse_id: warehouse_id,
      search_for: "sales"
    },
    success: function(res) {
      $("#item_search").removeClass('ui-autocomplete-loading');
      if (res && res.length > 0) {
        var matched = res[0];
        for (var i = 0; i < res.length; i++) {
          if (res[i].item_code && res[i].item_code.toUpperCase() === code.toUpperCase()) {
            matched = res[i];
            break;
          }
          if (res[i].custom_barcode && res[i].custom_barcode.toUpperCase() === code.toUpperCase()) {
            matched = res[i];
            break;
          }
        }

        if (matched.service_bit == 0 && parseFloat(matched.stock) <= 0) {
          toastr["info"](matched.item_code + " — স্টক ০ (বাহির থেকে এনে সেল মোডে যুক্ত হলো)");
        }

        get_item_details(matched.id);
        $("#item_search").val('').focus();
        toastr["success"](matched.item_name + " added!");
        if (typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
      } else {
        toastr["error"]("Barcode '" + code + "' not found!");
        $("#item_search").val('').focus();
      }
    },
    error: function() {
      $("#item_search").removeClass('ui-autocomplete-loading');
      toastr["error"]("Server error occurred!");
    }
  });
}

// Intercept Enter key inside #item_search for barcode scanner
$('#item_search').on("keydown", function(e) {
  if (e.which === 13) {
    e.preventDefault();
    var val = $.trim($(this).val());
    if (val !== '') {
      scan_and_add_code(val);
    }
  }
});

// Toggle Item Grid (Right Column) to give full width to POS table
function apply_pos_grid_state(hide, animate) {
  if (hide) {
    if (animate) {
      $("#pos_right_col").slideUp(200);
    } else {
      $("#pos_right_col").hide();
    }
    $("#pos_left_col").removeClass('col-md-7').addClass('col-md-12');
    $("#btn_toggle_items_grid").removeClass('btn-info').addClass('btn-success');
    $("#btn_toggle_items_grid").html('<i class="fa fa-th-large"></i> <span id="lbl_toggle_grid">Show Grid</span>');
    try { localStorage.setItem('pos_hide_grid', '1'); } catch(e){}
  } else {
    $("#pos_left_col").removeClass('col-md-12').addClass('col-md-7');
    if (animate) {
      $("#pos_right_col").slideDown(200);
    } else {
      $("#pos_right_col").show();
    }
    $("#btn_toggle_items_grid").removeClass('btn-success').addClass('btn-info');
    $("#btn_toggle_items_grid").html('<i class="fa fa-columns"></i> <span id="lbl_toggle_grid">Hide Grid</span>');
    try { localStorage.setItem('pos_hide_grid', '0'); } catch(e){}
  }
}

$(document).on("click", "#btn_toggle_items_grid", function(e) {
  e.preventDefault();
  var is_hidden = $("#pos_right_col").is(":hidden");
  apply_pos_grid_state(!is_hidden, true);
});

$(document).on("click", ".btn_toggle_items_grid_close", function(e) {
  e.preventDefault();
  apply_pos_grid_state(true, true);
});

// Restore preference on load
$(document).ready(function() {
  try {
    if (localStorage.getItem('pos_hide_grid') === '1') {
      apply_pos_grid_state(true, false);
    }
  } catch(e){}
});

// === POS CUSTOMER MOBILE LOOKUP & UNIFIED INVOICE AMENDMENT ===
var amendOrigNetTotal = 0;
var amendOrigNetPaidHeld = 0;

function isPosAmendMode() {
  return (parseInt($("#pos_amend_sales_id").val()) || 0) > 0;
}

var posMobileTimer = null;
var lastAutoSearchedMob = '';
var lastAutoOpenedMob = '';
var posCustRefundCreditRaw = 0;
var posCustLatestSalesId = 0;

function build_customer_invoices_url(custId, salesId) {
  var base_url = $("#base_url").val();
  var parts = [];
  if (custId && parseInt(custId) > 0) { parts.push("customer_id=" + parseInt(custId)); }
  if (salesId && parseInt(salesId) > 0) { parts.push("sales_id=" + parseInt(salesId)); }
  return base_url + "pos/customer_invoices" + (parts.length ? ("?" + parts.join("&")) : "");
}

function render_pos_customer_status(custId, name, mobile, dueStr, deleteBit, refundCreditRaw, latestSalesId) {
  var isWalkIn = (parseInt(deleteBit) === 1 || parseInt(custId) <= 1 || !custId);
  if (refundCreditRaw !== undefined && refundCreditRaw !== null) {
    posCustRefundCreditRaw = parseFloat(refundCreditRaw) || 0;
  } else if (isWalkIn && !isPosAmendMode()) {
    posCustRefundCreditRaw = 0;
  }
  if (latestSalesId !== undefined && latestSalesId !== null) {
    posCustLatestSalesId = parseInt(latestSalesId) || 0;
  } else if (isWalkIn) {
    posCustLatestSalesId = 0;
  }
  var safeName = $('<div>').text(name || 'Walk-in customer').html();
  var safeDue = $('<div>').text(dueStr !== undefined ? dueStr : ($(".customer_previous_due").first().text() || '0.00')).html();
  var dueNum = parseFloat(String(safeDue).replace(/,/g, "")) || 0;
  var html = '<span class="' + (isWalkIn ? '' : 'text-green') + '">' + (!isWalkIn ? '<i class="fa fa-check-circle"></i> ' : 'Customer: ') + '<b id="pos_cust_badge_name">' + safeName + '</b>';
  if (mobile) { html += ' (' + $('<div>').text(mobile).html() + ')'; }
  html += ' &nbsp;|&nbsp; Total Due: <b class="customer_previous_due text-red">' + safeDue + '</b></span>';
  if (!isWalkIn) {
    var invUrl = build_customer_invoices_url(custId, isPosAmendMode() ? $("#pos_amend_sales_id").val() : 0);
    html += ' <a href="' + invUrl + '" target="_blank" class="label label-info" style="margin-left:5px; text-decoration:none;" title="View All Invoices of this Customer (Prev/Next &amp; Print)"><i class="fa fa-files-o"></i> All Invoices</a>';
    if (!isPosAmendMode() && posCustLatestSalesId > 0) {
      html += ' <button type="button" onclick="load_invoice_for_amendment(' + posCustLatestSalesId + ')" class="btn btn-xs btn-primary btn-flat" style="padding:1px 6px; font-size:10px; margin-left:4px;" title="Open Customer Last Invoice to Return / Edit Items"><i class="fa fa-edit"></i> Last Bill (Return/Edit)</button>';
    }
    if (!isPosAmendMode() && dueNum > 0.009) {
      html += ' <button type="button" onclick="open_collect_due_modal()" class="btn btn-xs btn-success btn-flat" style="padding:1px 6px; font-size:10px; margin-left:4px;" title="Customer Pays Old Due Without Loading Any Invoice"><i class="fa fa-money"></i> Collect Due</button>';
    }
    if (posCustRefundCreditRaw > 0.009) {
      html += ' <button type="button" onclick="open_pay_refund_modal()" class="btn btn-xs btn-warning btn-flat" style="padding:1px 6px; font-size:10px; margin-left:4px;" title="Pay Back Return Credit Owed by Shop"><i class="fa fa-reply"></i> Pay Refund (' + to_Fixed(posCustRefundCreditRaw) + ')</button>';
    }
    html += ' <a href="javascript:void(0)" onclick="reset_pos_to_walkin()" style="margin-left:6px;font-size:10px;text-decoration:underline;">Reset</a>';
  }
  $("#pos_mobile_status").html(html);
  if (dueStr !== undefined) {
    $(".customer_previous_due").html(dueStr);
  }
  if (isPosAmendMode()) {
    update_amendment_banner();
  }
}

$(document).on("change", "#customer_id", function() {
  var $opt = $('option:selected', this);
  var cid = $(this).val();
  var txt = $opt.text();
  var dbit = $opt.attr('data-delete_bit');
  if (txt && !isPosAmendMode()) {
    var mob = $.trim($("#pos_mobile_lookup").val());
    render_pos_customer_status(cid, txt, mob, $(".customer_previous_due").first().text() || '0.00', dbit);
  }
});

function reset_pos_to_walkin() {
  $("#pos_mobile_lookup").val('');
  lastAutoSearchedMob = '';
  lastAutoOpenedMob = '';
  posCustRefundCreditRaw = 0;
  if (typeof autoLoadFirstCustomer === 'function') {
    autoLoadFirstCustomer('');
  }
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    exit_amendment_mode(false);
  }
  render_pos_customer_status(0, 'Walk-in customer', '', '0.00', 1, 0);
}

function lookup_pos_customer_by_mobile(forceOpenOnMiss) {
  var mob = $.trim($("#pos_mobile_lookup").val());
  var digits = mob.replace(/[^0-9]/g, '');
  if (!mob) {
    var $opt = $('option:selected', '#customer_id');
    render_pos_customer_status($("#customer_id").val(), $opt.text() || 'Walk-in customer', '', $(".customer_previous_due").first().text() || '0.00', $opt.attr('data-delete_bit'), 0);
    return;
  }
  if (digits.length < 6) {
    $("#pos_mobile_status").html('<span class="text-muted"><i class="fa fa-keyboard-o"></i> Type mobile # (auto-searching...)</span>');
    return;
  }
  if (!forceOpenOnMiss && mob === lastAutoSearchedMob) {
    return;
  }
  lastAutoSearchedMob = mob;

  var base_url = $("#base_url").val();
  $("#pos_mobile_status").html('<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Checking ' + $('<div>').text(mob).html() + '...</span>');
  $.post(base_url + "pos/find_customer_by_mobile", { mobile: mob }, function(resp) {
    if ($.trim($("#pos_mobile_lookup").val()) !== mob) { return; }
    var r = {};
    try { r = (typeof resp === "string") ? JSON.parse(resp) : resp; } catch(e) {}
    if (r && r.found && r.customer) {
      var c = r.customer;
      var opt = new Option(c.customer_name, c.id, true, true);
      $(opt).attr('data-delete_bit', c.delete_bit).attr('data-tot_advance', c.tot_advance);
      $("#customer_id").append(opt).trigger('change');
      set_the_previous_due(c.previous_due, c.tot_advance);
      var latestSid = parseInt(c.latest_sales_id) || 0;
      render_pos_customer_status(c.id, c.customer_name, c.mobile, c.previous_due, c.delete_bit, c.refund_credit_raw || 0, latestSid);
      if (isPosAmendMode()) {
        $("#amend_lbl_customer").text(c.customer_name + (c.mobile ? " (" + c.mobile + ")" : ""));
        $("#amend_all_invoices_link").attr("href", build_customer_invoices_url(c.id, $("#pos_amend_sales_id").val()));
        update_amendment_banner();
      } else {
        $("#hold_invoice").show();
        $("#btn_pos_amend_save").hide();
      }
      toastr["success"]("Customer selected: " + c.customer_name + " — Ready for New Sale or Hold!");
      if (typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
      $("#item_search").focus();
    } else if (forceOpenOnMiss || digits.length >= 11) {
      $("#pos_mobile_status").html('<span class="text-yellow"><i class="fa fa-user-plus"></i> Not found for <b>' + $('<div>').text(mob).html() + '</b> &mdash; Add New Customer</span> <a href="javascript:void(0)" onclick="reset_pos_to_walkin()" style="margin-left:6px;font-size:10px;text-decoration:underline;">Reset</a>');
      if (forceOpenOnMiss || lastAutoOpenedMob !== mob) {
        lastAutoOpenedMob = mob;
        $("#customer-form")[0].reset();
        $("#mobile").val(mob);
        $("#customer-modal").modal("show");
        setTimeout(function() { $("#customer_name").focus(); }, 350);
      }
    } else {
      $("#pos_mobile_status").html('<span class="text-muted"><i class="fa fa-info-circle"></i> Keep typing (11 digits) or press <b>Enter</b> to add <b>' + $('<div>').text(mob).html() + '</b></span>');
    }
  });
}

$("#pos_mobile_lookup").on("input", function() {
  if (posMobileTimer) { clearTimeout(posMobileTimer); }
  posMobileTimer = setTimeout(function() {
    lookup_pos_customer_by_mobile(false);
  }, 280);
});
$("#pos_mobile_lookup").on("keydown", function(e) {
  if (e.which === 13) {
    e.preventDefault();
    if (posMobileTimer) { clearTimeout(posMobileTimer); }
    lookup_pos_customer_by_mobile(true);
  }
});

// Initialize Invoice # Lookup Select2
$(document).ready(function() {
  var base_url = $("#base_url").val();
  $("#pos_invoice_lookup").select2({
    placeholder: "Search Invoice # to Return / Add / Edit...",
    allowClear: true,
    minimumInputLength: 0,
    ajax: {
      url: base_url + "pos/ajax_search_invoices",
      type: "post",
      dataType: "json",
      delay: 200,
      data: function(params) {
        return {
          q: params.term || "",
          customer_id: $("#customer_id").val() || 0,
          segment_id: $("#pos_segment_id").val() || 0,
          page: params.page || 1
        };
      },
      processResults: function(res) {
        return res;
      },
      cache: false
    }
  });

  $("#pos_invoice_lookup").on("select2:select", function(e) {
    if (e.params && e.params.data && e.params.data.id) {
      load_invoice_for_amendment(e.params.data.id);
    }
  });
  $("#pos_invoice_lookup").on("select2:clear", function() {
    exit_amendment_mode(true);
  });
});

function load_invoice_for_amendment(sales_id) {
  var base_url = $("#base_url").val();
  // Preserve any brand-new items already scanned before customer mobile lookup triggered
  var preScanned = [];
  if (!isPosAmendMode() && $("#pos-form-tbody tr").length > 0) {
    $("#pos-form-tbody tr").each(function() {
      var rid = ($(this).attr('id') || '').replace('row_', '');
      var iid = parseInt($("#tr_item_id_" + rid).val()) || 0;
      if (iid > 0) {
        preScanned.push({
          item_id: iid,
          item_name: $("#td_data_" + rid + "_0").text() || '',
          stock: parseFloat($("#td_" + rid + "_1").text()) || 0,
          qty: parseFloat($("#item_qty_" + iid).val()) || 1,
          sales_price: parseFloat($("#sales_price_" + rid).val()) || 0,
          purchase_price: parseFloat($("#tr_sales_price_temp_" + rid).val()) || 0,
          tax_type: $("#tr_tax_type_" + rid).val() || 'Inclusive',
          tax_id: $("#tr_tax_id_" + rid).val() || '',
          tax: parseFloat($("#tr_tax_value_" + rid).val()) || 0,
          tax_name: '',
          item_tax_amt: parseFloat($("#td_data_" + rid + "_11").val()) || 0,
          discount_type: $("#item_discount_type_" + rid).val() || 'Fixed',
          discount: parseFloat($("#item_discount_input_" + rid).val()) || 0,
          service_bit: parseInt($("#service_bit_" + rid).val()) || 0,
          description: $("#description_" + rid).val() || ''
        });
      }
    });
  }
  $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
  $.getJSON(base_url + "pos/fetch_invoice_for_amendment/" + sales_id, function(res) {
    $(".overlay").remove();
    if (!res || !res.ok) {
      toastr["error"]((res && res.message) ? res.message : "Could not load invoice!");
      return;
    }
    var s = res.sale;
    $("#pos_amend_sales_id").val(s.id);
    amendOrigNetTotal = parseFloat(s.orig_net_total) || 0;
    amendOrigNetPaidHeld = parseFloat(s.orig_net_paid_held) || 0;

    // Select Customer & Warehouse (preserve already-selected registered customer if loaded invoice was Walk-in)
    var curCid = parseInt($("#customer_id").val()) || 0;
    var curDbit = parseInt($('option:selected', '#customer_id').attr('data-delete_bit')) || 0;
    var curHasRegCust = (curCid > 1 && curDbit === 0);
    var useCid = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? curCid : s.customer_id;
    var useCname = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? $('option:selected', '#customer_id').text() : s.customer_name;
    var useCmob = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? $.trim($("#pos_mobile_lookup").val()) : (s.customer_mobile || '');
    var usePrevDue = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? ($(".customer_previous_due").first().text() || '0.00') : s.previous_due;
    var useRefCredit = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? posCustRefundCreditRaw : (s.cust_refund_credit_raw || 0);
    var useDbit = (parseInt(s.cust_delete_bit) === 1 && curHasRegCust) ? 0 : s.cust_delete_bit;

    if (!(parseInt(s.cust_delete_bit) === 1 && curHasRegCust)) {
      var cOpt = new Option(s.customer_name, s.customer_id, true, true);
      $(cOpt).attr('data-delete_bit', s.cust_delete_bit).attr('data-tot_advance', s.tot_advance);
      $("#customer_id").append(cOpt).trigger('change');
      set_the_previous_due(s.previous_due, s.tot_advance);
      $("#pos_mobile_lookup").val(s.customer_mobile || '');
    }
    render_pos_customer_status(useCid, useCname, useCmob, usePrevDue, useDbit, useRefCredit);
    if (warehouse_module) {
      $("#warehouse_id").val(s.warehouse_id).trigger('change.select2');
    } else {
      $("#warehouse_id").val(s.warehouse_id);
    }

    $("#discount_input").val(s.discount_to_all_input || 0);
    $("#discount_type").val(s.discount_to_all_type || 'in_percentage');
    amendOrigDiscInput = parseFloat(s.discount_to_all_input) || 0;
    amendOrigDiscType = s.discount_to_all_type || 'in_percentage';
    if ($("#inline_amend_discount").length) {
      $("#inline_amend_discount").val('0');
    }
    $("#other_charges_input").val(s.other_charges_input || 0);
    $("#sales_note_input").val(s.sales_note || '');
    $("#amend_banner_note").val(s.sales_note || '');
    $("#amend_refund_note").val('');
    $("#sales_date").val(s.sales_date_fmt || '');
    $("#due_date").val(s.due_date_fmt || '');

    // Rebuild POS items table with amendment metadata + explicit Return Qty column
    $(".amend-col").show();
    $("#pos-form-tbody").empty();
    $("#hidden_rowcount").val(0);

    var items = res.items || [];
    for (var idx = 0; idx < items.length; idx++) {
      var it = items[idx];
      var rc = idx;
      var qVal = parseFloat(it.net_qty) || 0;
      var qtyHtml = '<div class="input-group input-group-sm" style="width:100%;"><span class="input-group-btn"><button onclick="decrement_qty(' + it.item_id + ',' + rc + ')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-minus text-danger"></i></button></span>'
        + '<input type="text" value="' + format_qty(qVal) + '" class="form-control text-center" onchange="item_qty_input(' + it.item_id + ',' + rc + ')" id="item_qty_' + it.item_id + '" name="item_qty_' + it.item_id + '" style="height:26px; padding:2px 0; font-size:13px; font-weight:bold;">'
        + '<span class="input-group-btn"><button onclick="increment_qty(' + it.item_id + ',' + rc + ')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-plus text-success"></i></button></span></div>';

      var retHtml = '<div class="input-group input-group-sm" style="width:100%;"><span class="input-group-btn"><button onclick="amend_dec_ret(' + rc + ')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;" title="Decrease Return Qty"><i class="fa fa-minus"></i></button></span>'
        + '<input type="text" value="0" class="form-control text-center" onchange="amend_ret_input(' + rc + ')" onkeyup="amend_ret_input(' + rc + ')" id="amend_ret_qty_' + rc + '" style="height:26px; padding:2px 0; font-size:13px; font-weight:bold; color:#b91c1c; background:#fff;">'
        + '<span class="input-group-btn"><button onclick="amend_inc_ret(' + rc + ')" type="button" class="btn btn-danger btn-flat" style="padding:2px 5px; height:26px;" title="Increase Return Qty"><i class="fa fa-plus"></i></button></span></div>';

      var origNote = 'Current Kept: ' + format_qty(qVal) + ' (' + it.item_date_fmt + ')';
      if (parseFloat(it.prev_ret_qty) > 0) {
        origNote += ' | Prev. Ret: ' + format_qty(it.prev_ret_qty);
      }

      var rowHtml = '<tr id="row_' + rc + '" data-row="0" data-item-id="' + it.item_id + '" style="vertical-align:middle;">'
        + '<td id="td_' + rc + '_0" style="vertical-align:middle; padding:4px;">'
        + '<a data-toggle="tooltip" title="Click to Change Tax/Discount" class="pointer text-primary text-bold" style="font-size:13px; line-height:1.25; display:inline-block;" id="td_data_' + rc + '_0" onclick="show_sales_item_modal(' + rc + ')">' + $('<div>').text(it.item_name).html() + '</a>'
        + '<div style="font-size:10px; color:#64748b;">' + origNote + '</div>'
        + '<div id="amend_badge_' + rc + '" style="font-size:11px;"></div>'
        + '<div id="ret_reason_wrap_' + rc + '" style="display:none; margin-top:4px;">'
        + '<input type="text" class="form-control input-sm" list="pos_return_reason_list" id="ret_reason_' + rc + '" name="ret_reason_' + rc + '" placeholder="Return reason (e.g. Damaged, Wrong size)..." style="height:23px; padding:2px 6px; font-size:11px; border-color:#fca5a5; background:#fff;">'
        + '</div>'
        + '</td>'
        + '<td id="td_' + rc + '_1" class="text-center" style="vertical-align:middle; font-size:13px; font-weight:bold; padding:4px;">' + parseFloat(it.stock).toFixed(2) + '</td>'
        + '<td id="td_' + rc + '_2" style="vertical-align:middle; padding:4px;">' + qtyHtml + '</td>'
        + '<td class="amend-col" style="vertical-align:middle; padding:4px; background:#fff5f5;">' + retHtml + '</td>'
        + '<td id="td_' + rc + '_3" class="text-right" style="vertical-align:middle; padding:4px;"><input id="sales_price_' + rc + '" onkeyup="update_price(' + rc + ',' + it.purchase_price + ')" name="sales_price_' + rc + '" type="text" class="form-control text-right" style="height:26px; padding:2px 4px; font-size:13px;" value="' + to_Fixed(it.sales_price) + '"></td>'
        + '<td id="td_' + rc + '_6" class="text-right" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal(' + rc + ')" id="item_discount_' + rc + '" readonly name="item_discount_' + rc + '" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" value="0"></td>'
        + '<td id="td_' + rc + '_11" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Click to Change" id="td_data_' + rc + '_11" onclick="show_sales_item_modal(' + rc + ')" name="td_data_' + rc + '_11" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" readonly value="0"></td>'
        + '<td id="td_' + rc + '_4" class="text-right" style="vertical-align:middle; padding:4px;"><input id="td_data_' + rc + '_4" name="td_data_' + rc + '_4" type="text" class="form-control text-right" style="height:26px; padding:2px 4px; font-weight:bold; font-size:13px; color:#023763; background:#fff;" readonly value="0"></td>'
        + '<td id="td_' + rc + '_5" class="text-center" style="vertical-align:middle; padding:4px;"><a class="fa fa-fw fa-trash-o text-red" style="cursor:pointer;font-size:18px;" onclick="removerow(' + rc + ')" title="Return Full Item?"></a></td>'
        + '<input type="hidden" name="tr_item_id_' + rc + '" id="tr_item_id_' + rc + '" value="' + it.item_id + '">'
        + '<input type="hidden" id="tr_amend_orig_qty_' + rc + '" value="' + qVal + '">'
        + '<input type="hidden" id="tr_sales_price_temp_' + rc + '" name="tr_sales_price_temp_' + rc + '" value="' + it.sales_price + '">'
        + '<input type="hidden" id="tr_tax_type_' + rc + '" name="tr_tax_type_' + rc + '" value="' + it.tax_type + '">'
        + '<input type="hidden" id="tr_tax_id_' + rc + '" name="tr_tax_id_' + rc + '" value="' + it.tax_id + '">'
        + '<input type="hidden" id="tr_tax_value_' + rc + '" name="tr_tax_value_' + rc + '" value="' + it.tax + '">'
        + '<input type="hidden" id="description_' + rc + '" name="description_' + rc + '" value="' + $('<div>').text(it.description || '').html() + '">'
        + '<input type="hidden" id="service_bit_' + rc + '" name="service_bit_' + rc + '" value="' + it.service_bit + '">'
        + '<input type="hidden" id="item_discount_type_' + rc + '" name="item_discount_type_' + rc + '" value="' + it.discount_type + '">'
        + '<input type="hidden" id="item_discount_input_' + rc + '" name="item_discount_input_' + rc + '" value="' + it.discount_input + '">'
        + '</tr>';

      $("#pos-form-tbody").append(rowHtml);
      $("#hidden_rowcount").val(rc + 1);
      make_subtotal(it.item_id, rc);
    }

    var invViewUrl = build_customer_invoices_url(useCid, s.id);
    var dispDate = s.active_date_fmt || s.sales_date_fmt || '';
    if ($("#pos_invoice_lookup").val() != String(s.id)) {
      var invLabel = "#" + s.sales_code + " — " + useCname + " | " + dispDate;
      var invOpt = new Option(invLabel, s.id, true, true);
      $("#pos_invoice_lookup").append(invOpt).trigger('change');
    }
    $("#amend_lbl_code").text("#" + s.sales_code).attr("href", invViewUrl);
    $("#amend_all_invoices_link").attr("href", invViewUrl);
    $("#amend_lbl_date").text(dispDate);
    $("#amend_lbl_customer").text(useCname + (useCmob ? " (" + useCmob + ")" : ""));
    $("#amend_lbl_orig_net").text(to_Fixed(amendOrigNetTotal));
    var invUnpaid = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
    if (invUnpaid > 0.009) {
      $("#amend_lbl_orig_due_tag").html('<span class="text-red">Unpaid Due: ' + to_Fixed(invUnpaid) + '</span>');
    } else {
      $("#amend_lbl_orig_due_tag").html('');
    }
    $("#amend_lbl_paid_held").text(to_Fixed(amendOrigNetPaidHeld));
    $("#pos_amend_banner").slideDown(150);
    $("#pos_amend_settlement_bar").slideDown(150);
    $("#pos_amend_clear_wrap").show();
    $("#hold_invoice").hide();
    $("#btn_pos_amend_save").show();
    inlinePayManuallyEdited = false;
    inlineRefundManuallyEdited = false;
    amendUseModalPayRows = false;
    if (preScanned.length > 0) {
      for (var pi = 0; pi < preScanned.length; pi++) {
        var ps = preScanned[pi];
        if ($("#item_qty_" + ps.item_id).length > 0) {
          var existQ = parseFloat($("#item_qty_" + ps.item_id).val()) || 0;
          var existRc = ($("#item_qty_" + ps.item_id).closest('tr').attr('id') || '').replace('row_', '');
          $("#item_qty_" + ps.item_id).val(format_qty(existQ + ps.qty));
          make_subtotal(ps.item_id, existRc);
        } else {
          addrow('', ps);
          if (ps.qty !== 1) {
            var newRc = ($("#item_qty_" + ps.item_id).closest('tr').attr('id') || '').replace('row_', '');
            $("#item_qty_" + ps.item_id).val(format_qty(ps.qty));
            make_subtotal(ps.item_id, newRc);
          }
        }
      }
      $("#pos_amend_settlement_bar").show();
    }
    update_amendment_banner();
    toastr["info"]("Loaded Invoice #" + s.sales_code + (preScanned.length > 0 ? (" (+ " + preScanned.length + " scanned item merged)") : "") + ". Edit returns/items/deposit, then click 'Save & Update' at bottom to print!");
    if (document.activeElement) { document.activeElement.blur(); }
  });
}

function exit_amendment_mode(keepSearchSelect) {
  $("#pos_amend_sales_id").val(0);
  amendOrigNetTotal = 0;
  amendOrigNetPaidHeld = 0;
  amendOrigDiscInput = 0;
  amendOrigDiscType = 'in_percentage';
  inlinePayManuallyEdited = false;
  inlineRefundManuallyEdited = false;
  amendUseModalPayRows = false;
  $(".amend-col").hide();
  $("#pos_amend_banner").slideUp(150);
  $("#pos_amend_settlement_bar").slideUp(150);
  $("#btn_pos_amend_save").hide();
  $("#hold_invoice").show();
  $("#pos_amend_clear_wrap").hide();
  $("#amend_banner_note").val('');
  $("#amend_refund_note").val('');
  $("#inline_amend_pay_amt").val('0.00');
  $("#inline_amend_old_due").val('0.00');
  $("#inline_amend_refund_amt").val('0.00');
  $("#inline_amend_discount").val('0');
  if (!keepSearchSelect) {
    $("#pos_invoice_lookup").val(null).trigger('change');
  }
  $("#pos-form-tbody").empty();
  $("#hidden_rowcount").val(0);
  $("#discount_input").val(0);
  $("#other_charges_input").val(0);
  $("#sales_note_input").val('');
  var todayFmt = "<?= show_date(date('d-m-Y')); ?>";
  $("#sales_date").val(todayFmt);
  if ($.fn.datepicker && $("#sales_date").data('datepicker')) {
    $("#sales_date").datepicker('update', todayFmt);
  }
  $("#due_date").val('');
  if ($("#amount_1").length) { $("#amount_1").val(''); }
  if ($("#prev_due_paid_amt").length) { $("#prev_due_paid_amt").val('0'); }
  var $opt = $('option:selected', '#customer_id');
  render_pos_customer_status($("#customer_id").val(), $opt.text() || 'Walk-in customer', $.trim($("#pos_mobile_lookup").val()), $(".customer_previous_due").first().text() || '0.00', $opt.attr('data-delete_bit'));
  final_total();
}

$("#btn_pos_amend_clear").on("click", function() {
  exit_amendment_mode(false);
});

$(document).on("input", "#amend_banner_note", function() {
  var val = $(this).val();
  $("#sales_note_input").val(val);
});

function amend_inc_ret(rc) {
  var origQ = parseFloat($("#tr_amend_orig_qty_" + rc).val()) || 0;
  if (origQ <= 0) { return; }
  var curR = parseFloat($("#amend_ret_qty_" + rc).val()) || 0;
  var newR = Math.min(origQ, curR + 1);
  var iid = $("#tr_item_id_" + rc).val();
  $("#amend_ret_qty_" + rc).val(format_qty(newR));
  $("#item_qty_" + iid).val(format_qty(Math.max(0, origQ - newR)));
  make_subtotal(iid, rc);
}

function amend_dec_ret(rc) {
  var origQ = parseFloat($("#tr_amend_orig_qty_" + rc).val()) || 0;
  if (origQ <= 0) { return; }
  var curR = parseFloat($("#amend_ret_qty_" + rc).val()) || 0;
  var newR = Math.max(0, curR - 1);
  var iid = $("#tr_item_id_" + rc).val();
  $("#amend_ret_qty_" + rc).val(format_qty(newR));
  $("#item_qty_" + iid).val(format_qty(Math.max(0, origQ - newR)));
  make_subtotal(iid, rc);
}

function amend_ret_input(rc) {
  var origQ = parseFloat($("#tr_amend_orig_qty_" + rc).val()) || 0;
  if (origQ <= 0) { return; }
  var raw = parseFloat($("#amend_ret_qty_" + rc).val());
  if (isNaN(raw) || raw < 0) { raw = 0; }
  if (raw > origQ) {
    raw = origQ;
    toastr["warning"]("Return Qty cannot exceed original sold qty (" + format_qty(origQ) + ").");
  }
  var iid = $("#tr_item_id_" + rc).val();
  $("#item_qty_" + iid).val(format_qty(Math.max(0, origQ - raw)));
  make_subtotal(iid, rc);
}

function update_amend_row_badge(rowcount) {
  if (!isPosAmendMode()) { return; }
  var $orig = $("#tr_amend_orig_qty_" + rowcount);
  var $badge = $("#amend_badge_" + rowcount);
  if (!$badge.length) { return; }
  var iid = $("#tr_item_id_" + rowcount).val();
  var newQ = parseFloat($("#item_qty_" + iid).val()) || 0;
  var origQ = $orig.length ? (parseFloat($orig.val()) || 0) : 0;
  var $retInp = $("#amend_ret_qty_" + rowcount);
  if ($orig.length && origQ > 0) {
    if (newQ < origQ - 0.0001) {
      var rq = origQ - newQ;
      if ($retInp.length && document.activeElement !== $retInp[0]) {
        $retInp.val(format_qty(rq));
      }
      $badge.html('<span class="label label-danger">Returning: -' + format_qty(rq) + '</span>');
      $("#ret_reason_wrap_" + rowcount).show();
      $("#row_" + rowcount).css("opacity", newQ <= 0 ? "0.68" : "1");
    } else if (newQ > origQ + 0.0001) {
      var aq = newQ - origQ;
      if ($retInp.length && document.activeElement !== $retInp[0]) {
        $retInp.val('0');
      }
      $badge.html('<span class="label label-success">Adding: +' + format_qty(aq) + '</span>');
      $("#ret_reason_wrap_" + rowcount).hide();
      $("#ret_reason_" + rowcount).val('');
      $("#row_" + rowcount).css("opacity", "1");
    } else {
      if ($retInp.length && document.activeElement !== $retInp[0]) {
        $retInp.val('0');
      }
      $badge.html('');
      $("#ret_reason_wrap_" + rowcount).hide();
      $("#ret_reason_" + rowcount).val('');
      $("#row_" + rowcount).css("opacity", "1");
    }
  }
}

function open_collect_due_modal() {
  var cid = parseInt($("#customer_id").val()) || 0;
  var $opt = $('option:selected', '#customer_id');
  var dbit = parseInt($opt.attr('data-delete_bit')) || 0;
  if (cid <= 1 || dbit === 1) {
    toastr["warning"]("Select a registered customer (using Mobile #) to collect previous due.");
    return;
  }
  var liveDue = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, "")) || 0;
  if (liveDue <= 0.009) {
    toastr["info"]($opt.text() + " currently has 0.00 previous due.");
    return;
  }
  $("#cdm_customer_id").val(cid);
  $("#cdm_customer_name").text($opt.text());
  $("#cdm_live_due").text(to_Fixed(liveDue));
  $("#cdm_amount").val(to_Fixed(liveDue));
  $("#cdm_note").val('');
  update_cdm_remaining();
  $("#collect-due-modal").modal("show");
  setTimeout(function() { $("#cdm_amount").focus().select(); }, 350);
}

function update_cdm_remaining() {
  var due = parseFloat(String($("#cdm_live_due").text() || "0").replace(/,/g, "")) || 0;
  var amt = parseFloat($("#cdm_amount").val()) || 0;
  if (amt < 0) { amt = 0; }
  $("#cdm_remaining_due").text(to_Fixed(Math.max(0, due - amt)));
}

$(document).on("click", "#btn_submit_collect_due", function() {
  var base_url = $("#base_url").val();
  var cid = parseInt($("#cdm_customer_id").val()) || 0;
  var amt = parseFloat($("#cdm_amount").val()) || 0;
  var liveDue = parseFloat(String($("#cdm_live_due").text() || "0").replace(/,/g, "")) || 0;
  if (cid <= 1 || amt <= 0) {
    toastr["warning"]("Please enter a valid payment amount greater than 0.");
    return;
  }
  if (amt > liveDue + 0.01) {
    toastr["warning"]("Amount cannot exceed live Previous Due (" + to_Fixed(liveDue) + ").");
    return;
  }
  var $btn = $(this);
  $btn.attr("disabled", true);
  $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
  $.post(base_url + "pos/collect_customer_due", {
    customer_id: cid,
    amount: amt,
    payment_date: $("#cdm_payment_date").val(),
    payment_type: $("#cdm_payment_type").val(),
    account_id: $("#cdm_account_id").val(),
    payment_note: $("#cdm_note").val()
  }, function(res) {
    $btn.attr("disabled", false);
    $(".overlay").remove();
    var r = {};
    try { r = (typeof res === "string") ? JSON.parse(res) : res; } catch(e) {}
    if (r && r.ok) {
      $("#collect-due-modal").modal("hide");
      toastr["success"](r.message || "Previous due payment collected!");
      if (typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
      set_the_previous_due(r.new_due, r.tot_advance || 0);
      var $opt = $('option:selected', '#customer_id');
      render_pos_customer_status(cid, $opt.text(), $.trim($("#pos_mobile_lookup").val()), r.new_due, 0);
      if (isPosAmendMode() && $("#pos_amend_sales_id").val()) {
        load_invoice_for_amendment($("#pos_amend_sales_id").val());
      }
      window.open(build_customer_invoices_url(cid, r.receipt_sales_id || 0), "_blank");
    } else {
      toastr["error"]((r && r.message) ? r.message : "Failed to collect due payment.");
    }
  }).fail(function() {
    $btn.attr("disabled", false);
    $(".overlay").remove();
    toastr["error"]("Server error while saving due payment!");
  });
});

function open_pay_refund_modal() {
  var cid = parseInt($("#customer_id").val()) || 0;
  var $opt = $('option:selected', '#customer_id');
  var sid = isPosAmendMode() ? (parseInt($("#pos_amend_sales_id").val()) || 0) : 0;
  var owed = parseFloat(posCustRefundCreditRaw) || 0;
  if (owed <= 0.009) {
    toastr["info"]("No unpaid Pay-Later refund credit owed to this customer.");
    return;
  }
  $("#prm_customer_id").val(cid);
  $("#prm_sales_id").val(sid);
  $("#prm_customer_name").text($opt.text() || 'Walk-in customer');
  $("#prm_credit_due").text(to_Fixed(owed));
  $("#prm_amount").val(to_Fixed(owed));
  $("#prm_note").val('');
  update_prm_remaining();
  $("#pay-refund-modal").modal("show");
  setTimeout(function() { $("#prm_amount").focus().select(); }, 350);
}

function update_prm_remaining() {
  var owed = parseFloat(String($("#prm_credit_due").text() || "0").replace(/,/g, "")) || 0;
  var amt = parseFloat($("#prm_amount").val()) || 0;
  if (amt < 0) { amt = 0; }
  $("#prm_remaining_due").text(to_Fixed(Math.max(0, owed - amt)));
}

$(document).on("click", "#btn_submit_pay_refund", function() {
  var base_url = $("#base_url").val();
  var cid = parseInt($("#prm_customer_id").val()) || 0;
  var sid = parseInt($("#prm_sales_id").val()) || 0;
  var amt = parseFloat($("#prm_amount").val()) || 0;
  var owed = parseFloat(String($("#prm_credit_due").text() || "0").replace(/,/g, "")) || 0;
  if (amt <= 0) {
    toastr["warning"]("Please enter a valid refund amount greater than 0.");
    return;
  }
  if (amt > owed + 0.01) {
    toastr["warning"]("Amount cannot exceed pending refund credit (" + to_Fixed(owed) + ").");
    return;
  }
  var $btn = $(this);
  $btn.attr("disabled", true);
  $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
  $.post(base_url + "pos/pay_customer_refund", {
    customer_id: cid,
    sales_id: sid,
    amount: amt,
    payment_date: $("#prm_payment_date").val(),
    payment_type: $("#prm_payment_type").val(),
    account_id: $("#prm_account_id").val(),
    payment_note: $("#prm_note").val()
  }, function(res) {
    $btn.attr("disabled", false);
    $(".overlay").remove();
    var r = {};
    try { r = (typeof res === "string") ? JSON.parse(res) : res; } catch(e) {}
    if (r && r.ok) {
      $("#pay-refund-modal").modal("hide");
      toastr["success"](r.message || "Customer refund settled!");
      if (typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
      posCustRefundCreditRaw = parseFloat(r.refund_credit_raw) || 0;
      set_the_previous_due(r.new_due, 0);
      var $opt = $('option:selected', '#customer_id');
      render_pos_customer_status(cid, $opt.text(), $.trim($("#pos_mobile_lookup").val()), r.new_due, $opt.attr('data-delete_bit'), posCustRefundCreditRaw);
      if (isPosAmendMode() && $("#pos_amend_sales_id").val()) {
        load_invoice_for_amendment($("#pos_amend_sales_id").val());
      }
      window.open(build_customer_invoices_url(cid, r.receipt_sales_id || sid || 0), "_blank");
    } else {
      toastr["error"]((r && r.message) ? r.message : "Failed to settle refund.");
    }
  }).fail(function() {
    $btn.attr("disabled", false);
    $(".overlay").remove();
    toastr["error"]("Server error while settling refund!");
  });
});

var inlinePayManuallyEdited = false;
var inlineRefundManuallyEdited = false;
var amendUseModalPayRows = false;
var amendOrigDiscInput = 0;
var amendOrigDiscType = 'in_percentage';

function apply_amend_extra_discount(extraAmt, extraType) {
  var total = parseFloat(String($(".tot_amt").first().text() || "0").replace(/,/g, "")) || 0;
  var origTaka = (amendOrigDiscInput > 0) ? calulate_discount(amendOrigDiscInput, amendOrigDiscType, total) : 0;
  var otherChg = parseFloat($("#other_charges_input").val()) || 0;
  var netDueBase = Math.max(0, total - origTaka + otherChg - amendOrigNetPaidHeld);
  var pctBase = (netDueBase > 0.009) ? netDueBase : Math.max(0, total - origTaka + otherChg);
  var extraVal = parseFloat(extraAmt);
  if (isNaN(extraVal) || extraVal <= 0) {
    $("#discount_type").val(amendOrigDiscType || 'in_percentage');
    $("#discount_input").val(amendOrigDiscInput || 0);
    $("#modal_disc_calc_hint").text(origTaka > 0 ? ('Prev. Discount: ৳ ' + to_Fixed(origTaka)) : '');
  } else {
    var extraTaka = (extraType === 'in_percentage') ? (pctBase * extraVal / 100) : extraVal;
    extraTaka = Math.round(extraTaka * 100) / 100;
    $("#discount_type").val('in_fixed');
    $("#discount_input").val((origTaka + extraTaka).toFixed(2));
    if (extraType === 'in_percentage') {
      $("#modal_disc_calc_hint").text(extraVal + '% of Due (' + to_Fixed(pctBase) + ') = ৳ ' + to_Fixed(extraTaka) + ' off');
    } else {
      $("#modal_disc_calc_hint").text('Extra: ৳ ' + to_Fixed(extraTaka) + (origTaka > 0 ? (' + Prev ' + to_Fixed(origTaka)) : ''));
    }
    if ($("#inline_amend_discount").length && document.activeElement !== $("#inline_amend_discount")[0]) {
      $("#inline_amend_discount").val(extraTaka.toFixed(2));
    }
  }
  final_total();
  adjust_payments();
}

function refresh_inline_refund_badges() {
  var refundable = parseFloat(String($("#pas_lbl_refundable").text() || "0").replace(/,/g, "")) || 0;
  var mode = $('input[name="inline_refund_mode"]:checked').val() || 'refund_now';
  if (mode === 'keep_credit') {
    $("#pas_refund_amt_wrap").hide();
    $("#pas_lbl_ref_paid").text('0.00');
    $("#pas_lbl_ref_credit").text(to_Fixed(refundable));
    $("#ar_mode_credit").iCheck('check').prop('checked', true);
    $("#amend_refund_amount").val('0.00');
  } else {
    $("#pas_refund_amt_wrap").show();
    var p = parseFloat($("#inline_amend_refund_amt").val()) || 0;
    if (p < 0) { p = 0; }
    if (p > refundable) { p = refundable; }
    $("#pas_lbl_ref_paid").text(to_Fixed(p));
    $("#pas_lbl_ref_credit").text(to_Fixed(Math.max(0, refundable - p)));
    $("#ar_mode_now").iCheck('check').prop('checked', true);
    $("#amend_refund_amount").val(to_Fixed(p));
  }
  update_amend_refund_summary();
}

$(document).on('input', '#inline_amend_pay_amt', function() {
  inlinePayManuallyEdited = true;
  amendUseModalPayRows = false;
  var diff = (parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0) - amendOrigNetPaidHeld;
  var pay = parseFloat($(this).val()) || 0;
  if (diff > 0) {
    var rem = Math.max(0, diff - pay);
    $("#pas_inv_pay_hint").html(rem > 0.009 ? ('<span class="text-danger">Remaining Due: ' + to_Fixed(rem) + '</span>') : '<span class="text-success"><b>Full Paid</b></span>');
  }
});

$(document).on('change', '#inline_amend_pay_type, #inline_amend_pay_acc', function() {
  amendUseModalPayRows = false;
});

$(document).on('input', '#inline_amend_discount', function() {
  var dVal = parseFloat($(this).val());
  if (isNaN(dVal) || dVal < 0) { dVal = 0; }
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    apply_amend_extra_discount(dVal, 'in_fixed');
  } else {
    $("#discount_type").val("in_fixed");
    $("#discount_input").val(dVal);
    final_total();
    adjust_payments();
  }
});

$(document).on('input change', '#modal_discount_input, #modal_discount_type', function() {
  var dVal = parseFloat($("#modal_discount_input").val());
  if (isNaN(dVal) || dVal < 0) { dVal = 0; }
  var dType = $("#modal_discount_type").val() || 'in_fixed';
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    apply_amend_extra_discount(dVal, dType);
  } else {
    $("#discount_type").val(dType);
    $("#discount_input").val(dVal);
    final_total();
    adjust_payments();
  }
});

$(document).on('shown.bs.modal', '#multiple-payments-modal', function() {
  if (typeof isPosAmendMode === 'function' && isPosAmendMode()) {
    var curExtra = parseFloat($("#inline_amend_discount").val()) || 0;
    $("#lbl_modal_disc_title").text("Extra Discount / ছাড় (Given Today)");
    $("#modal_discount_input").val(curExtra);
    $("#modal_discount_type").val("in_fixed");
    var totAmtM = parseFloat(String($(".tot_amt").first().text() || "0").replace(/,/g, "")) || 0;
    var origTakaM = (amendOrigDiscInput > 0) ? calulate_discount(amendOrigDiscInput, amendOrigDiscType, totAmtM) : 0;
    $("#modal_disc_calc_hint").text(curExtra > 0 ? ('Extra: ৳ ' + to_Fixed(curExtra) + (origTakaM > 0 ? (' + Prev ' + to_Fixed(origTakaM)) : '')) : (origTakaM > 0 ? ('Prev. Discount: ৳ ' + to_Fixed(origTakaM)) : ''));
    $("#btn_modal_save_only").html('<i class="fa fa-check"></i> Apply Payment (Save at Bottom)');
    $("#btn_modal_save_print").hide();
  } else {
    var curDisc = parseFloat($("#discount_input").val()) || 0;
    var curType = $("#discount_type").val() || 'in_fixed';
    if (curDisc === 0 && curType === 'in_percentage') {
      curType = 'in_fixed';
    }
    $("#lbl_modal_disc_title").text("Discount / ছাড়");
    $("#modal_discount_input").val(curDisc);
    $("#modal_discount_type").val(curType);
    $("#modal_disc_calc_hint").text('');
    $("#btn_modal_save_only").html('<i class="fa fa-save"></i> Save');
    $("#btn_modal_save_print").show();
  }
});

$(document).on('click', '#btn_inline_full_pay', function() {
  var diff = Math.max(0, (parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0) - amendOrigNetPaidHeld);
  $("#inline_amend_pay_amt").val(to_Fixed(diff)).trigger('input');
});

$(document).on('click', '#btn_inline_full_old_due', function() {
  var prevDue = parseFloat(String($("#pas_lbl_old_due").text() || "0").replace(/,/g, "")) || 0;
  $("#inline_amend_old_due").val(to_Fixed(prevDue));
});

$(document).on('change', 'input[name="inline_refund_mode"]', function() {
  var mode = $(this).val();
  var refundable = parseFloat(String($("#pas_lbl_refundable").text() || "0").replace(/,/g, "")) || 0;
  if (mode === 'refund_now' && (parseFloat($("#inline_amend_refund_amt").val()) || 0) <= 0) {
    $("#inline_amend_refund_amt").val(to_Fixed(refundable));
  }
  refresh_inline_refund_badges();
});

$(document).on('input', '#inline_amend_refund_amt', function() {
  inlineRefundManuallyEdited = true;
  refresh_inline_refund_badges();
});

function handle_banner_due_action() {
  var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
  var diff = newTotal - amendOrigNetPaidHeld;
  if (diff > 0.009) {
    open_amendment_settlement('multiple');
  } else {
    open_collect_due_modal();
  }
}

function update_amendment_banner() {
  if (!isPosAmendMode()) { return; }
  var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
  $("#amend_lbl_new_total").text(to_Fixed(newTotal));
  var diff = newTotal - amendOrigNetPaidHeld;
  var cid = parseInt($("#customer_id").val()) || 0;
  var dbit = parseInt($('option:selected', '#customer_id').attr('data-delete_bit')) || 0;
  var isWalkIn = (cid <= 1 || dbit === 1);
  var totalCustDue = isWalkIn ? 0 : (parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, "")) || 0);
  var origInvDue = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
  var otherOldDue = Math.max(0, totalCustDue - origInvDue);

  if (diff > 0.009) {
    $("#amend_lbl_diff").html('<span class="text-red">Extra Payable: ' + to_Fixed(diff) + '</span>');
    var dueBtnLabel = (otherOldDue > 0.009)
      ? ('<i class="fa fa-money"></i> Collect Due / Pay (' + to_Fixed(diff + otherOldDue) + ')')
      : ('<i class="fa fa-money"></i> Collect Due / Pay (' + to_Fixed(diff) + ')');
    $("#btn_banner_pay_due").html(dueBtnLabel).show();
    $("#btn_banner_pay_refund").hide();
    $("#pas_refund_panel, #pas_even_panel").hide();
    $("#pas_collect_panel, #pas_inv_pay_wrap").show();
    $("#pas_lbl_payable").text(to_Fixed(diff));
    if (!inlinePayManuallyEdited) {
      $("#inline_amend_pay_amt").val(to_Fixed(diff));
    }
    var curPay = parseFloat($("#inline_amend_pay_amt").val()) || 0;
    var remDue = Math.max(0, diff - curPay);
    $("#pas_inv_pay_hint").html(remDue > 0.009 ? ('<span class="text-danger">Remaining Due: ' + to_Fixed(remDue) + '</span>') : '<span class="text-success"><b>Full Paid</b></span>');
    if (otherOldDue > 0.009) {
      $("#pas_old_due_wrap").show();
      $("#pas_lbl_old_due").text(to_Fixed(otherOldDue));
    } else {
      $("#pas_old_due_wrap").hide();
    }
  } else if (diff < -0.009) {
    var refAmt = Math.abs(diff);
    $("#amend_lbl_diff").html('<span class="text-green">Refundable: ' + to_Fixed(refAmt) + '</span>');
    if (otherOldDue > 0.009) {
      $("#btn_banner_pay_due").html('<i class="fa fa-money"></i> Collect Old Due (' + to_Fixed(otherOldDue) + ')').show();
    } else {
      $("#btn_banner_pay_due").hide();
    }
    $("#btn_banner_pay_refund").html('<i class="fa fa-reply"></i> Pay Refund (' + to_Fixed(refAmt) + ')').show();
    $("#pas_collect_panel, #pas_inv_pay_wrap, #pas_even_panel").hide();
    $("#pas_refund_panel").show();
    $("#pas_lbl_refundable").text(to_Fixed(refAmt));
    if (!inlineRefundManuallyEdited) {
      $("#inline_amend_refund_amt").val(to_Fixed(refAmt));
    }
    refresh_inline_refund_badges();
  } else {
    $("#amend_lbl_diff").html('<span class="text-primary">Even (0.00)</span>');
    $("#btn_banner_pay_refund").hide();
    $("#pas_refund_panel, #pas_inv_pay_wrap").hide();
    if (otherOldDue > 0.009) {
      $("#btn_banner_pay_due").html('<i class="fa fa-money"></i> Collect Old Due (' + to_Fixed(otherOldDue) + ')').show();
      $("#pas_collect_panel, #pas_old_due_wrap").show();
      $("#pas_lbl_old_due").text(to_Fixed(otherOldDue));
      $("#pas_even_panel").hide();
    } else {
      $("#btn_banner_pay_due").hide();
      $("#pas_collect_panel, #pas_old_due_wrap").hide();
      $("#pas_even_panel").show();
    }
  }
}

function update_amend_refund_summary() {
  var refundable = parseFloat(String($("#ar_refundable").text() || "0").replace(/,/g, "")) || 0;
  var mode = $('input[name="amend_refund_mode"]:checked').val() || 'refund_now';
  if (mode === 'keep_credit') {
    $("#amend_refund_amount").val("0.00");
    $("#ar_payment_fields").hide();
    $("#ar_card_credit").css({'border-color':'#d97706','background':'#fffbeb'});
    $("#ar_card_now").css({'border-color':'#cbd5e1','background':'#fff'});
  } else {
    $("#ar_payment_fields").show();
    $("#ar_card_now").css({'border-color':'#0284c7','background':'#f0f9ff'});
    $("#ar_card_credit").css({'border-color':'#cbd5e1','background':'#fff'});
  }
  var paid = parseFloat($("#amend_refund_amount").val()) || 0;
  if (paid > refundable) { paid = refundable; }
  if (paid < 0) { paid = 0; }
  $("#ar_badge_paid").text(to_Fixed(paid));
  $("#ar_badge_credit").text(to_Fixed(Math.max(0, refundable - paid)));
}

$(document).on('ifChecked ifChanged change', 'input[name="amend_refund_mode"]', function() {
  var mode = $('input[name="amend_refund_mode"]:checked').val() || 'refund_now';
  var refundable = parseFloat(String($("#ar_refundable").text() || "0").replace(/,/g, "")) || 0;
  if (mode === 'refund_now') {
    $("#amend_refund_amount").val(to_Fixed(refundable));
  }
  update_amend_refund_summary();
});

function open_amendment_settlement(triggerMode) {
  var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
  var diff = newTotal - amendOrigNetPaidHeld;

  if (diff < -0.009) {
    var refundable = Math.abs(diff);
    $("#ar_orig_paid").text(to_Fixed(amendOrigNetPaidHeld));
    $("#ar_new_total").text(to_Fixed(newTotal));
    $("#ar_refundable").text(to_Fixed(refundable));
    var curMode = $('input[name="inline_refund_mode"]:checked').val() || 'refund_now';
    var curAmt = parseFloat($("#inline_amend_refund_amt").val());
    if (triggerMode === 'due' || curMode === 'keep_credit') {
      $("#ar_mode_credit").iCheck('check').prop('checked', true);
      $("#amend_refund_amount").val("0.00");
    } else {
      $("#ar_mode_now").iCheck('check').prop('checked', true);
      $("#amend_refund_amount").val(to_Fixed(!isNaN(curAmt) && inlineRefundManuallyEdited ? Math.min(refundable, curAmt) : refundable));
    }
    if ($("#inline_amend_refund_type").val()) { $("#amend_refund_payment_type").val($("#inline_amend_refund_type").val()); }
    if ($("#inline_amend_refund_acc").val()) { $("#amend_refund_account_id").val($("#inline_amend_refund_acc").val()); }
    update_amend_refund_summary();
    $("#amend-refund-modal").modal("show");
    return;
  }

  if (diff > 0.009 || triggerMode === 'multiple' || triggerMode === 'cash') {
    adjust_payments();
    var origInvDueM = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
    var totalCustDueM = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, "")) || 0;
    var otherOldDueM = Math.max(0, totalCustDueM - origInvDueM);
    if (otherOldDueM <= 0.009) {
      $("#pos_prev_due_box").hide();
    } else {
      $(".modal_prev_due_amt").text(to_Fixed(otherOldDueM));
    }
    if (triggerMode === 'cash') {
      $("#add_payment_row,#payment_type_1").parent().hide();
      $("#amount_1").parent().parent().removeClass('col-md-6').addClass('col-md-12');
    } else {
      $("#add_payment_row,#payment_type_1").parent().show();
      $("#amount_1").parent().parent().removeClass('col-md-12').addClass('col-md-6');
    }
    $("#multiple-payments-modal").modal('show');
    setTimeout(function(){
      $("#amount_1").focus().select();
    }, 350);
    return;
  }

  toastr["info"]("Even balance (0.00). Click 'Save & Update' at bottom to save & generate invoice.");
  $("#btn_pos_amend_save").focus();
}

function save_amendment_from_pos(print, pay_all) {
  var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
  var diff = newTotal - amendOrigNetPaidHeld;

  if (pay_all) {
    amendUseModalPayRows = false;
    if (diff < -0.009) {
      var refA = Math.abs(diff);
      $("#pas_rm_now").prop("checked", true);
      $("#inline_amend_refund_amt").val(to_Fixed(refA));
      $("#inline_amend_refund_type").val("Cash");
      inlineRefundManuallyEdited = true;
      refresh_inline_refund_badges();
      toastr["success"]("Full Cash refund staged (" + to_Fixed(refA) + "). Click 'Save & Update' at bottom to save & print!");
    } else if (diff > 0.009) {
      $("#inline_amend_pay_type").val("Cash");
      inlinePayManuallyEdited = true;
      $("#inline_amend_pay_amt").val(to_Fixed(diff)).trigger("input");
      toastr["success"]("Full Cash payment staged (" + to_Fixed(diff) + "). Click 'Save & Update' at bottom to save & print!");
    } else {
      toastr["info"]("Balance is 0.00. Click 'Save & Update' at bottom to save & print!");
    }
    $("#btn_pos_amend_save").focus();
    return;
  }

  // Called when user clicks Save inside #multiple-payments-modal (Cash / Multiple): stage only, do NOT save/print yet!
  var rowCnt = parseInt($("#payment_row_count").val()) || 1;
  var sumModal = 0;
  for (var pi = 1; pi <= rowCnt; pi++) {
    sumModal += (parseFloat($("#amount_" + pi).val()) || 0);
  }
  var origInvDueS = Math.max(0, amendOrigNetTotal - amendOrigNetPaidHeld);
  var totalCustDueS = parseFloat(String($(".customer_previous_due").first().text() || "0").replace(/,/g, "")) || 0;
  var otherOldDueS = Math.max(0, totalCustDueS - origInvDueS);
  var is_walk_in = $('option:selected', "#customer_id").attr('data-delete_bit') == 1;
  if (is_walk_in) { otherOldDueS = 0; }

  var billPart = (diff > 0.009) ? Math.min(sumModal, diff) : 0;
  var oldDuePart = (otherOldDueS > 0.009) ? Math.min(otherOldDueS, Math.max(0, sumModal - billPart)) : 0;

  if (diff > 0.009 && is_walk_in && sumModal + 0.01 < diff) {
    prompt_customer_for_due_sale(function() {
      save_amendment_from_pos(print, false);
    });
    return;
  }
  amendUseModalPayRows = (rowCnt > 1 || billPart > 0);
  inlinePayManuallyEdited = true;
  if (diff > 0.009) {
    $("#inline_amend_pay_amt").val(to_Fixed(billPart)).trigger("input");
    if ($("#payment_type_1").val()) { $("#inline_amend_pay_type").val($("#payment_type_1").val()); }
    if ($("#account_id_1").val() !== undefined) { $("#inline_amend_pay_acc").val($("#account_id_1").val()); }
  }
  if ($("#pas_old_due_wrap").is(":visible") && $("#inline_amend_old_due").length) {
    $("#inline_amend_old_due").val(to_Fixed(oldDuePart));
    if ($("#payment_type_1").val()) { $("#inline_old_due_type").val($("#payment_type_1").val()); }
    if ($("#account_id_1").val() !== undefined) { $("#inline_old_due_acc").val($("#account_id_1").val()); }
  }
  $("#multiple-payments-modal").modal("hide");
  toastr["success"]("Payment staged! Click 'Save & Update' at bottom to save & generate invoice.");
  $("#btn_pos_amend_save").focus();
}

// Bottom "Save & Update" button: THE ONLY button in Amendment Mode that saves to DB & generates/prints invoice!
$(document).on("click", "#btn_pos_amend_save", function() {
  var newTotal = parseFloat(String($(".tot_grand").first().text() || "0").replace(/,/g, "")) || 0;
  var diff = newTotal - amendOrigNetPaidHeld;

  // Sync optional Old Due Deposit from inline bar
  var oldDueAmt = $("#pas_old_due_wrap").is(":visible") ? (parseFloat($("#inline_amend_old_due").val()) || 0) : 0;
  if ($("#prev_due_paid_amt").length) {
    $("#prev_due_paid_amt").val(to_Fixed(oldDueAmt));
    if (oldDueAmt > 0) {
      if ($("#prev_due_payment_type").length && $("#inline_old_due_type").val()) {
        $("#prev_due_payment_type").val($("#inline_old_due_type").val());
      }
      if ($("#prev_due_account_id").length) {
        $("#prev_due_account_id").val($("#inline_old_due_acc").val());
      }
    }
  }

  if (diff < -0.009) {
    var mode = $('input[name="inline_refund_mode"]:checked').val() || 'refund_now';
    var rAmt = (mode === 'keep_credit') ? 0 : (parseFloat($("#inline_amend_refund_amt").val()) || 0);
    var maxR = Math.abs(diff);
    if (rAmt > maxR + 0.01) {
      toastr["warning"]("Refund paid cannot exceed refundable amount (" + to_Fixed(maxR) + ").");
      return;
    }
    $("#amend_refund_amount").val(to_Fixed(rAmt));
    if ($("#inline_amend_refund_type").val()) { $("#amend_refund_payment_type").val($("#inline_amend_refund_type").val()); }
    if ($("#inline_amend_refund_acc").val() !== undefined) { $("#amend_refund_account_id").val($("#inline_amend_refund_acc").val()); }
    if (mode === 'keep_credit') {
      $("#ar_mode_credit").iCheck('check').prop('checked', true);
    } else {
      $("#ar_mode_now").iCheck('check').prop('checked', true);
    }
    submit_invoice_amendment(mode, true, false, 0);
    return;
  }

  if (diff > 0.009) {
    var payNow = parseFloat($("#inline_amend_pay_amt").val()) || 0;
    var is_walk_in = $('option:selected', "#customer_id").attr('data-delete_bit') == 1;
    if (is_walk_in && payNow + 0.01 < diff) {
      prompt_customer_for_due_sale(function() {
        $("#btn_pos_amend_save").trigger("click");
      });
      return;
    }
    if (!amendUseModalPayRows) {
      $("#payment_row_count").val(1);
      $("#amount_1").val(to_Fixed(payNow));
      if ($("#inline_amend_pay_type").val()) { $("#payment_type_1").val($("#inline_amend_pay_type").val()); }
      if ($("#inline_amend_pay_acc").val() !== undefined) { $("#account_id_1").val($("#inline_amend_pay_acc").val()); }
    }
    submit_invoice_amendment(payNow > 0 || oldDueAmt > 0 ? 'collect' : 'due', true, false, diff);
    return;
  }

  // diff == 0
  submit_invoice_amendment(oldDueAmt > 0 ? 'collect' : 'even', true, false, 0);
});

function prompt_customer_for_due_sale(afterSelectCb) {
  window.posPendingDueSaleCb = afterSelectCb || null;
  $("#dcp_mobile_input").val($.trim($("#pos_mobile_lookup").val()) || '');
  $("#dcp_status").html('');
  $("#due-customer-prompt-modal").modal("show");
  setTimeout(function() { $("#dcp_mobile_input").focus().select(); }, 350);
}

$("#dcp_mobile_input").on("keydown", function(e) {
  if (e.which === 13) {
    e.preventDefault();
    $("#btn_dcp_find_attach").trigger("click");
  }
});

$(document).on("click", "#btn_dcp_find_attach", function() {
  var mob = $.trim($("#dcp_mobile_input").val());
  var digits = mob.replace(/[^0-9]/g, '');
  if (digits.length < 6) {
    $("#dcp_status").html('<span class="text-danger">Please enter a valid mobile number (at least 6 digits).</span>');
    $("#dcp_mobile_input").focus();
    return;
  }
  var base_url = $("#base_url").val();
  var $btn = $(this);
  $btn.attr("disabled", true);
  $("#dcp_status").html('<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Searching customer...</span>');
  $.post(base_url + "pos/find_customer_by_mobile", { mobile: mob }, function(resp) {
    $btn.attr("disabled", false);
    var r = {};
    try { r = (typeof resp === "string") ? JSON.parse(resp) : resp; } catch(e) {}
    if (r && r.found && r.customer) {
      var c = r.customer;
      var opt = new Option(c.customer_name, c.id, true, true);
      $(opt).attr('data-delete_bit', c.delete_bit).attr('data-tot_advance', c.tot_advance);
      $("#customer_id").append(opt).trigger('change');
      $("#pos_mobile_lookup").val(c.mobile || mob);
      set_the_previous_due(c.previous_due, c.tot_advance);
      render_pos_customer_status(c.id, c.customer_name, c.mobile, c.previous_due, c.delete_bit, c.refund_credit_raw || 0);
      if (isPosAmendMode()) {
        $("#amend_lbl_customer").text(c.customer_name + (c.mobile ? " (" + c.mobile + ")" : ""));
        $("#amend_all_invoices_link").attr("href", build_customer_invoices_url(c.id, $("#pos_amend_sales_id").val()));
        update_amendment_banner();
      }
      $("#due-customer-prompt-modal").modal("hide");
      toastr["success"]("Customer attached: " + c.customer_name);
      if (typeof window.posPendingDueSaleCb === 'function') {
        var cb = window.posPendingDueSaleCb;
        window.posPendingDueSaleCb = null;
        setTimeout(cb, 150);
      }
    } else {
      $("#due-customer-prompt-modal").modal("hide");
      $("#pos_mobile_lookup").val(mob);
      $("#customer-form")[0].reset();
      $("#mobile").val(mob);
      $("#customer-modal").modal("show");
      setTimeout(function() { $("#customer_name").focus(); }, 350);
    }
  }).fail(function() {
    $btn.attr("disabled", false);
    $("#dcp_status").html('<span class="text-danger">Server error while checking mobile number.</span>');
  });
});

// Popup Refund Settlement "Apply Settlement" button: sets inline settlement WITHOUT saving or generating invoice prematurely!
$("#btn_confirm_amend_refund").on("click", function() {
  var mode = $('input[name="amend_refund_mode"]:checked').val() || 'refund_now';
  var refundable = parseFloat(String($("#ar_refundable").text() || "0").replace(/,/g, "")) || 0;
  var amt = (mode === 'keep_credit') ? 0 : (parseFloat($("#amend_refund_amount").val()) || 0);
  if (amt > refundable + 0.01) {
    toastr["warning"]("Refund Paid Now cannot exceed Refundable (" + to_Fixed(refundable) + ").");
    return;
  }
  inlineRefundManuallyEdited = true;
  if (mode === 'keep_credit') {
    $("#pas_rm_credit").prop('checked', true);
  } else {
    $("#pas_rm_now").prop('checked', true);
  }
  $("#inline_amend_refund_amt").val(to_Fixed(amt));
  if ($("#amend_refund_payment_type").val()) { $("#inline_amend_refund_type").val($("#amend_refund_payment_type").val()); }
  if ($("#amend_refund_account_id").val() !== undefined) { $("#inline_amend_refund_acc").val($("#amend_refund_account_id").val()); }
  refresh_inline_refund_badges();
  $("#amend-refund-modal").modal("hide");
  toastr["success"]("Refund settlement applied! Click 'Save & Update' at the bottom to save & generate invoice.");
  $("#btn_pos_amend_save").focus();
});

function submit_invoice_amendment(settlementMode, printAfter, byCash, collectAmt) {
  var base_url = $("#base_url").val();
  var tot_disc = parseFloat(String($(".tot_disc").first().text() || "0").replace(/,/g, "")) || 0;
  var data = new FormData($('#pos-form')[0]);
  if (!byCash && amendUseModalPayRows) {
    var remCap = Math.max(0, parseFloat(collectAmt) || 0);
    var rowCnt = parseInt($("#payment_row_count").val()) || 1;
    for (var pi = 1; pi <= rowCnt; pi++) {
      var rawAmt = parseFloat(data.get('amount_' + pi)) || 0;
      var billSlice = Math.min(rawAmt, remCap);
      remCap = Math.max(0, remCap - billSlice);
      if (typeof data.set === 'function') {
        data.set('amount_' + pi, billSlice > 0 ? billSlice.toFixed(2) : '0');
      }
    }
  }
  data.append('amend_settlement_mode', settlementMode);
  data.append('tot_disc', tot_disc);
  if (byCash) {
    data.append('by_cash', 'true');
    data.append('amend_collect_amount', collectAmt);
  }
  $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
  $("#btn_confirm_amend_refund, #btn_pos_amend_save").attr('disabled', true);
  $.ajax({
    type: 'POST',
    url: base_url + 'pos/save_invoice_amendment',
    data: data,
    cache: false,
    contentType: false,
    processData: false,
    dataType: 'json',
    success: function(res) {
      $(".overlay").remove();
      $("#btn_confirm_amend_refund, #btn_pos_amend_save").attr('disabled', false);
      if (res && res.ok) {
        $("#amend-refund-modal").modal("hide");
        $("#multiple-payments-modal").modal("hide");
        toastr["success"](res.message || "Invoice updated successfully!");
        if (typeof success !== 'undefined') { success.currentTime = 0; success.play(); }
        if (printAfter !== false) {
          if (typeof open_pos_invoice_window === 'function') {
            open_pos_invoice_window(res.sales_id, true);
          } else {
            window.open(base_url + "sales/print_invoice/" + res.sales_id + "?paper=a4", "_blank");
          }
        }
        exit_amendment_mode(false);
        get_details(null, true);
      } else {
        toastr["error"]((res && res.message) ? res.message : "Failed to update invoice.");
      }
    },
    error: function() {
      $(".overlay").remove();
      $("#btn_confirm_amend_refund, #btn_pos_amend_save").attr('disabled', false);
      toastr["error"]("Server error while updating invoice!");
    }
  });
}


</script> 
</body>
</html>
