
//On Enter Move the cursor to desigtation Id
function shift_cursor(kevent,target){

    if(kevent.keyCode==13){
		$("#"+target).focus();
    }
	
}


$('#save,#update,#create').on("click",function (e) {
	var base_url=$("#base_url").val();

    //Initially flag set true
    var flag=true;

    function check_field(id)
    {

      if(!$("#"+id).val() ) //Also check Others????
        {

            $('#'+id+'_msg').fadeIn(200).show().html('Required Field').addClass('required');
           // $('#'+id).css({'background-color' : '#E8E2E9'});
            flag=false;
        }
        else
        {
             $('#'+id+'_msg').fadeOut(200).hide();
             //$('#'+id).css({'background-color' : '#FFFFFF'});    //White color
        }
    }


   //Validate Input box or selection box should not be blank or empty
	  check_field("customer_id");
    check_field("return_date");
    check_field("return_status");
    //check_field("warehouse_id");
	/*if(!isNaN($("#amount").val()) && parseInt($("#amount").val())==0){
        toastr["error"]("You have entered Payment Amount! <br>Please Select Payment Type!");
        return;
    }*/

	if(flag==false)
	{
		toastr["error"]("You have missed Something to Fillup!");
		return;
	}

	//Atleast one record with qty > 0 must be added in sales table 
    var rowcount=document.getElementById("hidden_rowcount").value;
	var flag1=false;
	for(var n=1;n<=rowcount;n++){
		var qv = parseFloat($("#td_data_"+n+"_3").val());
		if(!isNaN(qv) && qv > 0){
			flag1=true;
		}	
	}
	
    if(flag1==false){
    	toastr["warning"]("Please Enter Return Quantity (> 0) for at least one Item!!");
        $("#item_search").focus();
		return;
    }
    //end

    var tot_total_amt_chk = parseFloat($("#total_amt").text()) || 0;
    if($("#amount").val()!=''){
      var entered_amt = parseFloat($("#amount").val()) || 0;
      if(entered_amt > tot_total_amt_chk + 0.001){
        toastr["warning"]("Refund amount cannot exceed Return Total (" + to_Fixed(tot_total_amt_chk) + ")!");
        $("#amount").focus();
        return;
      }
      if(entered_amt != 0){
          if($("#payment_type").val()==''){
            toastr["warning"]("Please Select Payment Type!!");
            return;
          }
      }
    }

    var tot_subtotal_amt=$("#subtotal_amt").text();
    var other_charges_amt=$("#other_charges_amt").text();//other_charges include tax calcualated amount
    var tot_discount_to_all_amt=$("#discount_to_all_amt").text();
    var tot_round_off_amt=$("#round_off_amt").text();
    var tot_total_amt=$("#total_amt").text();
    var coupon_discount_amt=$("#coupon_discount_amt").text();

    var this_id=this.id;
    
			//if(confirm("Do You Wants to Save Record ?")){
				e.preventDefault();
				data = new FormData($('#sales-form')[0]);//form name
        /*Check XSS Code*/
        if(!xss_validation(data)){ return false; }
        
        $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
        $("#"+this_id).attr('disabled',true);  //Enable Save or Update button
				$.ajax({
				type: 'POST',
				url: base_url+'sales_return/sales_save_and_update?command='+this_id+'&rowcount='+rowcount+'&tot_subtotal_amt='+tot_subtotal_amt+'&tot_discount_to_all_amt='+tot_discount_to_all_amt+'&tot_round_off_amt='+tot_round_off_amt+'&tot_total_amt='+tot_total_amt+"&other_charges_amt="+other_charges_amt+"&coupon_discount_amt="+coupon_discount_amt,
				data: data,
				cache: false,
				contentType: false,
				processData: false,
				success: function(result){
         // alert(result);return;
				result=result.split("<<<###>>>");
					if(result[0]=="success")
					{
						var redirSalesId = (result.length > 2) ? (parseInt(result[2], 10) || 0) : 0;
						if (redirSalesId > 0) {
							location.href = base_url + "sales/invoice/" + redirSalesId;
						} else {
							location.href = base_url + "sales_return/invoice/" + result[1];
						}
					}
					else if(result[0]=="failed")
					{
					   toastr['error']("Sorry! Failed to save Record.Try again");
					}
					else
					{
						alert(result);
					}
					$("#"+this_id).attr('disabled',false);  //Enable Save or Update button
					$(".overlay").remove();

			   }
			   });
		//}
  
});

$("#item_search").bind("paste", function(e){
    $("#item_search").autocomplete('search');
} );

$("#item_search").autocomplete({
    source: function(data, cb){
        $.ajax({
        	autoFocus:true,
            url: $("#base_url").val()+'items/get_json_items_details',
            method: 'GET',
            dataType: 'json',
            /*showHintOnFocus: true,
			autoSelect: true, 
			
			selectInitial :true,*/
			
            data: {
                name: data.term,
                store_id:$("#store_id").val(),
                warehouse_id:$("#warehouse_id").val(),
                search_for:"sales",
            },
            beforeSend: function() {
                if($("#warehouse_id").val()==''){
                  toastr['warning']("Please Select Wareshouse!");
                  $("#warehouse_id").select2('open');
                  $("#item_search").removeClass('ui-autocomplete-loading');
                  return;
                }
                $("#item_search").addClass('ui-autocomplete-loading');
            },
            success: function(res){
              //console.log(res);
                var result;
                result = [
                    {
                        //label: 'No Records Found '+data.term,
                        label: 'No Records Found ',
                        value: ''
                    }
                ];

                if (res.length) {
                    result = $.map(res, function(el){
                      //qty_ = (el.service_bit!=1) ? '--[Qty:'+el.stock+'] --' : '--';
                      qty_ ='--'
                        return {
                            label: el.item_code +qty_+ el.label,
                            value: '',
                            id: el.id,
                            item_name: el.value,
                            stock: el.stock,
                           // mobile: el.mobile,
                            //customer_dob: el.customer_dob,
                            //address: el.address,
                        };
                    });
                }

                cb(result);
            }
        });
    },
        response:function(e,ui){
          if(ui.content.length==1){
            $(this).data('ui-autocomplete')._trigger('select', 'autocompleteselect', ui);
            $(this).autocomplete("close");
          }
          //console.log(ui.content[0].id);
        },
        //loader start
        search: function (e, u) {
        },
        select: function (e, ui) { 
           if(typeof ui.content!='undefined'){
              if(isNaN(ui.content[0].id)){
                return;
              }
              var stock=ui.content[0].stock;
              var item_id=ui.content[0].id;
            }
            else{
              var stock=ui.item.stock;
              var item_id=ui.item.id;
            }

            /*if(parseFloat(stock)<=0){
              toastr["warning"]("Only "+stock+" Items in Stock!!");
              failed.currentTime = 0; 
              failed.play();
              return false;
            }
            else{*/
              if(restrict_quantity(item_id)){
                return_row_with_data(item_id);  
              }
            /*}*/
            
            $("#item_search").val('');
            
        },   
        //loader end
});

function check_same_item(item_id){

  if($("#sales_table tr").length>1){
    var rowcount=$("#hidden_rowcount").val();
    for(i=0;i<=rowcount;i++){
            if($("#tr_item_id_"+i).val()==item_id){
              increment_qty(i);
              failed.currentTime = 0;
              failed.play();
              return false;
            }
      }//end for
  }
  return true;
}

function return_row_with_data(item_id){
  //CHECK SAME ITEM ALREADY EXIST IN ITEMS TABLE 
  var item_check=check_same_item(item_id);
  if(!item_check){return false;}
  //END
  
  $("#item_search").addClass('ui-autocomplete-loader-center');
  /*Check purchase id avaialable or not*/
  if(!document.getElementById("sales_id")){
    var sales_id='';
  }else{
    var sales_id=$("#sales_id").val()
  }
  /*end*/

	var base_url=$("#base_url").val();
	var rowcount=$("#hidden_rowcount").val();
	$.post(base_url+"sales_return/return_row_with_data/"+rowcount+"/"+item_id,{sales_id:sales_id},function(result){
        //alert(result);
        if(result=='item_not_exist'){
          toastr["error"]("Sorry! This Item Not exist in this Sales Entry!!");
         
        }
        else{
          $('#sales_table tbody').append(result);
          $("#hidden_rowcount").val(parseInt(rowcount)+1);
          success.currentTime = 0;
          success.play();
          enable_or_disable_item_discount(); 
        }


        $("#item_search").removeClass('ui-autocomplete-loader-center');
    }); 
}
function update_row_kept_qty(rowcount) {
  var q = parseFloat($("#td_data_" + rowcount + "_3").val()) || 0;
  var maxQ = parseFloat($("#tr_available_qty_" + rowcount + "_13").val()) || 0;
  var kept = Math.max(0, maxQ - q);
  var $el = $("#kept_qty_" + rowcount);
  if ($el.length) {
    $el.text(format_qty(kept));
    $el.removeClass('label-success label-default').addClass(kept > 0 ? 'label-success' : 'label-default');
  }
}

function set_row_max_qty(rowcount) {
  var maxQ = parseFloat($("#tr_available_qty_" + rowcount + "_13").val()) || 0;
  $("#td_data_" + rowcount + "_3").val(format_qty(maxQ));
  update_row_kept_qty(rowcount);
  calculate_tax(rowcount);
}

function update_settlement_ui() {
  var retTotal = parseFloat($("#total_amt").text()) || 0;
  if (typeof hasLinkedSale !== 'undefined' && hasLinkedSale) {
    var newTotal = Math.max(0, origSaleTotal - retTotal);
    $("#sum_new_total").text(to_Fixed(newTotal));
    var diff = newTotal - origSalePaid;
    if (diff >= 0) {
      $("#sum_outcome_label").text("Remaining Balance Due from Customer");
      $("#sum_outcome_val").removeClass('text-green').addClass('text-red').text(to_Fixed(diff));
      $("#settlement_due_box").show();
      $("#settlement_refund_choice").hide();
      var manual = $("#force_manual_refund").is(":checked");
      if (save_operation() && !manual) {
        $("#amount").val("0.00");
        $("#refund_payment_fields").hide();
      } else if (manual) {
        $("#refund_payment_fields").show();
      }
      $("#settlement_due_text").html(
        "Invoice Due adjusted from <b>" + to_Fixed(origSaleDue) + "</b> to <b class='text-primary'>" + to_Fixed(diff) + "</b>. No cash refund required."
      );
    } else {
      var refundable = Math.min(retTotal, Math.abs(diff));
      $("#sum_outcome_label").text("Overpaid / Refundable to Customer");
      $("#sum_outcome_val").removeClass('text-red').addClass('text-green').text(to_Fixed(refundable));
      $("#settlement_due_box").hide();
      $("#settlement_refund_choice").show();
      if (save_operation()) {
        var mode = $('input[name="refund_mode"]:checked').val() || 'refund_now';
        if (mode === 'keep_credit') {
          $("#amount").val("0.00");
          $("#refund_payment_fields").hide();
          $("#card_keep_credit").css({'border-color':'#d97706','background':'#fffbeb'});
          $("#card_refund_now").css({'border-color':'#cbd5e1','background':'#fff'});
        } else {
          $("#refund_payment_fields").show();
          $("#amount").val(to_Fixed(refundable));
          $("#card_refund_now").css({'border-color':'#0284c7','background':'#f0f9ff'});
          $("#card_keep_credit").css({'border-color':'#cbd5e1','background':'#fff'});
        }
      }
    }
  }
  update_settlement_summary();
}

function apply_refund_mode() {
  if (typeof update_settlement_ui === 'function') {
    update_settlement_ui();
  }
}

function toggle_manual_refund() {
  if ($("#force_manual_refund").is(":checked")) {
    $("#refund_payment_fields").slideDown('fast');
  } else {
    $("#amount").val("0.00");
    $("#refund_payment_fields").slideUp('fast');
  }
  update_settlement_summary();
}

function update_settlement_summary() {
  var retTotal = parseFloat($("#total_amt").text()) || 0;
  var amtPaid = parseFloat($("#amount").val()) || 0;
  if (amtPaid < 0) { amtPaid = 0; }
  var remBase = retTotal;
  if (typeof hasLinkedSale !== 'undefined' && hasLinkedSale) {
    var newTotal = Math.max(0, origSaleTotal - retTotal);
    remBase = Math.max(0, origSalePaid - newTotal);
  }
  var remDue = Math.max(0, remBase - amtPaid);
  $("#badge_refund_paid").text(to_Fixed(amtPaid));
  $("#badge_return_due").text(to_Fixed(remDue));
}

//INCREMENT ITEM
function increment_qty(rowcount){
  
  var item_qty=parseFloat($("#td_data_"+rowcount+"_3").val()) || 0;
  var available_qty=parseFloat($("#tr_available_qty_"+rowcount+"_13").val()) || 0;
  if(item_qty < available_qty){
    var next_qty = Math.min(available_qty, item_qty + 1);
    $("#td_data_"+rowcount+"_3").val(format_qty(next_qty));
    update_row_kept_qty(rowcount);
    calculate_tax(rowcount);
  } else {
    toastr["warning"]("Maximum returnable quantity is " + format_qty(available_qty) + "!");
    failed.currentTime = 0;
    failed.play();
  }
}
//DECREMENT ITEM
function decrement_qty(rowcount){
  var $inp = $("#td_data_"+rowcount+"_3");
  var isLinked = ($inp.attr("data-linked") === "1");
  var minQty = isLinked ? 0 : 1;
  var item_qty=parseFloat($inp.val()) || 0;
  if(item_qty <= minQty){
    $inp.val(format_qty(minQty));
    update_row_kept_qty(rowcount);
    calculate_tax(rowcount);
    return;
  }
  $inp.val(format_qty(Math.max(minQty, item_qty - 1)));
  update_row_kept_qty(rowcount);
  calculate_tax(rowcount);
}
function validate_and_calc_row(rowcount){
  var $inp = $("#td_data_"+rowcount+"_3");
  var raw = $.trim($inp.val());
  if(raw === ''){ return; }
  var q = parseFloat(raw);
  if(isNaN(q) || q < 0){ q = 0; $inp.val('0'); }
  var isLinked = ($inp.attr("data-linked") === "1");
  var maxQty = parseFloat($("#tr_available_qty_"+rowcount+"_13").val()) || 0;
  if(isLinked && q > maxQty){
    toastr["warning"]("Max returnable qty is " + format_qty(maxQty) + "!");
    q = maxQty;
    $inp.val(format_qty(maxQty));
  }
  update_row_kept_qty(rowcount);
  calculate_tax(rowcount);
}
function fill_all_returnable_qty(){
  var rowcount = parseInt($("#hidden_rowcount").val()) || 0;
  for(var i=1;i<=rowcount;i++){
    if(document.getElementById("td_data_"+i+"_3")){
      var maxQty = parseFloat($("#tr_available_qty_"+i+"_13").val()) || 0;
      $("#td_data_"+i+"_3").val(format_qty(maxQty));
      update_row_kept_qty(i);
      calculate_tax(i);
    }
  }
}
function clear_all_return_qty(){
  var rowcount = parseInt($("#hidden_rowcount").val()) || 0;
  for(var i=1;i<=rowcount;i++){
    if(document.getElementById("td_data_"+i+"_3")){
      $("#td_data_"+i+"_3").val('0');
      update_row_kept_qty(i);
      calculate_tax(i);
    }
  }
}

function update_paid_payment_total() {
  var rowcount=$("#paid_amt_tot").attr("data-rowcount");
  var tot=0;
  for(i=1;i<rowcount;i++){
    if(document.getElementById("paid_amt_"+i)){
      tot += parseFloat($("#paid_amt_"+i).html());
    }
  }
  $("#paid_amt_tot").html(to_Fixed(tot));
}
function delete_payment(payment_id){
 if(confirm("Do You Wants to Delete Record ?")){
    var base_url=$("#base_url").val();
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
   $.post(base_url+"sales_return/delete_payment",{payment_id:payment_id},function(result){
   //alert(result);return;
   result=result;
     if(result=="success")
        { 
          toastr["success"]("Record Deleted Successfully!");
          $("#payment_row_"+payment_id).remove();
          success.currentTime = 0; 
          success.play();
        }
        else if(result=="failed"){
          toastr["error"]("Failed to Delete .Try again!");
          failed.currentTime = 0; 
          failed.play();
        }
        else{
          toastr["error"](result);
          failed.currentTime = 0; 
          failed.play();
        }
        $(".overlay").remove();
        update_paid_payment_total();
   });
   }//end confirmation   
  }

  //Delete Record start
function delete_return(q_id)
{
  var base_url=$("#base_url").val();
   if(confirm("Do You Wants to Delete Record ?")){
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.post(base_url+"sales_return/delete_return",{q_id:q_id},function(result){
   //alert(result);return;
     if(result=="success")
        {
          toastr["success"]("Record Deleted Successfully!");
          $('#example2').DataTable().ajax.reload();
        }
        else if(result=="failed"){
          toastr["error"]("Failed to Delete .Try again!");
        }
        else{
           toastr["error"](result);
        }
        $(".overlay").remove();
        return false;
   });
   }//end confirmation
}
//Delete Record end
function multi_delete(){
  var base_url=$("#base_url").val();
    var this_id=this.id;
    
    if(confirm("Are you sure ?")){
      data = new FormData($('#table_form')[0]);//form name
      /*Check XSS Code*/
      if(!xss_validation(data)){ return false; }
      
      $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
      $("#"+this_id).attr('disabled',true);  //Enable Save or Update button
      $.ajax({
      type: 'POST',
      url: base_url+'sales_return/multi_delete',
      data: data,
      cache: false,
      contentType: false,
      processData: false,
      success: function(result){
        result=result;
  //alert(result);return;
        if(result=="success")
        {
          toastr["success"]("Record Deleted Successfully!");
          success.currentTime = 0; 
            success.play();
          $('#example2').DataTable().ajax.reload();
          $(".delete_btn").hide();
          $(".group_check").prop("checked",false).iCheck('update');
        }
        else if(result=="failed")
        {
           toastr["error"]("Sorry! Failed to save Record.Try again!");
           failed.currentTime = 0; 
           failed.play();
        }
        else
        {
          toastr["error"](result);
          failed.currentTime = 0; 
            failed.play();
        }
        $("#"+this_id).attr('disabled',false);  //Enable Save or Update button
        $(".overlay").remove();
       }
       });
  }
  //e.preventDefault
}

function pay_now(return_id){
  var base_url=$("#base_url").val();
  $.post(base_url+'sales_return/show_pay_now_modal', {return_id: return_id}, function(result) {
    $(".pay_now_modal").html('').html(result);
    //Date picker
    $('.datepicker').datepicker({
      autoclose: true,
    format: 'dd-mm-yyyy',
     todayHighlight: true
    });
    $('#pay_now').modal('toggle');

  });
}
function view_payments(return_id){
  var base_url=$("#base_url").val();
  $.post(base_url+'sales_return/view_payments_modal', {return_id: return_id}, function(result) {
    $(".view_payments_modal").html('').html(result);
    $('#view_payments_modal').modal('toggle');
  });
}

function save_payment(return_id){
  var base_url=$("#base_url").val();

    //Initially flag set true
    var flag=true;

    function check_field(id)
    {

      if(!$("#"+id).val() ) //Also check Others????
        {

            $('#'+id+'_msg').fadeIn(200).show().html('Required Field').addClass('required');
           // $('#'+id).css({'background-color' : '#E8E2E9'});
            flag=false;
        }
        else
        {
             $('#'+id+'_msg').fadeOut(200).hide();
             //$('#'+id).css({'background-color' : '#FFFFFF'});    //White color
        }
    }


   //Validate Input box or selection box should not be blank or empty
    check_field("amount");
    check_field("payment_date");


    var payment_date=$("#payment_date").val();
    var amount=$("#amount").val();
    var payment_type=$("#payment_type").val();
    var payment_note=$("#payment_note").val();
    var account_id=$("#account_id").val();
    var customer_id=$("#customer_id").val();

    if(amount == 0){
      toastr["error"]("Please Enter Valid Amount!");
      return false; 
    }

    if(amount > parseFloat($("#due_amount_temp").html())){
      toastr["error"]("Entered Amount Should not be Greater than Due Amount!");
      return false;
    }

    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $(".payment_save").attr('disabled',true);  //Enable Save or Update button
    $.post(base_url+'sales_return/save_payment', {customer_id:customer_id,account_id:account_id,return_id: return_id,payment_type:payment_type,amount:amount,payment_date:payment_date,payment_note:payment_note}, function(result) {
      result=result;
  //alert(result);return;
        if(result=="success")
        {
          $('#pay_now').modal('toggle');
          toastr["success"]("Payment Recorded Successfully!");
          success.currentTime = 0; 
          success.play();
          $('#example2').DataTable().ajax.reload();
        }
        else if(result=="failed")
        {
           toastr["error"]("Sorry! Failed to save Record.Try again!");
           failed.currentTime = 0; 
           failed.play();
        }
        else
        {
          toastr["error"](result);
          failed.currentTime = 0; 
          failed.play();
        }
        $(".payment_save").attr('disabled',false);  //Enable Save or Update button
        $(".overlay").remove();
    });
}

function delete_sales_payment(payment_id){
 if(confirm("Do You Wants to Delete Record ?")){
    var base_url=$("#base_url").val();
    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
   $.post(base_url+"sales_return/delete_payment",{payment_id:payment_id},function(result){
   //alert(result);return;
   result=result;
     if(result=="success")
        {
          $('#view_payments_modal').modal('toggle');
          toastr["success"]("Record Deleted Successfully!");
          success.currentTime = 0; 
          success.play();
          $('#example2').DataTable().ajax.reload();
        }
        else if(result=="failed"){
          toastr["error"]("Failed to Delete .Try again!");
          failed.currentTime = 0; 
          failed.play();
        }
        else{
          toastr["error"](result);
          failed.currentTime = 0; 
          failed.play();
        }
        $(".overlay").remove();
   });
   }//end confirmation   
  }

  function restrict_quantity(item_id) {
  	var rowcount=$("#hidden_rowcount").val();
  	var available_qty = 0;
  	var count_item_qty = 0;
  	var selected_item_id = 0;
      for(i=1;i<=rowcount;i++){
        if(document.getElementById("tr_item_id_"+i)){
        	selected_item_id = $("#tr_item_id_"+i).val();
            if(parseInt(item_id)==parseInt(selected_item_id)){
	             available_qty = parseFloat($("#tr_available_qty_"+i+"_13").val());
	             count_item_qty += parseFloat($("#td_data_"+i+"_3").val());
          }
        }
      }//end for
      if(available_qty!=0 && count_item_qty>=available_qty){
        toastr["warning"]("Only "+available_qty+" Items in Stock!!");
        failed.currentTime = 0; 
        failed.play();
      	return false;
      }
      return true;
  }

  /*$("#warehouse_id").on("change",function(event) {
    $('#sales_table tbody').html('');
    final_total();
    if($("#warehouse_id").val()!=''){
      $("#item_search").attr({ disabled: false,});
    }
    else{
     $("#item_search").attr({ disabled: true,}); 
    }
  });*/


function get_coupon_details(){
  var input_box = $("#coupon_code");
  var coupon_code = $.trim(input_box.val());
  var customer_id = $("#customer_id").val();
  var base_url=$("#base_url").val();

  var coupon_type='';
  var coupon_value=0;
  if(coupon_code!=''){
    input_box.addClass('ui-autocomplete-loading');
    $.post(base_url+'customer_coupon/get_coupon_details', {invoice_type: 'return', coupon_code: coupon_code,customer_id:customer_id}, function(data, textStatus, xhr) {
      var json = $.parseJSON(data);
      coupon_value=json.coupon_value;
      coupon_type=json.coupon_type;

      $(".coupon_value").html(to_Fixed(coupon_value));
      $(".coupon_type").html(coupon_type);  

      $(".div1").removeClass('hide');
      
      if(json.expire_status=='Valid'){
        $(".msg_color").removeClass('alert-warning').addClass('alert-success');
      }
      else{
       $(".msg_color").removeClass('alert-success').addClass('alert-warning'); 
      }
      $("#coupon_code_msg").text(json.message);

      input_box.removeClass('ui-autocomplete-loading');

      final_total();
    });
  }else{
    $(".div1").addClass('hide');
    $(".coupon_value").html(to_Fixed(coupon_value));
    $(".coupon_type").html(coupon_type);  
    final_total();
  }  
}


$("#coupon_code, #customer_id").on("change",function() {
  get_coupon_details();
});
$('#coupon_code').keypress(function (e) {
 var key = e.which;
 // the enter key code
 if(key == 13){
    get_coupon_details();  
  }
});

// Bind both iCheck events (ifChecked/ifChanged) and native change so clicking radio/checkbox cards always updates refund fields
$(document).on('ifChecked ifChanged change', 'input[name="refund_mode"]', function() {
  apply_refund_mode();
});
$(document).on('ifChanged change', '#force_manual_refund', function() {
  toggle_manual_refund();
});