<div class="modal fade" id="multiple-payments-modal" tabindex='-1'>
  
  <div class="modal-dialog modal-lg" style="margin:10px auto;">
    <div class="modal-content">
      <div class="modal-header header-custom" style="padding:8px 15px;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title text-center" style="font-size:16px;"><?= $this->lang->line('payments'); ?></h4>
      </div>
      <div class="modal-body" style="padding:10px 14px; max-height:76vh; overflow-y:auto;">
        
    <div class="row">
      <!-- LEFT HAND -->
      <div class="col-md-8">
      <?php 
      if(isset($sales_id) && !empty($sales_id)){
        $sales_rec = get_sales_details($sales_id);
        $coupon_id=$sales_rec->coupon_id;
        $coupon_amt=$sales_rec->coupon_amt;
        $coupon_code = (!empty($coupon_id)) ? get_customer_coupon_details($coupon_id)->code : '';
        $commission_amt = isset($sales_rec->commission_amt) ? store_number_format($sales_rec->commission_amt, 0) : 0;
        $commission_note = isset($sales_rec->commission_note) ? $sales_rec->commission_note : '';
      }
      else{
        $coupon_code='';
        $coupon_amt=0;
        $commission_amt=0;
        $commission_note='';
      }

      ?>
        <div class="box box-solid bg-default">
          
            <div class="box-body">
              <div class="row">
                 <div class="col-md-4">
                  <span for="">
                    <label>
                    <?= $this->lang->line('advance'); ?> : <label class="customer_tot_advance">0.00</label>
                  </label>
                  </span>
                  <div class="checkbox">
                    <label id="click_to_uncheck">
                      <input type="checkbox" id="allow_tot_advance" name="allow_tot_advance"> <?= $this->lang->line('adjust_advance_payment'); ?>
                    </label>
                  </div>
                 </div>

                 <div class="col-md-4">
                  <label for="modal_discount_input" id="lbl_modal_disc_title">Extra Discount / ছাড়</label>
                  <div class="input-group input-group-sm">
                    <input type="text" class="form-control text-right only_currency" id="modal_discount_input" value="0" placeholder="0.00">
                    <span class="input-group-btn" style="width:92px;">
                      <select class="form-control input-sm" id="modal_discount_type" style="padding:2px 4px;">
                        <option value="in_fixed">৳ Fixed</option>
                        <option value="in_percentage">% of Due</option>
                      </select>
                    </span>
                  </div>
                  <div id="modal_disc_calc_hint" style="font-size:10px; color:#047857; margin-top:2px; font-weight:600;"></div>
                 </div>

                 <div class="col-md-4">
                  <span for="">
                    <label>
                    <?= $this->lang->line('discountCouponCode'); ?>
                  </label>
                  </span>
                  <input type="text" class="form-control input-sm" id="coupon_code" name="coupon_code" value="<?=$coupon_code?>">
                  <label class="control-label pull-left" style="font-size:11px;"><?= $this->lang->line('couponType'); ?>:<span class="coupon_type">---</span></label>
                  <label class="control-label pull-right" style="font-size:11px;"><?= $this->lang->line('couponValue'); ?>:<span class="coupon_value">0.00</span></label>
                 </div>

                 <div class="col-md-8 col-md-offset-4 div1 hide">
                   <div class="alert text-left msg_color">
                    <strong id="coupon_code_msg">
                    </strong>
                  </div>
                </div>


              </div>
            </div>
            </div>

        <?php
          $can_collect_prev_due = (permissions('sales_payment_add') && (!isset($sales_id) || empty($sales_id)));
          $payment_types_q = $this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
          $payment_types_list = $payment_types_q ? $payment_types_q->result() : array();
          $default_acc_id = get_store_details()->default_account_id;
        ?>
        <?php if($can_collect_prev_due) { ?>
        <div id="pos_prev_due_box" class="alert" style="display:none; background:#fffaf0; border:1px solid #f39c12; border-left:4px solid #f39c12; color:#7c2d12; padding:8px 12px; margin:0 15px 10px 15px; border-radius:4px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
            <div>
              <strong><i class="fa fa-history text-yellow"></i> Previous Due: &#2547; <span class="modal_prev_due_amt">0.00</span></strong>
              <span style="font-size:11px; color:#666; margin-left:6px;">(Amount above Current Bill automatically adjusts oldest unpaid due first)</span>
            </div>
            <div style="display:flex; gap:5px;">
              <button type="button" id="btn_fill_curr_bill" class="btn btn-xs btn-default" title="Fill only Current Bill amount">
                Current Bill Only
              </button>
              <button type="button" id="btn_fill_prev_due" class="btn btn-xs btn-warning" title="Fill Current Bill + Full Previous Due">
                <i class="fa fa-bolt"></i> Pay Bill + Full Old Due
              </button>
            </div>
          </div>
          <input type="hidden" id="prev_due_paid_amt" name="prev_due_paid_amt" value="0">
          <input type="hidden" id="prev_due_payment_type" name="prev_due_payment_type" value="CASH">
          <input type="hidden" id="prev_due_account_id" name="prev_due_account_id" value="<?= htmlspecialchars((string)$default_acc_id); ?>">
          <span id="prev_due_paid_amt_msg" style="display:none; font-size:11px;" class="text-danger"></span>
        </div>
        <?php } ?>

        <div>

        <?php 
          $atleast_one_payments = 'true';
          if(isset($sales_id) && $sales_id!='') { //For Save Operation or for new entry

          $q22=$this->db->query("select * from db_salespayments where sales_id='$sales_id'");
       if($q22->num_rows()>0){
        $atleast_one_payments = 'false';
        $i=0;
        foreach ($q22->result() as $res22) {
          $i++;
      ?>    
            <div class="col-md-12  payments_div">
            <div class="box box-solid bg-gray">
              <div class="box-body">
                <div class="row">
           
                  <div class="col-md-6">
                    <div class="">
                    <label for="amount_<?= $i;?>"><?= $this->lang->line('amount'); ?></label>
                      <input type="text" class="form-control text-right payment only_currency" value='<?= store_number_format($res22->payment,0)?>' id="amount_<?= $i;?>" name="amount_<?= $i;?>" placeholder="" onkeyup="calculate_payments()">
                        <span id="amount_<?= $i;?>_msg" style="display:none" class="text-danger"></span>
                  </div>
                 </div>
                  <div class="col-md-6">
                    <div class="">
                      <label for="payment_type_<?= $i;?>"><?= $this->lang->line('payment_type'); ?></label>
                      <select class="form-control" id='payment_type_<?= $i;?>' name="payment_type_<?= $i;?>">
                        <?php
                          $q1=$this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                           if($q1->num_rows()>0){
                               foreach($q1->result() as $res1){
                                $selected=($res22->payment_type==$res1->payment_type) ? 'selected' : '';
                               echo "<option $selected value='".$res1->payment_type."'>".$res1->payment_type ."</option>";
                             }
                           }
                           else{
                              echo "No Records Found";
                           }
                          ?>
                      </select>
                      <span id="payment_type_<?= $i;?>_msg" style="display:none" class="text-danger"></span>
                    </div>
                  </div>
              <div class="clearfix"></div>
          </div>  

          <div class="row">
                  <div class="col-md-6">
                    <div class="">
                      <label for="account_id_<?= $i;?>"><?= $this->lang->line('account'); ?></label>
                      <select class="form-control" id='account_id_<?= $i;?>' name="account_id_<?= $i;?>">
                        <option value="">-Select-</option>}
                        <?php
                          echo get_accounts_select_list($res22->account_id);
                          ?>
                      </select>
                      <span id="account_id_<?= $i;?>_msg" style="display:none" class="text-danger"></span>
                    </div>
                  </div>
              <div class="clearfix"></div>
          </div>  

          <div class="row">
                 <div class="col-md-12">
                    <div class="">
                      <label for="payment_note_<?= $i;?>"><?= $this->lang->line('payment_note'); ?></label>
                      <textarea type="text" class="form-control" id="payment_note_<?= $i;?>" name="payment_note_<?= $i;?>" placeholder="" ><?= $res22->payment_note;?></textarea>
                      <span id="payment_note_<?= $i;?>_msg" style="display:none" class="text-danger"></span>
                    </div>
                 </div>
                  
              <div class="clearfix"></div>
          </div>   
          </div>
          </div>
        </div><!-- col-md-12 -->
        <?php } //foreach() ?>
        <input type="hidden" name="payment_row_count" id='payment_row_count' value="<?= $q22->num_rows();?>">
      <?php } //num_rows if() 
            else{
              $atleast_one_payments ='true';
            }
      ?>
         
    <?php 
     } 
     if($atleast_one_payments=='true'){ ?>
        <input type="hidden" name="payment_row_count" id='payment_row_count' value="1">
        

        <div class="col-md-12  payments_div">

          


          <div class="box box-solid bg-gray">
            <div class="box-body">
              <div class="row">
          

                <div class="col-md-6">
                  <div class="">
                  <label for="amount_1"><?= $this->lang->line('amount'); ?></label>
                    <input type="text" class="form-control text-right payment" id="amount_1" name="amount_1" placeholder="" onkeyup="calculate_payments()">
                      <span id="amount_1_msg" style="display:none" class="text-danger"></span>
                </div>
               </div>
                <div class="col-md-6">
                  <div class="">
                    <label for="payment_type_1"><?= $this->lang->line('payment_type'); ?></label>
                    <select class="form-control" id='payment_type_1' name="payment_type_1">
                      <?php
                        $q1=$this->db->query("select * from db_paymenttypes where status=1 and store_id=".get_current_store_id());
                         if($q1->num_rows()>0){
                             foreach($q1->result() as $res1){
                             echo "<option value='".$res1->payment_type."'>".$res1->payment_type ."</option>";
                           }
                         }
                         else{
                            echo "No Records Found";
                         }
                        ?>
                    </select>
                    <span id="payment_type_1_msg" style="display:none" class="text-danger"></span>
                  </div>
                </div>
            <div class="clearfix"></div>
        </div>  
        <div class="row">
                  <div class="col-md-6">
                    <div class="">
                      <label for="account_id_1"><?= $this->lang->line('account'); ?></label>
                      <select class="form-control" id='account_id_1' name="account_id_1">
                        <option value="">-Select-</option>
                        <?= get_accounts_select_list(get_store_details()->default_account_id);?>
                      </select>
                      <span id="account_id_1_msg" style="display:none" class="text-danger"></span>
                    </div>
                  </div>
              <div class="clearfix"></div>
          </div>  
        <div class="row">
               <div class="col-md-12">
                  <div class="">
                    <label for="payment_note_1"><?= $this->lang->line('payment_note'); ?></label>
                    <textarea rows="1" type="text" class="form-control input-sm" id="payment_note_1" name="payment_note_1" placeholder="" ></textarea>
                    <span id="payment_note_1_msg" style="display:none" class="text-danger"></span>
                  </div>
               </div>
                
            <div class="clearfix"></div>
        </div>   
        </div>
        </div>
      </div><!-- col-md-12 -->
    <?php } ?>

    </div>
      


      <div class="row">
              <div class="col-md-12">
              <div class="col-md-12">
              <div class="col-md-12">
                <button type="button" class="btn btn-primary btn-block" id="add_payment_row">Add Payment Row</button>
              </div>
              </div>
            </div>
            </div>

            <div class="row" style="margin-top:10px;">
              <div class="col-md-12">
              <div class="col-md-6">
                <div class="">
                    <label for="commission_amt">3rd-Party Commission (&#2547;)</label>
                    <input type="text" class="form-control text-right only_currency" id="commission_amt" name="commission_amt" value="<?= htmlspecialchars($commission_amt); ?>" placeholder="0">
                </div>
              </div>
              <div class="col-md-6">
                <div class="">
                    <label for="commission_note">Commission Note (Person / Ref)</label>
                    <input type="text" class="form-control" id="commission_note" name="commission_note" value="<?= htmlspecialchars($commission_note); ?>" placeholder="e.g. Tiha Enterprise / Rotor">
                </div>
              </div>
              </div>
            </div>

            <div class="row" style="margin-top:8px;">
              <div class="col-md-12">
              <div class="col-md-12">
              <div class="col-md-12">
                <div class="">
                    <label for="sales_note"><?= $this->lang->line('note'); ?></label>
                    <textarea rows="1" type="text" class="form-control input-sm" id="sales_note" name="sales_note" placeholder="" ><?= (isset($sales_rec->sales_note)) ? htmlspecialchars($sales_rec->sales_note) : ''; ?></textarea>
                    <span id="sales_note_msg" style="display:none" class="text-danger"></span>
                  </div>
              </div>
              </div>
            </div>
            </div>
      </div><!-- col-md-9 -->


      <!-- RIGHT HAND -->
      <div class="col-md-4">

        
        

        <div class="col-md-12">

          <div class="box box-solid bg-blue">
              <div class="box-body">
                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Total Items:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_qty">0.00</span>
                  </div>
                </div>

                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Total:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_amt">0.00</span>
                  </div>
                </div>
                <!--  -->
                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Discount(-):</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_discount">0.00</span>
                  </div>
                </div>
                <!--  -->
                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Coupon Discount(-):</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size coupon_discount_div_amt">0.00</span>
                    <input type="hidden" name="coupon_discount_amt" id='coupon_discount_amt' value="<?=$coupon_amt?>">
                  </div>
                </div>
                <!--  -->
                <div class="row bg-red">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Current Payable:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_payble">0.00</span>
                  </div>
                </div>
                <!--  -->
                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Current Paid:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_paid">0.00</span>
                  </div>
                </div>
                <!--  -->
                <!--  -->
                <div class="row ">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Current Due:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_tot_balance">0.00</span>
                  </div>
                </div>
                <!--  -->
                <div class="row ">
                  <div class="col-md-12 bg-orange">
                    <span class="col-md-6 text-right text-bold ">Change Return:</span>
                    <span class="col-md-6 text-right text-bold  custom-font-size sales_div_change_return">0.00</span>
                  </div>
                </div>
                <!-- Customer Ledger Summary (Visible when customer has Previous Due) -->
                <div class="row prev_due_ledger_row" style="display:none; background:#1c4d7a;">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Previous Due:</span>
                    <span class="col-md-6 text-right text-bold custom-font-size sales_div_prev_due">0.00</span>
                  </div>
                </div>
                <div class="row prev_due_ledger_row" style="display:none; background:#1c4d7a;">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Old Due Paid (-):</span>
                    <span class="col-md-6 text-right text-bold custom-font-size sales_div_prev_due_paid">0.00</span>
                  </div>
                </div>
                <div class="row prev_due_ledger_row" style="display:none; background:#0b6623;">
                  <div class="col-md-12 border-custom-bottom">
                    <span class="col-md-6 text-right text-bold ">Total Paid Today:</span>
                    <span class="col-md-6 text-right text-bold custom-font-size sales_div_grand_cash_today">0.00</span>
                  </div>
                </div>
                <div class="row prev_due_ledger_row" style="display:none; background:#8b0000;">
                  <div class="col-md-12">
                    <span class="col-md-6 text-right text-bold ">Net Total Due:</span>
                    <span class="col-md-6 text-right text-bold custom-font-size sales_div_net_cust_due">0.00</span>
                  </div>
                </div>
                <!--  -->
                                      
              </div>
                    <!-- /.box-body -->
                  </div>
        </div>
      </div>
    </div>
        
      </div>
      <div class="modal-footer" style="padding:8px 15px;">
        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
        <button type="button" id="btn_modal_save_only" class="btn bg-maroon btn-lg make_sale btn-lg" onclick="save()"><i class="fa  fa-save "></i> Save</button>
        <button type="button" id="btn_modal_save_print" class="btn btn-success btn-lg make_sale btn-lg" onclick="save(true)"><i class="fa  fa-print "></i> Save & Print</button>

      </div>
    </div>
    <!-- /.modal-content -->
  </div>
  <!-- /.modal-dialog -->
</div>