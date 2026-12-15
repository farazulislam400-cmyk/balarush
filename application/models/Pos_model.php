<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pos_model extends CI_Model {

	public function inclusive($price='',$tax_per){
		return ($tax_per!=0) ? $price/(($tax_per/100)+1)/10 : $tax_per;
	}

	public function get_item_details($item_id)
	{
		  $this->db->select("b.id as tax_id, a.*,b.tax,b.tax_name");
	      $this->db->from("db_items a");
	      $this->db->join("db_tax b","b.id=a.tax_id","left");
	      $this->db->where("a.status=1");
	      $this->db->where("a.id",$item_id);
		  //echo $this->db->get_compiled_select();exit();
		  $res1=$this->db->get()->row();

	      $item_tax_amt = ($res1->tax_type=='Inclusive') ? calculate_inclusive($res1->sales_price,$res1->tax) :calculate_exclusive($res1->sales_price,$res1->tax);
	      
	      $warehouse_stock = total_available_qty_items_of_warehouse($this->input->post('warehouse_id'),null,$item_id);
	      $item_array = array(
	      				'id' 					=> $res1->id,
	      				'item_name' 			=> $res1->item_name,
	      				'stock' 				=> $warehouse_stock,
	      				'sales_price' 			=> $res1->sales_price,
	      				'purchase_price' 		=> $res1->purchase_price,
	      				'tax_id' 				=> $res1->tax_id,
	      				'tax_type' 				=> $res1->tax_type,
	      				'tax' 					=> $res1->tax,
	      				'tax_name' 				=> $res1->tax_name,
	      				'item_tax_amt' 			=> $item_tax_amt,
	      				'discount_type' 		=> $res1->discount_type,
	      				'discount' 				=> $res1->discount,
	      				'service_bit' 			=> $res1->service_bit,
	      );

	      return json_encode($item_array);

	}

	public function get_details(){

		//echo "<pre>";print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();

		$data=$this->data;
		extract($data);
		extract($_POST);
		$CI =& get_instance();
		
		
		  $i=0;
		 
		  if(!empty($id)){
		  	$this->db->where(" a.category_id=$id ");
		  }
		  if($brand_id!=''){
		  	$this->db->where(" a.brand_id=$brand_id");
		  }
		  if(!empty($segment_id)){
		  	$this->db->where(" a.segment_id=$segment_id");
		  }
		  
		  $this->db->select("a.*,b.tax,b.tax_name");

		  $this->db->join(" db_tax b ","b.id=a.tax_id",'left');
		  
		  $this->db->from("db_items as a");
		  $this->db->where("a.store_id",$store_id);
		  $this->db->where("a.status",1);
		  if(!empty($item_name)){
		  	$this->db->where("upper(a.item_name) like upper('%".$item_name."%')");
		  }
		  if(isset($last_id) && !empty($last_id)){
		  	$this->db->where("a.id>".$last_id);
		  }
		  $this->db->limit(30);

		  //echo $this->db->get_compiled_select();exit();

	      $q2=$this->db->get();
	      $table='';
	      if($q2->num_rows()>0){
	        foreach($q2->result() as $res2){
	        	if($res2->item_group=='Variants'){continue;}
	        	$w_stock = total_available_qty_items_of_warehouse($warehouse_id,$store_id,$res2->id);
	        	$item_code = $res2->item_code;
	        	$item_tax_type = $res2->tax_type;
	        	$item_tax_id = $res2->tax_id;


	        	$discount_type = $res2->discount_type;
	        	$discount = $res2->discount;
	        	

	        	$item_sales_price = get_price_level_price($customer_id,$res2->sales_price);
				$item_sales_price = number_format($item_sales_price,decimals(),'.','');

	        	$item_cost = $res2->purchase_price;
	        	$item_tax = $res2->tax;
	        	$item_tax_name = $res2->tax_name;
	        	$service_bit = $res2->service_bit;
	        	$item_sales_qty = 1;

				$item_tax_amt = ($item_tax_type=='Inclusive') ? calculate_inclusive($item_sales_price,$item_tax) :calculate_exclusive($item_sales_price,$item_tax);

				
	        	if($w_stock <1 && !$service_bit){
	        		$str="addrow($res2->id)";
	        		$disabled='';
	        		$bg_color="background-color:#fff8e6; border:1px dashed #d97706;";
	        	}
	        	else{
	        		$str="addrow($res2->id)";
	        		$disabled="disabled=disabled";
	        		$bg_color="background-color:#dbf4cd";
	        	}

	        	$label_title = (!$service_bit) ? ($w_stock < 1 ? '0 in Stock (Sell as Outside / Outsourced)' : $w_stock.' Quantity in Stock') : 'Service Item';
	        	$label = (!$service_bit) ? ($w_stock < 1 ? 'Qty: 0 (Outside)' : "Qty: ".$w_stock) : 'Service';

	        	$item_image = $res2->item_image;
	        	if(!empty($res2->parent_id)){
	        		$item_image = get_item_details($res2->parent_id)->item_image;
	        	}

	        	$img_src = (!empty($item_image) && file_exists($item_image)) ? base_url(return_item_image_thumb($item_image)) : base_url('theme/images/no_image.png');

	        	$table .= '<div class="col-md-3 col-xs-6 " id="item_parent_'.$i.'" '.$disabled.' data-toggle="tooltip" style="padding-left:5px;padding-right:5px;" title="'.$res2->item_name.'">
	          <div class="box box-default item_box" id="div_'.$res2->id.'" onclick="'.$str.'"
	          				data-item-id="'.$res2->id.'"
	          				data-item-name="'.$res2->item_name.'"
	          				data-item-available-qty="'.$w_stock.'"
	          				data-item-sales-price="'.$item_sales_price.'"
	          				data-item-cost="'.$item_cost.'"
	          				data-item-tax-id="'.$item_tax_id.'"
	          				data-item-tax-type="'.$item_tax_type.'"
	          				data-item-tax-value="'.$item_tax.'"
	          				data-item-tax-name="'.$item_tax_name.'"
	          				data-item-tax-amt="'.$item_tax_amt.'"
	          				data-service_bit="'.$service_bit.'"
	          				data-discount_type="'.$discount_type.'"
	          				data-discount="'.$discount.'"
	           				style="max-height: 150px;min-height: 150px;cursor: pointer;'.$bg_color.'">
	           	<span class="label label-danger push-right" style="font-weight: bold;font-family: sans-serif;" data-toggle="tooltip" title="'.$label_title.'">'.$label.'</span>
	          

	            <div class="box-body box-profile">
	            	<center>
	            	<img class=" img-responsive item_image" style="border: 1px solid gray;"  src="'.$img_src.'" alt="Item picture">
	              </center>
	              <lable class="text-center search_item" style="font-weight: bold;font-family: sans-serif;" id="item_'.$i.'">'.substr($res2->item_name,0,25).'</label><br>
	              <span class="" style="font-family: sans-serif;font-size:150%; " >'.$CI->currency(store_number_format($item_sales_price)).'
	              </span>
	            </div>


	          </div>
	        </div>';
	          $i++;
	          }//for end
	          return $table;
	      }//if num_rows() end
	     
	}
	//CROSS SITE FILTER
	public function xss_html_filter($input){
		return $this->security->xss_clean(html_escape($input));
	}
	
	/**
	 * Determine invoice segment_id from cart items so parts-only sales always go to Spare Parts (3)
	 */
	private function _detect_sales_segment_id($rowcount, $fallback_segment_id){
		$item_ids = array();
		for($i = 0; $i < (int)$rowcount; $i++){
			if(isset($_REQUEST['tr_item_id_'.$i]) && !empty($_REQUEST['tr_item_id_'.$i])){
				$item_ids[] = (int)$_REQUEST['tr_item_id_'.$i];
			}
		}
		if(!empty($item_ids)){
			$segs = $this->db->select("DISTINCT COALESCE(segment_id, 3) AS segment_id", false)
				->where_in("id", $item_ids)
				->get("db_items")
				->result();
			$found = array();
			foreach($segs as $s){ $found[] = (int)$s->segment_id; }
			if(in_array(1, $found, true)){ return 1; }
			if(in_array(2, $found, true)){ return 2; }
			if(!empty($found)){ return $found[0]; }
		}
		return !empty($fallback_segment_id) ? (int)$fallback_segment_id : 3;
	}

	//Save Sales
	public function pos_save_update(){//Save or update sales
		$this->db->trans_begin();
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
		//print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();

		//varify max sales usage of the package subscription
		validate_package_offers('max_invoices','db_sales');
		//END

		//check payment method
		if(isset($by_cash) && $by_cash==true){ //by cash payment
			$by_cash=true;
			$payment_row_count=1;
		}else{ //by multiple payments
			$by_cash=false;
		}
		//end 

		$store_id=(store_module() && is_admin()) ? $store_id : get_current_store_id();
		$rowcount 			=$hidden_rowcount;
		$sales_date 		=(!empty($_REQUEST['sales_date'])) ? system_fromatted_date($_REQUEST['sales_date']) : date("Y-m-d",strtotime($CUR_DATE));
		$due_date 			=(!empty($_REQUEST['due_date'])) ? system_fromatted_date($_REQUEST['due_date']) : null;
		$other_charges_input=(!empty($_REQUEST['other_charges_input'])) ? (float)$_REQUEST['other_charges_input'] : 0;
		//$points 			= (empty($points_use)) ? 'NULL' : $points_use;
		$discount_input 	= (empty($discount_input)) ? 'NULL' : $discount_input;
		$tot_disc 		= (empty($tot_disc) || $tot_disc==0) ? 'NULL' : $tot_disc;
		$tot_grand 		= (empty($tot_grand)) ? 'NULL' : $tot_grand;
		//$tot_grand		=round($tot_amt);
		$round_off = number_format($tot_grand-$tot_amt,decimals(),'.','');
		

		//FIND CUSTOMER INFORMATION BY ITS ID
		$q1=$this->db->query("select customer_name,mobile,delete_bit from db_customers where id=$customer_id");
		$customer_name 	= $q1->row()->customer_name;
		$mobile 		= $q1->row()->mobile;
		$customer_delete_bit = (int)$q1->row()->delete_bit;

		$this->load->model('sales_model');
		$prev_due_paid_amt = isset($_REQUEST['prev_due_paid_amt']) ? round((float)$this->xss_html_filter(trim($_REQUEST['prev_due_paid_amt'])), 2) : 0;
		$prev_due_payment_type = isset($_REQUEST['prev_due_payment_type']) ? $this->xss_html_filter(trim($_REQUEST['prev_due_payment_type'])) : 'Cash';
		$prev_due_account_id = isset($_REQUEST['prev_due_account_id']) ? (int)$this->xss_html_filter(trim($_REQUEST['prev_due_account_id'])) : 0;

		if($command=='save'){
			$customer_prev_due_before = $this->sales_model->get_customer_live_due($customer_id);
			if($prev_due_paid_amt > 0){
				if(!permissions('sales_payment_add')){
					$this->db->trans_rollback();
					echo "You do not have permission to collect previous due!";exit;
				}
				if($customer_delete_bit === 1){
					$this->db->trans_rollback();
					echo "Walk-in Customer cannot have previous due collection!";exit;
				}
				if(empty($prev_due_payment_type)){
					$this->db->trans_rollback();
					echo "Please select Payment Type for Previous Due collection!";exit;
				}
				if($prev_due_paid_amt > ($customer_prev_due_before + 0.01)){
					$this->db->trans_rollback();
					echo "Previous due collection (".store_number_format($prev_due_paid_amt,false).") cannot exceed customer previous due (".store_number_format($customer_prev_due_before,false).")!";exit;
				}
			}
		} else {
			$customer_prev_due_before = 0;
			$prev_due_paid_amt = 0;
		}


		//Get coupon details
	    $customer_coupon_id = null;
	    if(!empty($coupon_code)){
	    	$coupon_details = get_customer_coupon_details_by_coupon_code($coupon_code);
	    	
		    if($coupon_details->num_rows()>0){
		    	if($coupon_details->row()->customer_id==$customer_id){
		    		$customer_coupon_id = $coupon_details->row()->id;		
		    	}
		    }
	    }





	    //Verify Sales Code
		$this->db->where("sales_code",$init_code.$count_id);
		if($command=='update'){
			$this->db->where("id<>",$sales_id);
		}
		$this->db->from('db_sales');
		//echo $this->db->get_compiled_select();exit;
		$count = $this->db->count_all_results();
		

		if($count>0){

			$autosynch_sales_code = true;

			if($autosynch_sales_code){
				$count_id = autosynch_sales_code();
			}
			else{
				echo "Sales Code already exist";
				exit;	
			}
		}




		$sales_entry_init = array(
	    							'init_code' 				=> $init_code,
				    				'count_id' 					=> $count_id,
				    				'sales_code' 				=> $init_code.$count_id,
				    				/*Coupon disocunt amt*/
				    				'coupon_id' 				=> $customer_coupon_id,
				    				'coupon_amt' 				=> $coupon_discount_amt,
				    				'invoice_terms' 			=> $invoice_terms,
				    				'commission_amt' 			=> (isset($commission_amt) && is_numeric($commission_amt)) ? (float)$commission_amt : 0,
				    				'commission_note' 			=> isset($commission_note) ? trim((string)$commission_note) : null,
	    						);
		//echo "<pre>";print_r($sales_entry_init);exit;

		$prev_item_ids = array();

		if($command=='update'){
				$sales_entry = array(
		    				'store_id' 				=> $store_id,
		    				//'sales_date' 				=> $sales_date,
		    				'sales_status' 				=> 'Final',
		    				'customer_id' 				=> $customer_id,
		    				/*'warehouse_id' 				=> $warehouse_id,*/
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_input,
		    				'discount_to_all_type' 		=> $discount_type,
		    				'tot_discount_to_all_amt' 	=> $tot_disc,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_amt,
		    				'round_off' 				=> $round_off,
		    				'grand_total' 				=> $tot_grand,
		    				'due_date' 					=> $due_date,
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_amt' 		=> $other_charges_input,
		    				'sales_note' 				=> $sales_note,
		    			);
				$orig_sale_row = $this->db->select('sales_date')->where('id', $sales_id)->get('db_sales')->row();
				$orig_sales_date_val = !empty($orig_sale_row->sales_date) ? $orig_sale_row->sales_date : $sales_date;
				$prev_item_dates = array();
				$prev_item_rows = $this->db->select('item_id, item_date')->where('sales_id', $sales_id)->get('db_salesitems')->result();
				foreach($prev_item_rows as $pr){
					if(!isset($prev_item_dates[(int)$pr->item_id])){
						$prev_item_dates[(int)$pr->item_id] = !empty($pr->item_date) ? $pr->item_date : $orig_sales_date_val;
					}
				}
				$sales_entry['updated_date'] = $CUR_DATE;
				$sales_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();
				$sales_entry['segment_id'] = $this->_detect_sales_segment_id($rowcount, !empty($segment_id) ? $segment_id : 0);
				$q3 = $this->db->where('id',$sales_id)->update('db_sales', array_merge($sales_entry,$sales_entry_init));

				##############################################START
				//FIND THE PREVIOUSE ITEM LIST ID'S
				$prev_item_ids = $this->db->select("item_id")->from("db_salesitems")->where("sales_id",$sales_id)->get()->result_array();
				##############################################END
				
				$q11=$this->db->query("delete from db_salesitems where sales_id='$sales_id'");
				$q12=$this->db->query("delete from db_salespayments where sales_id='$sales_id'");
				$this->db->delete('db_external_sales', array('sales_id' => (int)$sales_id));
				if(!$q11 || !$q12){
					return "failed";
				}
		}
		else{
			$this->db->query("ALTER TABLE db_sales AUTO_INCREMENT = 1");

			$sales_entry = array(
							//'count_id' 					=> get_count_id('db_sales'),  
		    				//'sales_code' 				=> get_init_code('sales'), 
		    				'store_id' 				=> $store_id,
		    				'sales_date' 				=> $sales_date,
		    				'sales_status' 				=> 'Final',
		    				'customer_id' 				=> $customer_id,
		    				/*'warehouse_id' 				=> $warehouse_id,*/
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_input,
		    				'discount_to_all_type' 		=> $discount_type,
		    				'tot_discount_to_all_amt' 	=> $tot_disc,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_amt,
		    				'round_off' 				=> $round_off,
		    				'grand_total' 				=> $tot_grand,
		    				'due_date' 					=> $due_date,
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_amt' 		=> $other_charges_input,
		    				/*System Info*/
		    				'created_date' 				=> $CUR_DATE,
		    				'created_time' 				=> $CUR_TIME,
		    				'created_by' 				=> $CUR_USERNAME,
		    				'system_ip' 				=> $SYSTEM_IP,
		    				'system_name' 				=> $SYSTEM_NAME,
		    				'pos' 						=> 1,
		    				'status' 					=> 1,
		    				'sales_note' 				=> $sales_note,
		    			);
			$sales_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();
			$sales_entry['segment_id'] = $this->_detect_sales_segment_id($rowcount, !empty($segment_id) ? $segment_id : 0);

			
			$q3 = $this->db->insert('db_sales', array_merge($sales_entry,$sales_entry_init));
			$sales_id = $this->db->insert_id();
		}

	

		//Import post data from form
		for($i=0;$i<$rowcount;$i++){
		
			if(isset($_REQUEST['tr_item_id_'.$i]) && trim($_REQUEST['tr_item_id_'.$i])!=''){
			
				//RECEIVE VALUES FROM FORM
				$item_id 	=$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
				$sales_qty 	=$this->xss_html_filter(trim($_REQUEST['item_qty_'.$item_id]));
				$price_per_unit =$this->xss_html_filter(trim($_REQUEST['sales_price_'.$i]));
				$tax_amt =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_11']));
				$tax_type =$this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));
				$tax_id =$this->xss_html_filter(trim($_REQUEST['tr_tax_id_'.$i]));
				$tax_value =$this->xss_html_filter(trim($_REQUEST['tr_tax_value_'.$i]));//%
				$total_cost =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_4']));
				$description =$this->xss_html_filter(trim($_REQUEST['description_'.$i]));
				
				$discount_type =$this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
				$discount_input =$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
				$discount_amt =$this->xss_html_filter(trim($_REQUEST['item_discount_'.$i]));

				if($tax_type=='Exclusive'){
					$single_unit_total_cost = $price_per_unit + ($tax_value * $price_per_unit / 100);
				}
				else{//Inclusive
					$single_unit_total_cost =$price_per_unit;
				}

				
				if($tax_id=='' || $tax_id==0){$tax_id=null;}
				if($tax_amt=='' || $tax_amt==0){$tax_amt=null;}
				if($total_cost=='' || $total_cost==0){$total_cost=null;}
				
				
				/* ******************************** */
				//Find the qty available or not
				$item_details = get_item_details($item_id);
				$item_name = $item_details->item_name;
				$service_bit = $item_details->service_bit;
				$purchase_price = $item_details->price;

				
				/*$current_stock_of_item = total_available_qty_items_of_warehouse($warehouse_id,null,$item_id);
				if($current_stock_of_item<$sales_qty && $service_bit==0){
					return $item_name." has only ".$current_stock_of_item." in Stock!!";exit;
				}*/
				
				$can_sell_outside = permissions('external_sales_sell');
				$is_external = ($can_sell_outside && isset($_REQUEST['is_external_'.$i]) && $_REQUEST['is_external_'.$i] == '1') ? 1 : 0;
				$ext_cost_raw = isset($_REQUEST['external_cost_'.$i]) ? trim((string)$_REQUEST['external_cost_'.$i]) : '';
				$external_cost = ($is_external === 1 && $ext_cost_raw !== '' && is_numeric($ext_cost_raw)) ? round((float)$ext_cost_raw, 4) : null;
				$external_source = ($is_external === 1 && isset($_REQUEST['external_source_'.$i])) ? $this->xss_html_filter(trim((string)$_REQUEST['external_source_'.$i])) : '';
				if($external_source === ''){ $external_source = null; }
				if($is_external === 1 && $external_cost !== null){ $purchase_price = $external_cost; }

				$row_item_date = ($command=='update') ? (isset($prev_item_dates[(int)$item_id]) ? $prev_item_dates[(int)$item_id] : $CUR_DATE) : $sales_date;
				$salesitems_entry = array(
		    				'store_id' 			=> $store_id, 
		    				'sales_id' 			=> $sales_id, 
		    				'sales_status'		=> 'Final', 
		    				'item_date' 		=> $row_item_date,
		    				'item_id' 			=> $item_id, 
		    				'description' 		=> $description, 
		    				'sales_qty' 		=> $sales_qty,
		    				'price_per_unit' 	=> $price_per_unit,
		    				'tax_id' 			=> $tax_id,
		    				'tax_amt' 			=> $tax_amt,
		    				'tax_type' 			=> $tax_type,
		    				'discount_type' 	=> $discount_type,
		    				'discount_input' 	=> $discount_input,
		    				'discount_amt' 		=> $discount_amt,
		    				'unit_total_cost' 	=> $single_unit_total_cost,
		    				'total_cost' 		=> $total_cost,
		    				'purchase_price' 	=> $purchase_price,
		    				'status'	 		=> 1,
		    				'is_external'		=> $is_external,
		    				'external_cost'		=> $external_cost,
		    				'external_source'	=> $external_source,
		    				'seller_points'		=> get_seller_points($item_id) * $sales_qty,
		    			);
				$q4 = $this->db->insert('db_salesitems', $salesitems_entry);

				if($is_external === 1){
					$this->_record_external_sale_row(array(
						'store_id'            => $store_id,
						'warehouse_id'        => (warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id(),
						'segment_id'          => isset($item_details->segment_id) ? (int)$item_details->segment_id : 3,
						'sales_id'            => $sales_id,
						'sales_code'          => $init_code.$count_id,
						'sales_date'          => $row_item_date,
						'customer_id'         => $customer_id,
						'item_id'             => $item_id,
						'item_name'           => $item_name,
						'item_code'           => isset($item_details->item_code) ? $item_details->item_code : '',
						'qty'                 => (float)$sales_qty,
						'unit_sale_price'     => (float)$single_unit_total_cost,
						'total_sale_amount'   => ($total_cost !== null) ? (float)$total_cost : round((float)$single_unit_total_cost * (float)$sales_qty, 4),
						'unit_external_cost'  => $external_cost,
						'total_external_cost' => ($external_cost !== null) ? round($external_cost * (float)$sales_qty, 4) : null,
						'external_source'     => $external_source,
						'created_by'          => $CUR_USERNAME,
						'created_date'        => $CUR_DATE,
						'created_time'        => $CUR_TIME,
					));
				}

				// Broken Set Tracking Entry (Only if 'is_broken_set' checkbox was ticked for this row)
				if(isset($_REQUEST['is_broken_set_'.$i]) && $_REQUEST['is_broken_set_'.$i] == '1'){
					$carton_no = isset($_REQUEST['carton_no_'.$i]) ? trim($this->xss_html_filter($_REQUEST['carton_no_'.$i])) : '';
					$is_auto = 0;
					if(empty($carton_no)){
						$carton_no = 'AUTO-' . date('ymd') . '-' . $sales_id . '-' . $item_id;
						$is_auto = 1;
					} elseif(strpos($carton_no, 'AUTO-') === 0) {
						$is_auto = 1;
					}

					$set_total_qty = isset($_REQUEST['set_total_qty_'.$i]) ? (float)$_REQUEST['set_total_qty_'.$i] : 6.0;
					if($set_total_qty <= 0) $set_total_qty = 6.0;

					$broken_qty = (float)$sales_qty;
					$remaining_loose_qty = max(0, $set_total_qty - $broken_qty);

					$cust_row = $this->db->select("customer_name")->from("db_customers")->where("id", $customer_id)->get()->row();
					$customer_name = $cust_row ? $cust_row->customer_name : 'Walk-in customer';

					$broken_entry = array(
						'store_id'             => $store_id,
						'warehouse_id'         => $warehouse_id,
						'item_id'              => $item_id,
						'sales_id'             => $sales_id,
						'sales_code'           => (isset($init_code) && isset($count_id)) ? ($init_code . $count_id) : 'SALES-'.$sales_id,
						'customer_id'          => $customer_id,
						'customer_name'        => $customer_name,
						'carton_no'            => $carton_no,
						'is_auto_carton'       => $is_auto,
						'full_set_qty'         => $set_total_qty,
						'broken_qty'           => $broken_qty,
						'remaining_loose_qty'  => $remaining_loose_qty,
						'unit_price'           => $price_per_unit,
						'unit_cost'            => $purchase_price,
						'break_date'           => date('Y-m-d H:i:s'),
						'break_by'             => $this->session->userdata('inv_username') ? $this->session->userdata('inv_username') : 'admin',
						'status'               => 'Incomplete',
						'created_date'         => date('Y-m-d'),
						'created_time'         => date('H:i:s'),
						'note'                 => "Sold loose {$broken_qty} pc(s) from set"
					);
					$this->db->insert('db_broken_sets', $broken_entry);
				}

				$q11=$this->update_items_quantity($item_id);
				if(!$q11){
					return "failed";
				}

			}
		
		}//for end
		
		if($pay_all=='true'){
			$by_cash=true;
			$payment_row_count=1;
		}
		else{
			$by_cash=false;
		}

		$tot_received_amt = 0;
		//UPDATE CUSTMER MULTPLE PAYMENTS
		for($i=1;$i<=$payment_row_count;$i++){
		
			if((isset($_REQUEST['amount_'.$i]) && trim($_REQUEST['amount_'.$i])!='' && (float)trim($_REQUEST['amount_'.$i]) > 0) || ($by_cash==true)){

				if($by_cash==true){
					//RECEIVE VALUES FROM FORM
					$amount 		=$tot_grand;
					$payment_type 	='Cash';
					$payment_note 	='Paid By Cash';
				}
				else{
					//RECEIVE VALUES FROM FORM
					$amount 		=$this->xss_html_filter(trim($_REQUEST['amount_'.$i]));
					$payment_type 	=$this->xss_html_filter(trim($_REQUEST['payment_type_'.$i]));
					$payment_note 	=$this->xss_html_filter(trim($_REQUEST['payment_note_'.$i]));
				}

				if($command=='save' && $pay_all=='true'){
					$account_id = $this->session->userdata('default_account_id');
				}
				else{
					$account_id 	=$this->xss_html_filter(trim($_REQUEST['account_id_'.$i]));
				}
				

				//If amount is greater than paid amount
				$change_return=0;
				if($amount>$tot_grand){
					$change_return =$amount-$tot_grand;
					$amount =$tot_grand;
				}
				//end
				$payment_code=get_init_code('sales_payment');
				$salespayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_salespayments'),
					'store_id' 		=> $store_id, 
					'sales_id' 		=> $sales_id, 
					'payment_date'		=> $sales_date,//Current Payment with sales entry
					'payment_type' 		=> $payment_type,
					'payment' 			=> $amount,
					'payment_note' 		=> $payment_note,
					'created_date' 		=> $CUR_DATE,
    				'created_time' 		=> $CUR_TIME,
    				'created_by' 		=> $CUR_USERNAME,
    				'system_ip' 		=> $SYSTEM_IP,
    				'system_name' 		=> $SYSTEM_NAME,
    				'change_return' 	=> $change_return,
    				'status' 			=> 1,
    				'customer_id' 		=> $customer_id,
    				'account_id' 		=> (empty($account_id)) ? null : $account_id,
				);


				//is total advance payment enabled ?
				$advance_adjusted=0;
				if(isset($allow_tot_advance)){
					$tot_advance = get_customer_details($customer_id)->tot_advance;
					if($tot_advance>0){
						if($amount==$tot_advance){
							$advance_adjusted = $amount;
						}
						else if($amount>$tot_advance){
							$advance_adjusted = $tot_advance;	
						}
						else{
							$advance_adjusted =  $amount;
						}
					}
				}
				//end 
				$salespayments_entry['advance_adjusted'] = $advance_adjusted;


			  
			  $q7 = $this->db->insert('db_salespayments', $salespayments_entry);
			  $last_insert_id = $this->db->insert_id();

			    if(!$q7)
				{
					return "failed";
				}

				if(!set_customer_tot_advance($customer_id)){
		        	return 'failed';
		        }
				//Set the payment to specified account
				if(!empty($account_id)){
					//ACCOUNT INSERT
					$insert_bit = insert_account_transaction(array(
																'transaction_type'  	=> 'SALES PAYMENT',
																'reference_table_id'  	=> $last_insert_id,
																'debit_account_id'  	=> null,
																'credit_account_id'  	=> $account_id,
																'debit_amt'  			=> 0,
																'credit_amt'  			=> $amount,
																'process'  				=> 'SAVE',
																'note'  				=> $payment_note,
																'transaction_date'  	=> $CUR_DATE,
																'payment_code'  		=> $payment_code,
																'customer_id'  			=> $customer_id,
																'supplier_id'  			=> null,
														));
					if(!$insert_bit){
						return "failed";
					}
				}
				//end


				$tot_received_amt += $amount;
				
			}//if()
		
		}//for end


		if($tot_received_amt>$tot_grand){
			echo "Payble amount should not be exceeds Invoice Amount!!";exit;
		}

		/**
		 * Verifieng previous and current payment total with invoice amount
		*/
		
		$tot_payment = $this->db->select('coalesce(sum(payment),0) as payment')->where('sales_id',$sales_id)->get('db_salespayments')->row()->payment;

		if($tot_payment>$tot_grand){
			echo "Payble amount should not be exceeds Invoice Amount!!\nPlease check previous payments as well.";exit;
		}
		

	
		//UPDATE itemS QUANTITY IN itemS TABLE
		$this->load->model('sales_model');				
		$q6=$this->sales_model->update_sales_payment_status($sales_id,$customer_id);
		if(!$q6){
			return "failed";
		}
		$this->_sync_external_sales_payment_info($sales_id);

		// Collect Previous Due (FIFO toward Opening Balance + Oldest Invoices) & store snapshot
		if($command=='save'){
			$prev_allocated = 0;
			$prev_summary = null;
			if($prev_due_paid_amt > 0){
				$alloc = $this->sales_model->allocate_customer_due_payment(array(
					'customer_id'             => $customer_id,
					'amount'                  => $prev_due_paid_amt,
					'payment_date'            => $sales_date,
					'payment_type'            => $prev_due_payment_type,
					'account_id'              => ($prev_due_account_id > 0) ? $prev_due_account_id : null,
					'payment_note'            => 'Prev. due collected with ' . $init_code . $count_id,
					'exclude_sales_id'        => $sales_id,
					'collected_with_sales_id' => $sales_id,
					'created_date'            => $CUR_DATE,
					'created_time'            => $CUR_TIME,
					'created_by'              => $CUR_USERNAME,
					'system_ip'               => $SYSTEM_IP,
					'system_name'             => $SYSTEM_NAME,
				));
				if(empty($alloc['ok'])){
					$this->db->trans_rollback();
					echo !empty($alloc['error']) ? $alloc['error'] : "failed";exit;
				}
				$prev_allocated = (float)$alloc['allocated'];
				$prev_summary   = !empty($alloc['summary']) ? ($alloc['summary'] . ' (' . $prev_due_payment_type . ')') : null;
			}
			$net_cust_due_after = $this->sales_model->get_customer_live_due($customer_id);
			$this->db->where('id', $sales_id)->update('db_sales', array(
				'customer_previous_due' => $customer_prev_due_before,
				'prev_due_collected'    => $prev_allocated,
				'prev_due_note'         => $prev_summary,
				'customer_total_due'    => $net_cust_due_after,
			));
		}

		if(isset($hidden_invoice_id) && !empty($hidden_invoice_id)){
			$q13=$this->hold_invoice_delete($hidden_invoice_id);
			if(!$q13){
				return "failed";
			}
		}
		
		
		$sms_info='';
		if(isset($send_sms) && $customer_id!=1){
			if(send_sms_using_template($sales_id,1)==true){
				$sms_info = 'SMS Has been Sent!';
			}else{
				$sms_info = 'Failed to Send SMS';
			}
		}

		##############################################START
		//FIND THE PREVIOUSE ITEM LIST ID'S
		$curr_item_ids = $this->db->select("item_id")->from("db_salesitems")->where("sales_id",$sales_id)->get()->result_array();
		$two_array = array_merge($prev_item_ids,$curr_item_ids);

		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($two_array);
		if(!$q7){
			return "failed";
		}
		##############################################END

		

		//Dont save if invoice credit limit exceeds
		if(!check_credit_limit_with_invoice($customer_id,$sales_id)){
			return 'failed';
		}

		
		//COMMIT RECORD
		$this->db->trans_commit();

		$cust_notif = ($customer_id > 0) ? $this->db->select('customer_name')->where('id', (int)$customer_id)->get('db_customers')->row() : null;
		$cname_notif = $cust_notif ? $cust_notif->customer_name : 'Walk-in customer';
		$is_upd_sale = (isset($command) && $command === 'update');
		log_pos_notification(array(
			'store_id' => $store_id,
			'category' => 'sale',
			'title'    => ($is_upd_sale ? 'Updated Sale Invoice #' : 'New Sale Invoice #') . $init_code . $count_id,
			'message'  => $cname_notif . ' — Grand Total: ' . store_number_format($tot_grand),
			'link_url' => 'sales/invoice/' . (int)$sales_id,
			'icon'     => 'fa-shopping-cart',
			'color'    => $is_upd_sale ? 'aqua' : 'green',
			'ref_type' => $is_upd_sale ? 'db_sales_update' : 'db_sales',
			'ref_id'   => (int)$sales_id,
			'dedupe'   => !$is_upd_sale,
		));
		
		$this->session->set_flashdata('success', 'Success!! Sales Created Successfully!'.$sms_info);
        return "success<<<###>>>$sales_id";


	}

	public function update_items_quantity($item_id){
		//FIND IS IS SERVICE OR NOT
		$service_bit=$this->db->query("select service_bit from db_items where id='$item_id'")->row()->service_bit;
		if($service_bit==1){
			return true;
		}
		
		//UPDATE itemS QUANTITY IN itemS TABLE
		$q7=$this->db->query("select COALESCE(SUM(adjustment_qty),0) as stock_qty from db_stockadjustmentitems where item_id='$item_id'");
		$stock_qty=$q7->row()->stock_qty;

		$q8=$this->db->query("select COALESCE(SUM(purchase_qty),0) as pu_tot_qty from db_purchaseitems where item_id='$item_id' and purchase_status='Received'");
		$pu_tot_qty=$q8->row()->pu_tot_qty;
		
		$q9=$this->db->query("select coalesce(SUM(sales_qty),0) as sl_tot_qty from db_salesitems where item_id='$item_id' and sales_status='Final' and COALESCE(is_external,0)=0");
		$sl_tot_qty=$q9->row()->sl_tot_qty;

		/*Fid Return Items Count*/
		$q6=$this->db->query("select COALESCE(SUM(return_qty),0) as pu_return_tot_qty from db_purchaseitemsreturn where item_id='$item_id' ");/*and purchase_id is null */
		$pu_return_tot_qty=$q6->row()->pu_return_tot_qty;

		/*Fid Return Items Count*/
		$q6=$this->db->query("select COALESCE(SUM(return_qty),0) as sl_return_tot_qty from db_salesitemsreturn where item_id='$item_id' ");/*and sales_id is null */
		$sl_return_tot_qty=$q6->row()->sl_return_tot_qty;

		$stock=((($stock_qty+$pu_tot_qty)-$sl_tot_qty)+$sl_return_tot_qty)-$pu_return_tot_qty;
		$q7=$this->db->query("update db_items set stock=$stock where id='$item_id'");
		if($q7){
			return true;
		}
		else{
			return false;
		}
	}	
	

	public function edit_pos($sales_id){
		$data=$this->data;
		extract($data);
	     $q2=$this->db->query("select * from db_sales where id='$sales_id'");
	    if($q2->num_rows()>0){
	      $res2=$q2->row();
	      $sales_date=show_date($res2->sales_date);
	      $customer_id=$res2->customer_id;
	      $discount_input=$res2->discount_to_all_input;
	      $discount_type=$res2->discount_to_all_type;
	      $grand_total=$res2->grand_total;
	      $store_id=$res2->store_id;
	      $warehouse_id=$res2->warehouse_id;
	      $sales_note=$res2->sales_note;
	      $invoice_terms=trim($res2->invoice_terms);

	      $q3=$this->db->query("SELECT * FROM db_salesitems WHERE sales_id='$sales_id'");
		  $rows=$q3->num_rows();
		  if($rows>0){
		  	$i=0;
		  	
		  	foreach ($q3->result() as $res3) { 
		  		$q5=$this->db->query("select * from db_items where id=".$res3->item_id);
		  		$price_per_unit = $res3->price_per_unit;
		  		$description = $res3->description;
		  		$service_bit = $q5->row()->service_bit;

		  		$stock = total_available_qty_items_of_warehouse($warehouse_id,$store_id,$q5->row()->id);
		  		$stock+=$res3->sales_qty;

		  		$item_discount = $res3->discount_amt;
		  		$item_discount_type = $res3->discount_type;
		  		$item_discount_input = $res3->discount_input;


		  		$q6=$this->db->query("select * from db_tax where id=".$res3->tax_id)->row();

		  		//$item_tax_type = $q5->row()->tax_type;
	        	/*if($item_tax_type=='Exclusive'){
	        		$per_item_price_inc_tax=$price_per_unit+(($price_per_unit*$q5->row()->tax)/100);
				}
				else{//Inclusive	
					$per_item_price_inc_tax=$price_per_unit;
				}*/
				$per_item_price_inc_tax=$price_per_unit;
				$per_item_price_inc_tax=number_format($per_item_price_inc_tax,decimals(),'.','');	

				$tax_amt = $res3->tax_amt;
				$tax_type = $res3->tax_type;
				$tax_id = $res3->tax_id;
				$tax_value = $q6->tax;

		  		$quantity        ='<div class="input-group input-group-sm" style="width:100%;"><span class="input-group-btn"><button onclick="decrement_qty('.$res3->item_id.','.$i.')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-minus text-danger"></i></button></span>';
			    $quantity       .='<input type="text" value="'.format_qty($res3->sales_qty).'" class="form-control text-center" onkeyup="item_qty_input('.$res3->item_id.','.$i.')" id="item_qty_'.$res3->item_id.'" name="item_qty_'.$res3->item_id.'" style="height:26px; padding:2px 0; font-size:13px; font-weight:bold;">';
			    $quantity       .='<span class="input-group-btn"><button onclick="increment_qty('.$res3->item_id.','.$i.')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-plus text-success"></i></button></span></div>';
			    $sub_total       =$res3->total_cost;
			    $remove_btn      ='<a class="fa fa-fw fa-trash-o text-red" style="cursor: pointer;font-size: 18px;" onclick="removerow('.$i.')" title="Delete Item?"></a>';
			    
		  		echo '<tr id="row_'.$i.'" data-row="0" data-item-id="'.$res3->item_id.'" style="vertical-align:middle;">'; /*item id */
		  		echo '<td id="td_'.$i.'_0" style="vertical-align:middle; padding:4px;">
		  		<a data-toggle="tooltip" title="Click to Change Tax" class="pointer text-primary text-bold" style="font-size:13px; line-height:1.25; display:inline-block;" id="td_data_'.$i.'_0" onclick="show_sales_item_modal('.$i.')">'.$q5->row()->item_name.'</a>
		  		</td>';  /*td_0_0 item name*/
		  		echo '<td id="td_'.$i.'_1" class="text-center" style="vertical-align:middle; font-size:13px; font-weight:bold; padding:4px;">'.$stock.'</td>';  /*td_0_1 item available qty*/
		  		echo '<td id="td_'.$i.'_2" style="vertical-align:middle; padding:4px;">'.$quantity.'</td>';    /*td_0_2 item available qty */

		  		$info = '<input id="sales_price_'.$i.'" onblur="set_to_original('.$i.','.$q5->row()->purchase_price.')" onkeyup="update_price('.$i.','.$q5->row()->purchase_price.')" name="sales_price_'.$i.'" type="text" class="form-control text-right" style="height:26px; padding:2px 4px; font-size:13px;" value="'.$per_item_price_inc_tax.'">';

		  		echo '<td id="td_'.$i.'_3" class="text-right" style="vertical-align:middle; padding:4px;">'.$info.'</td>';    /*td_0_3 item sales price */

		  		$info = '<input data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal('.$i.')" id="item_discount_'.$i.'" readonly name="item_discount_'.$i.'" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" value="'.$item_discount.'">';

		  		echo '<td id="td_'.$i.'_6" class="text-right" style="vertical-align:middle; padding:4px;">'.$info.'</td>';

		  		echo '<td id="td_'.$i.'_11" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Click to Change" id="td_data_'.$i.'_11" onclick="show_sales_item_modal('.$i.')" name="td_data_'.$i.'_11" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" readonly value="'.$tax_amt.'"></td>';
		  		echo '<td id="td_'.$i.'_4" class="text-right" style="vertical-align:middle; padding:4px;">
		  		<input data-toggle="tooltip" title="Total" id="td_data_'.$i.'_4" name="td_data_'.$i.'_4" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-weight:bold; font-size:13px; color:#023763; background:#fff;" readonly value="'.store_number_format($sub_total,false).'"></td>';    /*td_0_4 item sub_total */
		  		echo '<td id="td_'.$i.'_5" class="text-center" style="vertical-align:middle; padding:4px;">'.$remove_btn.'</td>';    /* td_0_5 item gst_amt  */

		  		echo '<input type="hidden" name="tr_item_id_'.$i.'" id="tr_item_id_'.$i.'" value="'.$res3->item_id.'">'; 
		  		echo '<input type="hidden" id="tr_item_per_'.$i.'" name="tr_item_per_'.$i.'" value="'.$q6->tax.'">';
		  		echo '<input type="hidden" id="tr_sales_price_temp_'.$i.'" name="tr_sales_price_temp_'.$i.'" value="'.$per_item_price_inc_tax.'">';
		  		echo '</tr>';
		  		echo '<input type="hidden" id="tr_tax_type_'.$i.'" name="tr_tax_type_'.$i.'" value="'.$tax_type.'">';
        		echo '<input type="hidden" id="tr_tax_id_'.$i.'" name="tr_tax_id_'.$i.'" value="'.$tax_id.'">';
        		echo '<input type="hidden" id="tr_tax_value_'.$i.'" name="tr_tax_value_'.$i.'" value="'.$tax_value.'">';
        		echo '<input type="hidden" id="description_'.$i.'" name="description_'.$i.'" value="'.$description.'">';
        		echo '<input type="hidden" id="service_bit_'.$i.'" name="service_bit_'.$i.'" value="'.$service_bit.'">';
		  		echo '<input type="hidden" id="item_discount_type_'.$i.'" name="item_discount_type_'.$i.'" value="'.$item_discount_type.'">';
        		echo '<input type="hidden" id="item_discount_input_'.$i.'" name="item_discount_input_'.$i.'" value="'.$item_discount_input.'">';
		  		$i++;
		  	}//foreach() end

		  	echo "<<<###>>>".$discount_input."<<<###>>>".$discount_type."<<<###>>>".$customer_id."<<<###>>>".$store_id."<<<###>>>".$warehouse_id."<<<###>>>".$sales_note."<<<###>>>".$invoice_terms;

		  }//if ()
		 
	    }
	    else{
	      print "Record Not Available";
	    }
	     
	}//edit_pos()

	
	/* ######################################## HOLD INVOICE ############################# */
	
	public function hold_invoice_list(){
		$data=$this->data;
		extract($data);
		extract($_POST);
		  $i=0;
		  $str ='';
	      $q2=$this->db->query("select * from db_hold where store_id=".get_current_store_id()." order by id desc");
	      if($q2->num_rows()>0){
	        foreach($q2->result() as $res2){
	     
                  $str =$str."<tr>";
                  $str =$str."<td>".$res2->id."</td>";
                  $str =$str."<td>".show_date($res2->sales_date)."</td>";
                  $str =$str."<td>".$res2->reference_id."</td>";
                  $str =$str."<td>";
                  	$str =$str.'<a class="fa fa-fw fa-trash-o text-red" style="cursor: pointer;font-size: 20px;" onclick="hold_invoice_delete('.$res2->id.')" title="Delete Invoive?"></a>';
                  	$str =$str.'<a class="fa fa-fw fa-edit text-success" style="cursor: pointer;font-size: 20px;" onclick="hold_invoice_edit('.$res2->id.')" title="Edit Invoive?"></a>';
                  $str =$str."</td>";
                $str =$str."</tr>";
	     
	          $i++;
	          }//for end
	      }//if num_rows() end
	      else{
	      	
	      	$str =$str."<tr>";
	      		$str =$str.'<td colspan="4" class="text-danger text-center">No Records Found</td>';
	      	$str =$str.'</tr>';
	      	
	      }
		return $str;
	}
	public function hold_invoice_delete($id){
		$this->db->trans_begin();
		$q1=$this->db->query("DELETE from db_hold where id='$id' and store_id=".get_current_store_id());
		if(!$q1){
			return "failed";
		}
		//COMMIT RECORD
		$this->db->trans_commit();
        return "success";

	}


	public function hold_invoice_edit(){
		$data=$this->data;
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
	     $q2=$this->db->query("select * from db_hold where id='$hold_id'");
	    if($q2->num_rows()>0){
	      $res2=$q2->row();
	      $sales_date=show_date($res2->sales_date);
	      $customer_id=$res2->customer_id;
	      $discount_input=$res2->discount_to_all_input;
	      $discount_type=$res2->discount_to_all_type;
	      $grand_total=$res2->grand_total;
	      $store_id=$res2->store_id;
	      $warehouse_id=$res2->warehouse_id;
	      $sales_note=$res2->sales_note;

	      $q3=$this->db->query("SELECT * FROM db_holditems WHERE hold_id='$hold_id'");
		  $rows=$q3->num_rows();
		  if($rows>0){
		  	$i=0;
		  	
		  	foreach ($q3->result() as $res3) { 
		  		$q5=$this->db->query("select * from db_items where id=".$res3->item_id);
		  		$price_per_unit = $res3->price_per_unit;
		  		$description = $res3->description;
		  		$service_bit = $q5->row()->service_bit;

		  		$warehouse_stock = total_available_qty_items_of_warehouse($warehouse_id,null,$res3->item_id);
		  		$stock=$warehouse_stock;//$q5->row()->stock + $res3->sales_qty;

		  		$item_discount = $res3->discount_amt;
		  		$item_discount_type = $res3->discount_type;
		  		$item_discount_input = $res3->discount_input;


		  		$q6=$this->db->query("select * from db_tax where id=".$res3->tax_id)->row();

		  		
				$per_item_price_inc_tax=$price_per_unit;
				$per_item_price_inc_tax=number_format($per_item_price_inc_tax,decimals(),'.','');	

				$tax_amt = $res3->tax_amt;
				$tax_type = $res3->tax_type;
				$tax_id = $res3->tax_id;
				$tax_value = $q6->tax;

		  		$quantity        ='<div class="input-group input-group-sm" style="width:100%;"><span class="input-group-btn"><button onclick="decrement_qty('.$res3->item_id.','.$i.')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-minus text-danger"></i></button></span>';
			    $quantity       .='<input type="text" value="'.$res3->sales_qty.'" class="form-control text-center" onkeyup="item_qty_input('.$res3->item_id.','.$i.')" id="item_qty_'.$res3->item_id.'" name="item_qty_'.$res3->item_id.'" style="height:26px; padding:2px 0; font-size:13px; font-weight:bold;">';
			    $quantity       .='<span class="input-group-btn"><button onclick="increment_qty('.$res3->item_id.','.$i.')" type="button" class="btn btn-default btn-flat" style="padding:2px 5px; height:26px;"><i class="fa fa-plus text-success"></i></button></span></div>';
			    $sub_total       =$res3->total_cost;
			    $remove_btn      ='<a class="fa fa-fw fa-trash-o text-red" style="cursor: pointer;font-size: 18px;" onclick="removerow('.$i.')" title="Delete Item?"></a>';
			    
		  		echo '<tr id="row_'.$i.'" data-row="0" data-item-id="'.$res3->item_id.'" style="vertical-align:middle;">'; /*item id */
		  		echo '<td id="td_'.$i.'_0" style="vertical-align:middle; padding:4px;">
		  		<a data-toggle="tooltip" title="Click to Change Tax" class="pointer text-primary text-bold" style="font-size:13px; line-height:1.25; display:inline-block;" id="td_data_'.$i.'_0" onclick="show_sales_item_modal('.$i.')">'.$q5->row()->item_name.'</a>
		  		</td>';  /*td_0_0 item name*/
		  		echo '<td id="td_'.$i.'_1" class="text-center" style="vertical-align:middle; font-size:13px; font-weight:bold; padding:4px;">'.$stock.'</td>';  /*td_0_1 item available qty*/
		  		echo '<td id="td_'.$i.'_2" style="vertical-align:middle; padding:4px;">'.$quantity.'</td>';    /*td_0_2 item available qty */

		  		$info = '<input id="sales_price_'.$i.'" onblur="set_to_original('.$i.','.$q5->row()->purchase_price.')" onkeyup="update_price('.$i.','.$q5->row()->purchase_price.')" name="sales_price_'.$i.'" type="text" class="form-control text-right" style="height:26px; padding:2px 4px; font-size:13px;" value="'.$per_item_price_inc_tax.'">';

		  		echo '<td id="td_'.$i.'_3" class="text-right" style="vertical-align:middle; padding:4px;">'.$info.'</td>';    /*td_0_3 item sales price */

		  		$info = '<input data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal('.$i.')" id="item_discount_'.$i.'" readonly name="item_discount_'.$i.'" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" value="'.$item_discount.'">';

		  		echo '<td id="td_'.$i.'_6" class="text-right" style="vertical-align:middle; padding:4px;">'.$info.'</td>';

		  		echo '<td id="td_'.$i.'_11" style="vertical-align:middle; padding:4px;"><input data-toggle="tooltip" title="Click to Change" id="td_data_'.$i.'_11" onclick="show_sales_item_modal('.$i.')" name="td_data_'.$i.'_11" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-size:13px;" readonly value="'.$tax_amt.'"></td>';
		  		echo '<td id="td_'.$i.'_4" class="text-right" style="vertical-align:middle; padding:4px;">
		  		<input data-toggle="tooltip" title="Total" id="td_data_'.$i.'_4" name="td_data_'.$i.'_4" type="text" class="form-control text-right pointer" style="height:26px; padding:2px 4px; font-weight:bold; font-size:13px; color:#023763; background:#fff;" readonly value="'.store_number_format($sub_total,false).'"></td>';    /*td_0_4 item sub_total */
		  		echo '<td id="td_'.$i.'_5" class="text-center" style="vertical-align:middle; padding:4px;">'.$remove_btn.'</td>';    /* td_0_5 item gst_amt  */

		  		echo '<input type="hidden" name="tr_item_id_'.$i.'" id="tr_item_id_'.$i.'" value="'.$res3->item_id.'">'; 
		  		echo '<input type="hidden" id="tr_item_per_'.$i.'" name="tr_item_per_'.$i.'" value="'.$q6->tax.'">';
		  		echo '<input type="hidden" id="tr_sales_price_temp_'.$i.'" name="tr_sales_price_temp_'.$i.'" value="'.$per_item_price_inc_tax.'">';
		  		echo '</tr>';
		  		echo '<input type="hidden" id="tr_tax_type_'.$i.'" name="tr_tax_type_'.$i.'" value="'.$tax_type.'">';
        		echo '<input type="hidden" id="tr_tax_id_'.$i.'" name="tr_tax_id_'.$i.'" value="'.$tax_id.'">';
        		echo '<input type="hidden" id="tr_tax_value_'.$i.'" name="tr_tax_value_'.$i.'" value="'.$tax_value.'">';
        		echo '<input type="hidden" id="description_'.$i.'" name="description_'.$i.'" value="'.$description.'">';
        		echo '<input type="hidden" id="service_bit_'.$i.'" name="service_bit_'.$i.'" value="'.$service_bit.'">';
		  		echo '<input type="hidden" id="item_discount_type_'.$i.'" name="item_discount_type_'.$i.'" value="'.$item_discount_type.'">';
        		echo '<input type="hidden" id="item_discount_input_'.$i.'" name="item_discount_input_'.$i.'" value="'.$item_discount_input.'">';
		  		$i++;
		  	}//foreach() end

		  	echo "<<<###>>>".$discount_input."<<<###>>>".$discount_type."<<<###>>>".$customer_id."<<<###>>>".$store_id."<<<###>>>".$warehouse_id."<<<###>>>".$sales_note."<<<###>>>".$hold_id;

		  }//if ()
		 
	    }
	    else{
	      print "Record Not Available";
	    }
	     
	}//edit_pos()


	public function hold_list_save_update(){//Save or update sales
		$this->db->trans_begin();
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
		//print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();

		$store_id= get_current_store_id();
		$rowcount 			=$hidden_rowcount;
		$sales_date 		=date("Y-m-d",strtotime($CUR_DATE));
		//$points 			= (empty($points_use)) ? 'NULL' : $points_use;
		$discount_input 	= (empty($discount_input)) ? 'NULL' : $discount_input;
		$tot_disc 		= (empty($tot_disc) || $tot_disc==0) ? 'NULL' : $tot_disc;
		$tot_grand 		= (empty($tot_grand)) ? 'NULL' : $tot_grand;
		//$tot_grand		=round($tot_amt);
		$round_off = number_format($tot_grand-$tot_amt,decimals(),'.','');
		

		$prev_item_ids = array();


		$tot = $this->db->select("count(*) as tot")->where("store_id",$store_id)->where("reference_id",$reference_id)->get("db_hold")->row()->tot;
		if($tot>0){
			$q11=$this->db->query("delete from db_hold where reference_id='$reference_id' and store_id=".$store_id);
			if(!$q11){
				return "failed";
			}
		}
		

		$sales_entry = array(
						'reference_id' 				=> $reference_id,
	    				'store_id' 					=> $store_id,
	    				'sales_date' 				=> $sales_date,
	    				'sales_status' 				=> 'Final',
	    				'customer_id' 				=> $customer_id,
	    				/*Discount*/
	    				'discount_to_all_input' 	=> $discount_input,
	    				'discount_to_all_type' 		=> $discount_type,
	    				'tot_discount_to_all_amt' 	=> $tot_disc,
	    				/*Subtotal & Total */
	    				'subtotal' 					=> $tot_amt,
	    				'round_off' 				=> $round_off,
	    				'grand_total' 				=> $tot_grand,
	    				'pos' 						=> 1,
	    				'sales_note' 				=> $sales_note,
	    			);
		$sales_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();
		$q3 = $this->db->insert('db_hold', $sales_entry);
		$hold_id = $this->db->insert_id();
		
		//Import post data from form
		for($i=0;$i<$rowcount;$i++){
		
			if(isset($_REQUEST['tr_item_id_'.$i]) && trim($_REQUEST['tr_item_id_'.$i])!=''){
			
				//RECEIVE VALUES FROM FORM
				$item_id 	=$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
				$sales_qty 	=$this->xss_html_filter(trim($_REQUEST['item_qty_'.$item_id]));
				$price_per_unit =$this->xss_html_filter(trim($_REQUEST['sales_price_'.$i]));
				$tax_amt =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_11']));
				$tax_type =$this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));
				$tax_id =$this->xss_html_filter(trim($_REQUEST['tr_tax_id_'.$i]));
				$tax_value =$this->xss_html_filter(trim($_REQUEST['tr_tax_value_'.$i]));//%
				$total_cost =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_4']));
				$description =$this->xss_html_filter(trim($_REQUEST['description_'.$i]));
				
				$discount_type =$this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
				$discount_input =$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
				$discount_amt =$this->xss_html_filter(trim($_REQUEST['item_discount_'.$i]));

				if($tax_type=='Exclusive'){
					$single_unit_total_cost = $price_per_unit + ($tax_value * $price_per_unit / 100);
				}
				else{//Inclusive
					$single_unit_total_cost =$price_per_unit;
				}

				
				if($tax_id=='' || $tax_id==0){$tax_id=null;}
				if($tax_amt=='' || $tax_amt==0){$tax_amt=null;}
				if($total_cost=='' || $total_cost==0){$total_cost=null;}
				
				
				/* ******************************** */
				//Find the qty available or not
				$item_details = get_item_details($item_id);
				$item_name = $item_details->item_name;
				$service_bit = $item_details->service_bit;
				$current_stock_of_item = total_available_qty_items_of_warehouse($warehouse_id,null,$item_id);
				if($current_stock_of_item<$sales_qty && $service_bit==0){
					return $item_name." has only ".$current_stock_of_item." in Stock!!";exit;
				}
				
				$salesitems_entry = array(
							'store_id' 			=> $store_id,
		    				'hold_id' 			=> $hold_id, 
		    				'item_id' 			=> $item_id, 
		    				'description' 		=> $description, 
		    				'sales_qty' 		=> $sales_qty,
		    				'price_per_unit' 	=> $price_per_unit,
		    				'tax_id' 			=> $tax_id,
		    				'tax_amt' 			=> $tax_amt,
		    				'tax_type' 			=> $tax_type,
		    				'discount_type' 	=> $discount_type,
		    				'discount_input' 	=> $discount_input,
		    				'discount_amt' 		=> $discount_amt,
		    				'unit_total_cost' 	=> $single_unit_total_cost,
		    				'total_cost' 		=> $total_cost,
		    			);
				$q4 = $this->db->insert('db_holditems', $salesitems_entry);

				$q11=$this->update_items_quantity($item_id);
				if(!$q11){
					return "failed";
				}

			}
		
		}//for end
		

		//COMMIT RECORD
		$this->db->trans_commit();
		
		$this->session->set_flashdata('success', 'Success!! Sales Created Successfully!');
        return "success";


	}

	public function find_customer_by_mobile($mobile){
		$raw = trim((string)$mobile);
		$digits = preg_replace('/[^0-9]/', '', $raw);
		if(empty($raw) || strlen($digits) < 3){
			return array('found' => false, 'mobile' => $raw, 'message' => 'Please enter a valid mobile number.');
		}
		$store_id = get_current_store_id();
		$digits_esc = $this->db->escape_str($digits);
		$tail10 = (strlen($digits) >= 10) ? substr($digits, -10) : $digits;
		$tail10_esc = $this->db->escape_str($tail10);

		$sql = "SELECT id, customer_name, mobile, phone, COALESCE(delete_bit,0) AS delete_bit, COALESCE(tot_advance,0) AS tot_advance
		        FROM db_customers
		        WHERE store_id = ? AND status = 1 AND COALESCE(delete_bit,0) <> 1
		          AND (
		            REPLACE(REPLACE(REPLACE(COALESCE(mobile,''),' ',''),'-',''),'+','') = ?
		            OR REPLACE(REPLACE(REPLACE(COALESCE(phone,''),' ',''),'-',''),'+','') = ?
		            OR (? >= 10 AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(COALESCE(mobile,''),' ',''),'-',''),'+','')) >= 10
		                AND RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(mobile,''),' ',''),'-',''),'+',''), 10) = ?)
		          )
		        ORDER BY id DESC LIMIT 1";
		$row = $this->db->query($sql, array($store_id, $digits_esc, $digits_esc, strlen($digits), $tail10_esc))->row();

		if(!$row){
			return array('found' => false, 'mobile' => $raw);
		}

		$this->load->model('sales_model');
		$prev_due = $this->sales_model->get_customer_live_due($row->id);
		$ref_credit = ((int)$row->delete_bit === 1) ? 0.0 : (float)$this->db->query(
			"SELECT COALESCE(SUM(GREATEST(0, COALESCE(grand_total,0) - COALESCE(paid_amount,0))), 0) AS rc FROM db_salesreturn WHERE store_id = ? AND customer_id = ?",
			array($store_id, (int)$row->id)
		)->row()->rc;
		$latest_sale = null;
		if((int)$row->delete_bit !== 1){
			$latest_sale = $this->db->select('id, sales_code')
			                        ->where('store_id', $store_id)
			                        ->where('customer_id', (int)$row->id)
			                        ->where('sales_status', 'Final')
			                        ->order_by('id', 'DESC')
			                        ->limit(1)
			                        ->get('db_sales')->row();
		}
		return array(
			'found' => true,
			'customer' => array(
				'id'                => (int)$row->id,
				'customer_name'     => $row->customer_name,
				'mobile'            => $row->mobile,
				'delete_bit'        => (int)$row->delete_bit,
				'previous_due'      => store_number_format($prev_due, false),
				'tot_advance'       => store_number_format($row->tot_advance, 0),
				'refund_credit'     => store_number_format($ref_credit, false),
				'refund_credit_raw' => round($ref_credit, 2),
				'latest_sales_id'   => $latest_sale ? (int)$latest_sale->id : 0,
				'latest_sales_code' => $latest_sale ? (string)$latest_sale->sales_code : '',
			),
		);
	}

	public function search_invoices_for_pos($q = '', $customer_id = 0, $segment_id = 0, $page = 1){
		$store_id = get_current_store_id();
		$per_page = 25;
		$offset = ($page - 1) * $per_page;
		$params = array($store_id);

		$where = "s.store_id = ? AND s.sales_status = 'Final'";
		if($segment_id > 0 && $q === '' && $customer_id <= 1){
			$where .= " AND s.segment_id = ?";
			$params[] = (int)$segment_id;
		}
		if($q !== ''){
			$like = '%' . $q . '%';
			$id_num = (int)preg_replace('/[^0-9]/', '', $q);
			if($id_num > 0 && ctype_digit(trim($q))){
				$where .= " AND (s.sales_code LIKE ? OR s.id = ? OR s.reference_no LIKE ? OR c.customer_name LIKE ? OR c.mobile LIKE ?)";
				array_push($params, $like, $id_num, $like, $like, $like);
			} else {
				$where .= " AND (s.sales_code LIKE ? OR s.reference_no LIKE ? OR c.customer_name LIKE ? OR c.mobile LIKE ?)";
				array_push($params, $like, $like, $like, $like);
			}
		}

		$order = "COALESCE(NULLIF(s.updated_date, '0000-00-00'), s.sales_date) DESC, s.id DESC";
		if($customer_id > 1){
			$cust_row = $this->db->select('delete_bit')->where('id', $customer_id)->get('db_customers')->row();
			if(!empty($cust_row) && (int)$cust_row->delete_bit !== 1){
				$order = "(CASE WHEN s.customer_id = " . (int)$customer_id . " THEN 0 ELSE 1 END) ASC, COALESCE(NULLIF(s.updated_date, '0000-00-00'), s.sales_date) DESC, s.id DESC";
			}
		}

		$sql = "SELECT s.id, s.sales_code, s.sales_date, s.updated_date, s.grand_total, s.paid_amount, s.customer_id,
		               c.customer_name, c.mobile,
		               COALESCE((SELECT SUM(sr.grand_total) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ret_total,
		               COALESCE((SELECT SUM(sr.paid_amount) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ref_paid
		        FROM db_sales s
		        LEFT JOIN db_customers c ON c.id = s.customer_id
		        WHERE $where
		        ORDER BY $order
		        LIMIT " . ($per_page + 1) . " OFFSET " . (int)$offset;

		$rows = $this->db->query($sql, $params)->result();
		$has_more = false;
		if(count($rows) > $per_page){
			$has_more = true;
			array_pop($rows);
		}

		$results = array();
		foreach($rows as $r){
			$net_total = max(0.0, round((float)$r->grand_total - (float)$r->ret_total, 2));
			$net_paid  = round((float)$r->paid_amount - (float)$r->ref_paid, 2);
			$disp_date = (!empty($r->updated_date) && $r->updated_date != '0000-00-00') ? $r->updated_date : $r->sales_date;
			$tag = ($r->ret_total > 0) ? ' [Updated]' : '';
			$mob = !empty($r->mobile) ? ' (' . $r->mobile . ')' : '';
			$results[] = array(
				'id'   => (int)$r->id,
				'text' => '#' . $r->sales_code . $tag . ' — ' . $r->customer_name . $mob . ' | ' . show_date($disp_date) . ' | Net: ' . store_number_format($net_total) . ' | Paid: ' . store_number_format($net_paid),
				'sales_code' => $r->sales_code,
				'customer_id' => (int)$r->customer_id,
			);
		}
		return array('results' => $results, 'pagination' => array('more' => $has_more));
	}

	public function fetch_invoice_for_amendment($sales_id){
		$sales_id = (int)$sales_id;
		$sale = $this->db->select("s.*, c.customer_name, c.mobile, COALESCE(c.delete_bit,0) AS cust_delete_bit, COALESCE(c.tot_advance,0) AS tot_advance")
		                 ->from("db_sales s")
		                 ->join("db_customers c", "c.id = s.customer_id", "left")
		                 ->where("s.id", $sales_id)
		                 ->where("s.store_id", get_current_store_id())
		                 ->get()->row();
		if(!$sale){
			return array('ok' => false, 'message' => 'Invoice not found');
		}

		$ret_sum = get_sales_return_summary_for_sale($sales_id);
		$ledger  = get_invoice_customer_ledger_summary($sales_id);
		$this->load->model('sales_model');
		$live_due = $this->sales_model->get_customer_live_due($sale->customer_id);
		$cust_ref_credit = ((int)$sale->cust_delete_bit === 1)
			? (float)$ret_sum->unpaid_return_credit
			: (float)$this->db->query(
				"SELECT COALESCE(SUM(GREATEST(0, COALESCE(grand_total,0) - COALESCE(paid_amount,0))), 0) AS rc FROM db_salesreturn WHERE store_id = ? AND customer_id = ?",
				array(get_current_store_id(), (int)$sale->customer_id)
			)->row()->rc;

		$rows = $this->db->select("si.*, i.item_name, i.item_code, i.purchase_price AS master_purchase_price, i.service_bit,
		                           COALESCE(t.tax, 0) AS tax_value, COALESCE(t.tax_name, '') AS tax_name")
		                 ->from("db_salesitems si")
		                 ->join("db_items i", "i.id = si.item_id", "left")
		                 ->join("db_tax t", "t.id = si.tax_id", "left")
		                 ->where("si.sales_id", $sales_id)
		                 ->order_by("si.id", "ASC")
		                 ->get()->result();

		$grouped = array();
		foreach($rows as $r){
			$iid = (int)$r->item_id;
			if(!isset($grouped[$iid])){
				$grouped[$iid] = array(
					'item_id'        => $iid,
					'item_name'      => $r->item_name,
					'item_code'      => $r->item_code,
					'item_date'      => !empty($r->item_date) ? $r->item_date : $sale->sales_date,
					'orig_bought'    => 0.0,
					'price_sum'      => 0.0,
					'disc_amt_sum'   => 0.0,
					'tax_amt_sum'    => 0.0,
					'total_cost_sum' => 0.0,
					'tax_id'         => (int)$r->tax_id,
					'tax_name'       => $r->tax_name,
					'tax_type'       => !empty($r->tax_type) ? $r->tax_type : 'Inclusive',
					'tax_value'      => (float)$r->tax_value,
					'discount_type'  => !empty($r->discount_type) ? $r->discount_type : 'Fixed',
					'discount_input' => (float)$r->discount_input,
					'purchase_price' => (float)$r->master_purchase_price,
					'service_bit'    => (int)$r->service_bit,
					'description'    => (string)$r->description,
				);
			}
			$grouped[$iid]['orig_bought']    += (float)$r->sales_qty;
			$grouped[$iid]['price_sum']      += ((float)$r->price_per_unit * (float)$r->sales_qty);
			$grouped[$iid]['disc_amt_sum']   += (float)$r->discount_amt;
			$grouped[$iid]['tax_amt_sum']    += (float)$r->tax_amt;
			$grouped[$iid]['total_cost_sum'] += (float)$r->total_cost;
		}

		$items_out = array();
		foreach($grouped as $iid => $g){
			$orig_bought  = $g['orig_bought'];
			$prev_ret_qty = isset($ret_sum->item_ret_qty[$iid]) ? (float)$ret_sum->item_ret_qty[$iid] : 0.0;
			$net_qty      = max(0.0, round($orig_bought - $prev_ret_qty, 4));
			$avg_price    = ($orig_bought > 0) ? round($g['price_sum'] / $orig_bought, 4) : 0.0;
			$per_unit_disc = ($g['discount_type'] == 'Percentage')
				? $g['discount_input']
				: (($orig_bought > 0 && $g['disc_amt_sum'] > 0) ? round($g['disc_amt_sum'] / $orig_bought, 4) : 0.0);

			$avail_stock = total_available_qty_items_of_warehouse($sale->warehouse_id, $sale->store_id, $iid);
			$eff_stock   = round((float)$avail_stock + $net_qty, 2);

			$items_out[] = array(
				'item_id'        => $iid,
				'item_name'      => $g['item_name'],
				'item_code'      => $g['item_code'],
				'item_date_fmt'  => show_date($g['item_date']),
				'orig_bought'    => $orig_bought,
				'prev_ret_qty'   => $prev_ret_qty,
				'net_qty'        => $net_qty,
				'stock'          => $eff_stock,
				'sales_price'    => $avg_price,
				'tax_id'         => $g['tax_id'],
				'tax_name'       => $g['tax_name'],
				'tax_type'       => $g['tax_type'],
				'tax'            => $g['tax_value'],
				'discount_type'  => $g['discount_type'],
				'discount_input' => $per_unit_disc,
				'purchase_price' => $g['purchase_price'],
				'service_bit'    => $g['service_bit'],
				'description'    => $g['description'],
			);
		}

		return array(
			'ok' => true,
			'sale' => array(
				'id'                    => (int)$sale->id,
				'sales_code'            => $sale->sales_code,
				'sales_date'            => $sale->sales_date,
				'sales_date_fmt'        => show_date($sale->sales_date),
				'active_date_fmt'       => show_date((!empty($sale->updated_date) && $sale->updated_date != '0000-00-00') ? $sale->updated_date : $sale->sales_date),
				'due_date_fmt'          => (!empty($sale->due_date) && $sale->due_date != '0000-00-00') ? show_date($sale->due_date) : '',
				'warehouse_id'          => (int)$sale->warehouse_id,
				'customer_id'           => (int)$sale->customer_id,
				'customer_name'         => $sale->customer_name,
				'customer_mobile'       => (string)$sale->mobile,
				'cust_delete_bit'       => (int)$sale->cust_delete_bit,
				'previous_due'          => store_number_format($live_due, false),
				'tot_advance'           => store_number_format($sale->tot_advance, 0),
				'discount_to_all_input' => (float)$sale->discount_to_all_input,
				'discount_to_all_type'  => !empty($sale->discount_to_all_type) ? $sale->discount_to_all_type : 'in_percentage',
				'other_charges_input'   => (float)$sale->other_charges_input,
				'sales_note'            => (string)$sale->sales_note,
				'invoice_terms'         => (string)$sale->invoice_terms,
				'orig_grand_total'      => (float)$sale->grand_total,
				'orig_paid_amount'      => (float)$sale->paid_amount,
				'prev_returned_value'   => (float)$ret_sum->total_returned_value,
				'prev_refund_paid'      => (float)$ret_sum->total_refund_paid,
				'unpaid_return_credit'  => round((float)$ret_sum->unpaid_return_credit, 2),
				'cust_refund_credit'    => store_number_format($cust_ref_credit, false),
				'cust_refund_credit_raw'=> round($cust_ref_credit, 2),
				'orig_net_total'        => (float)$ledger->net_grand_total,
				'orig_net_paid_held'    => (float)$ledger->net_paid_held,
			),
			'items' => $items_out,
		);
	}

	public function save_invoice_amendment(){
		$data = $this->data;
		extract($data);
		$this->db->trans_begin();

		$sales_id = (int)$this->input->post('amend_sales_id');
		$sale = $this->db->where('id', $sales_id)->where('store_id', get_current_store_id())->get('db_sales')->row();
		if(!$sale){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => 'Original invoice not found.');
		}

		$store_id     = (int)$sale->store_id;
		$customer_id  = (int)$sale->customer_id;
		$posted_cid   = (int)$this->input->post('customer_id');
		if($posted_cid > 0 && $posted_cid !== $customer_id){
			$orig_c = $this->db->select('COALESCE(delete_bit,0) AS db')->where('id', $customer_id)->get('db_customers')->row();
			$new_c  = $this->db->select('id, store_id, status')->where('id', $posted_cid)->where('store_id', $store_id)->where('status', 1)->get('db_customers')->row();
			if(!empty($orig_c) && (int)$orig_c->db === 1 && !empty($new_c)){
				$customer_id = (int)$new_c->id;
				$this->db->where('id', $sales_id)->update('db_sales', array('customer_id' => $customer_id));
				$this->db->where('sales_id', $sales_id)->update('db_salespayments', array('customer_id' => $customer_id));
				$this->db->where('sales_id', $sales_id)->update('db_salesreturn', array('customer_id' => $customer_id));
				$this->db->where('sales_id', $sales_id)->update('db_salespaymentsreturn', array('customer_id' => $customer_id));
			}
		}
		$warehouse_id = (int)($this->input->post('warehouse_id') ?: $sale->warehouse_id);
		$rowcount     = (int)$this->input->post('hidden_rowcount');

		$this->load->model('sales_model');
		$prev_due_paid_amt = isset($_REQUEST['prev_due_paid_amt']) ? round((float)$this->xss_html_filter(trim($_REQUEST['prev_due_paid_amt'])), 2) : 0.0;
		$prev_due_payment_type = isset($_REQUEST['prev_due_payment_type']) ? $this->xss_html_filter(trim($_REQUEST['prev_due_payment_type'])) : 'Cash';
		$prev_due_account_id = isset($_REQUEST['prev_due_account_id']) ? (int)$this->xss_html_filter(trim($_REQUEST['prev_due_account_id'])) : 0;
		if($prev_due_paid_amt > 0){
			$cust_chk = $this->db->select('COALESCE(delete_bit,0) AS db')->where('id', $customer_id)->get('db_customers')->row();
			$live_due_before = $this->sales_model->get_customer_live_due($customer_id);
			if(!permissions('sales_payment_add')){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'You do not have permission to collect previous due!');
			}
			if(!empty($cust_chk) && (int)$cust_chk->db === 1){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Walk-in Customer cannot have previous due collection!');
			}
			if($prev_due_paid_amt > ($live_due_before + 0.01)){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Previous due collection cannot exceed customer previous due ('.store_number_format($live_due_before, false).')!');
			}
		}

		// 1. Snapshot original bought qty & net remaining qty per item_id
		$orig_rows = $this->db->where('sales_id', $sales_id)->order_by('id', 'ASC')->get('db_salesitems')->result();
		$orig_by_item = array();
		foreach($orig_rows as $or){
			$iid = (int)$or->item_id;
			if(!isset($orig_by_item[$iid])){
				$orig_by_item[$iid] = (object)array(
					'sales_qty'      => 0.0,
					'price_sum'      => 0.0,
					'disc_amt_sum'   => 0.0,
					'tax_amt_sum'    => 0.0,
					'total_cost_sum' => 0.0,
					'sample'         => $or,
				);
			}
			$orig_by_item[$iid]->sales_qty      += (float)$or->sales_qty;
			$orig_by_item[$iid]->price_sum      += ((float)$or->price_per_unit * (float)$or->sales_qty);
			$orig_by_item[$iid]->disc_amt_sum   += (float)$or->discount_amt;
			$orig_by_item[$iid]->tax_amt_sum    += (float)$or->tax_amt;
			$orig_by_item[$iid]->total_cost_sum += (float)$or->total_cost;
		}
		$prev_ret_q = $this->db->query("SELECT item_id, COALESCE(SUM(return_qty),0) AS q FROM db_salesitemsreturn WHERE sales_id = ? GROUP BY item_id", array($sales_id))->result();
		$prev_ret_map = array();
		foreach($prev_ret_q as $pr){ $prev_ret_map[(int)$pr->item_id] = (float)$pr->q; }

		$orig_net_map = array();
		foreach($orig_by_item as $iid => $obj){
			$orig_net_map[$iid] = max(0.0, round($obj->sales_qty - (isset($prev_ret_map[$iid]) ? $prev_ret_map[$iid] : 0.0), 4));
		}

		// 2. Compare submitted POS rows against orig_net_map
		$submitted_items = array();
		$ret_items = array();
		$add_items = array();
		$touched_items = array();

		for($i = 0; $i < $rowcount; $i++){
			if(!isset($_REQUEST['tr_item_id_'.$i]) || trim((string)$_REQUEST['tr_item_id_'.$i]) === ''){
				continue;
			}
			$item_id        = (int)$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
			$new_qty        = max(0.0, (float)$this->xss_html_filter(trim($_REQUEST['item_qty_'.$item_id])));
			$price_per_unit = (float)$this->xss_html_filter(trim($_REQUEST['sales_price_'.$i]));
			$tax_type       = $this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));
			$tax_id         = (int)$this->xss_html_filter(trim($_REQUEST['tr_tax_id_'.$i]));
			$tax_value      = (float)$this->xss_html_filter(trim($_REQUEST['tr_tax_value_'.$i]));
			$discount_type  = $this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
			$discount_input = (float)$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
			$description    = isset($_REQUEST['description_'.$i]) ? $this->xss_html_filter(trim($_REQUEST['description_'.$i])) : '';
			$ret_reason     = isset($_REQUEST['ret_reason_'.$i]) ? $this->xss_html_filter(trim($_REQUEST['ret_reason_'.$i])) : '';

			$submitted_items[$item_id] = true;
			$orig_net_qty = isset($orig_net_map[$item_id]) ? $orig_net_map[$item_id] : 0.0;

			if($orig_net_qty > 0 && $new_qty < $orig_net_qty - 0.0001){
				$ret_q = round($orig_net_qty - $new_qty, 4);
				$ob = $orig_by_item[$item_id];
				$ob_q = max(0.0001, (float)$ob->sales_qty);
				$unit_price  = round($ob->price_sum / $ob_q, 4);
				$unit_disc   = round($ob->disc_amt_sum / $ob_q, 4);
				$unit_tax    = round($ob->tax_amt_sum / $ob_q, 4);
				$unit_cost   = round($ob->total_cost_sum / $ob_q, 4);
				$item_info_ret = get_item_details($item_id);
				$ret_items[] = array(
					'item_id'        => $item_id,
					'item_name'      => $item_info_ret ? $item_info_ret->item_name : ('Item #' . $item_id),
					'return_qty'     => $ret_q,
					'price_per_unit' => $unit_price,
					'tax_type'       => $ob->sample->tax_type,
					'tax_id'         => !empty($ob->sample->tax_id) ? $ob->sample->tax_id : null,
					'tax_amt'        => round($unit_tax * $ret_q, 2),
					'discount_type'  => $ob->sample->discount_type,
					'discount_input' => ($ob->sample->discount_type == 'Percentage') ? $ob->sample->discount_input : round($unit_disc, 2),
					'discount_amt'   => round($unit_disc * $ret_q, 2),
					'unit_total_cost'=> $unit_cost,
					'total_cost'     => round($unit_cost * $ret_q, 2),
					'purchase_price' => (float)$ob->sample->purchase_price,
					'description'    => !empty($ret_reason) ? $ret_reason : $description,
					'ret_reason'     => $ret_reason,
				);
				$touched_items[] = $item_id;
			} elseif($new_qty > $orig_net_qty + 0.0001){
				$add_q = round($new_qty - $orig_net_qty, 4);
				$item_details = get_item_details($item_id);
				if(!$item_details){
					$this->db->trans_rollback();
					return array('ok' => false, 'message' => 'Invalid item in list.');
				}
				$can_sell_outside_row = permissions('external_sales_sell');
				$is_external_row = ($can_sell_outside_row && isset($_REQUEST['is_external_'.$i]) && $_REQUEST['is_external_'.$i] == '1') ? 1 : 0;
				$ext_cost_raw = isset($_REQUEST['external_cost_'.$i]) ? trim((string)$_REQUEST['external_cost_'.$i]) : '';
				$external_cost_val = ($is_external_row === 1 && $ext_cost_raw !== '' && is_numeric($ext_cost_raw)) ? round((float)$ext_cost_raw, 4) : null;
				$external_source_val = ($is_external_row === 1 && isset($_REQUEST['external_source_'.$i])) ? $this->xss_html_filter(trim((string)$_REQUEST['external_source_'.$i])) : '';
				if($external_source_val === ''){ $external_source_val = null; }

				$avail = (float)total_available_qty_items_of_warehouse($warehouse_id, $store_id, $item_id);
				if((int)$item_details->service_bit === 0 && $is_external_row !== 1 && $avail < $add_q){
					$this->db->trans_rollback();
					return array('ok' => false, 'message' => $item_details->item_name . " has only " . format_qty($avail) . " in Stock!");
				}
				$gross_add = $price_per_unit * $add_q;
				$disc_add  = ($discount_type == 'Percentage') ? ($gross_add * $discount_input / 100.0) : ($discount_input * $add_q);
				$after_disc = max(0.0, $gross_add - $disc_add);
				$tax_add = ($tax_type == 'Inclusive')
					? (($tax_value > 0) ? ($after_disc - ($after_disc / (1.0 + ($tax_value / 100.0)))) : 0.0)
					: ($after_disc * $tax_value / 100.0);
				$total_add = ($tax_type == 'Inclusive') ? $after_disc : ($after_disc + $tax_add);
				$single_unit_cost = ($add_q > 0) ? ($total_add / $add_q) : $price_per_unit;

				$add_items[] = array(
					'item_id'         => $item_id,
					'item_name'       => $item_details->item_name,
					'item_code'       => isset($item_details->item_code) ? $item_details->item_code : '',
					'segment_id'      => isset($item_details->segment_id) ? (int)$item_details->segment_id : 3,
					'sales_qty'       => $add_q,
					'price_per_unit'  => $price_per_unit,
					'tax_type'        => $tax_type,
					'tax_id'          => ($tax_id > 0) ? $tax_id : null,
					'tax_amt'         => ($tax_add > 0) ? round($tax_add, 4) : null,
					'discount_type'   => $discount_type,
					'discount_input'  => ($discount_input > 0) ? $discount_input : null,
					'discount_amt'    => round($disc_add, 4),
					'unit_total_cost' => round($single_unit_cost, 4),
					'total_cost'      => round($total_add, 4),
					'purchase_price'  => ($is_external_row === 1 && $external_cost_val !== null) ? $external_cost_val : (float)$item_details->price,
					'description'     => $description,
					'is_external'     => $is_external_row,
					'external_cost'   => $external_cost_val,
					'external_source' => $external_source_val,
				);
				$touched_items[] = $item_id;
			}
		}

		// Handle any original item completely removed from DOM (fallback safeguard)
		foreach($orig_net_map as $iid => $orig_net_qty){
			if($orig_net_qty > 0 && !isset($submitted_items[$iid])){
				$ob = $orig_by_item[$iid];
				$ob_q = max(0.0001, (float)$ob->sales_qty);
				$unit_price = round($ob->price_sum / $ob_q, 4);
				$unit_disc  = round($ob->disc_amt_sum / $ob_q, 4);
				$unit_tax   = round($ob->tax_amt_sum / $ob_q, 4);
				$unit_cost  = round($ob->total_cost_sum / $ob_q, 4);
				$ret_items[] = array(
					'item_id'        => $iid,
					'return_qty'     => $orig_net_qty,
					'price_per_unit' => $unit_price,
					'tax_type'       => $ob->sample->tax_type,
					'tax_id'         => !empty($ob->sample->tax_id) ? $ob->sample->tax_id : null,
					'tax_amt'        => round($unit_tax * $orig_net_qty, 2),
					'discount_type'  => $ob->sample->discount_type,
					'discount_input' => ($ob->sample->discount_type == 'Percentage') ? $ob->sample->discount_input : round($unit_disc, 2),
					'discount_amt'   => round($unit_disc * $orig_net_qty, 2),
					'unit_total_cost'=> $unit_cost,
					'total_cost'     => round($unit_cost * $orig_net_qty, 2),
					'purchase_price' => (float)$ob->sample->purchase_price,
					'description'    => (string)$ob->sample->description,
				);
				$touched_items[] = $iid;
			}
		}

		$new_other_charges = (float)($this->input->post('other_charges_input') ?: 0);
		$new_disc_input    = (float)($this->input->post('discount_input') ?: 0);
		$new_disc_type     = $this->xss_html_filter(trim((string)$this->input->post('discount_type')));
		$amend_banner_note = $this->xss_html_filter(trim((string)$this->input->post('amend_banner_note')));
		$new_sales_note    = $this->xss_html_filter(trim((string)$this->input->post('sales_note')));
		if(!empty($amend_banner_note)){
			$new_sales_note = $amend_banner_note;
		}
		$new_terms         = $this->xss_html_filter((string)$this->input->post('invoice_terms'));
		$new_disc_all_amt  = (float)($this->input->post('tot_disc') ?: 0);

		$extra_header_delta = round(($new_other_charges - (float)$sale->other_charges_amt) - ($new_disc_all_amt - (float)$sale->tot_discount_to_all_amt), 2);
		$settlement_mode    = trim((string)$this->input->post('amend_settlement_mode'));
		$refund_amt_req     = max(0.0, round((float)($this->input->post('amend_refund_amount') ?: 0), 2));
		$refund_pay_type    = $this->xss_html_filter(trim((string)$this->input->post('amend_refund_payment_type')));
		$refund_acc_id      = (int)$this->input->post('amend_refund_account_id');
		$refund_note        = $this->xss_html_filter(trim((string)$this->input->post('amend_refund_note')));
		if(empty($refund_note) && !empty($amend_banner_note)){
			$refund_note = $amend_banner_note;
		}

		$note_changed = ($new_sales_note !== trim((string)$sale->sales_note));
		if(empty($ret_items) && empty($add_items) && abs($extra_header_delta) < 0.01 && $refund_amt_req <= 0 && $prev_due_paid_amt <= 0 && !$note_changed){
			// Check if extra sales payment was entered
			$has_extra_pay = false;
			$pay_rows_chk = (int)($this->input->post('payment_row_count') ?: 0);
			for($pi = 1; $pi <= $pay_rows_chk; $pi++){
				if((float)($this->input->post('amount_'.$pi) ?: 0) > 0){ $has_extra_pay = true; break; }
			}
			if(!$has_extra_pay && $this->input->post('pay_all') !== 'true'){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'No quantity changes, new items, or payments were entered.');
			}
		}

		// 3. Process Returns (db_salesreturn + db_salesitemsreturn)
		$return_id = 0;
		$ret_grand_total = 0.0;
		if(!empty($ret_items)){
			foreach($ret_items as $ri){ $ret_grand_total += (float)$ri['total_cost']; }
			$ret_grand_total = round($ret_grand_total, 2);

			$count_id_ret = get_count_id('db_salesreturn');
			$return_code  = get_init_code('sales_return');
			$item_reason_parts = array();
			foreach($ret_items as $ri){
				if(!empty($ri['ret_reason'])){
					$iname_r = !empty($ri['item_name']) ? $ri['item_name'] : ('Item #'.$ri['item_id']);
					$item_reason_parts[] = $iname_r . ': ' . $ri['ret_reason'];
				}
			}
			$sr_note = !empty($refund_note) ? $refund_note : $new_sales_note;
			if(!empty($item_reason_parts)){
				$rsn_str = implode('; ', $item_reason_parts);
				$sr_note = trim(($sr_note ? $sr_note . ' | ' : '') . $rsn_str);
			}
			if(!empty($add_items)){
				$sr_note = trim($sr_note . ($sr_note ? ' | ' : '') . 'Amended via POS on Invoice #' . $sale->sales_code);
			}

			$ret_entry = array(
				'sales_id'             => $sales_id,
				'store_id'             => $store_id,
				'warehouse_id'         => $warehouse_id,
				'count_id'             => $count_id_ret,
				'return_code'          => $return_code,
				'reference_no'         => $sale->reference_no,
				'return_date'          => $CUR_DATE,
				'return_status'        => 'Return',
				'customer_id'          => $customer_id,
				'subtotal'             => $ret_grand_total,
				'round_off'            => 0,
				'grand_total'          => $ret_grand_total,
				'return_note'          => $sr_note,
				'created_date'         => $CUR_DATE,
				'created_time'         => $CUR_TIME,
				'created_by'           => $CUR_USERNAME,
				'system_ip'            => $SYSTEM_IP,
				'system_name'          => $SYSTEM_NAME,
				'pos'                  => 1,
				'status'               => 1,
			);
			$ret_ins_ok = $this->db->insert('db_salesreturn', $ret_entry);
			$return_id = $ret_ins_ok ? (int)$this->db->insert_id() : 0;
			if($return_id <= 0){
				$db_err = $this->db->error();
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Failed to save return entry.' . (!empty($db_err['message']) ? ' (' . $db_err['message'] . ')' : ''));
			}

			foreach($ret_items as $ri){
				$sri_entry = array(
					'store_id'        => $store_id,
					'sales_id'        => $sales_id,
					'return_id'       => $return_id,
					'return_status'   => 'Return',
					'item_id'         => $ri['item_id'],
					'description'     => $ri['description'],
					'return_qty'      => $ri['return_qty'],
					'price_per_unit'  => $ri['price_per_unit'],
					'tax_type'        => $ri['tax_type'],
					'tax_id'          => $ri['tax_id'],
					'tax_amt'         => $ri['tax_amt'],
					'discount_type'   => $ri['discount_type'],
					'discount_input'  => $ri['discount_input'],
					'discount_amt'    => $ri['discount_amt'],
					'unit_total_cost' => $ri['unit_total_cost'],
					'total_cost'      => $ri['total_cost'],
					'purchase_price'  => $ri['purchase_price'],
					'status'          => 1,
				);
				$this->db->insert('db_salesitemsreturn', $sri_entry);
			}

			$this->db->set('return_bit', 1)->set('updated_date', $CUR_DATE)->where('id', $sales_id)->update('db_sales');
		}

		// Record Cash/Bank Refund if refund_now selected
		if($settlement_mode === 'keep_credit'){
			$refund_amt_req = 0.0;
		}
		if($refund_amt_req > 0 && !empty($refund_pay_type)){
			$rem_ref = $refund_amt_req;
			$target_returns = array();
			if($return_id > 0){
				$target_returns[] = (object)array('id' => $return_id, 'due' => $ret_grand_total);
			}
			// Also allow settling any earlier unpaid return credits on the same sale (FIFO)
			$earlier_unpaid = $this->db->select('id, grand_total, paid_amount')
			                           ->where('sales_id', $sales_id)
			                           ->where('id <>', $return_id)
			                           ->order_by('return_date ASC, id ASC')
			                           ->get('db_salesreturn')->result();
			foreach($earlier_unpaid as $eu){
				$eu_due = max(0.0, round((float)$eu->grand_total - (float)$eu->paid_amount, 2));
				if($eu_due > 0){
					$target_returns[] = (object)array('id' => (int)$eu->id, 'due' => $eu_due);
				}
			}

			$this->load->model('sales_return_model');
			foreach($target_returns as $tr){
				if($rem_ref <= 0.001){ break; }
				$apply_amt = min($rem_ref, (float)$tr->due);
				if($apply_amt <= 0){ continue; }
				$pay_code = get_init_code('sales_return_payment');
				$spr_entry = array(
					'payment_code' => $pay_code,
					'count_id'     => get_count_id('db_salespaymentsreturn'),
					'store_id'     => $store_id,
					'sales_id'     => $sales_id,
					'return_id'    => $tr->id,
					'payment_date' => $CUR_DATE,
					'payment_type' => $refund_pay_type,
					'payment'      => $apply_amt,
					'payment_note' => $refund_note,
					'created_date' => $CUR_DATE,
					'created_time' => $CUR_TIME,
					'created_by'   => $CUR_USERNAME,
					'system_ip'    => $SYSTEM_IP,
					'system_name'  => $SYSTEM_NAME,
					'status'       => 1,
					'account_id'   => ($refund_acc_id > 0) ? $refund_acc_id : null,
					'customer_id'  => $customer_id,
				);
				$this->db->insert('db_salespaymentsreturn', $spr_entry);
				$spr_id = $this->db->insert_id();
				if($refund_acc_id > 0){
					insert_account_transaction(array(
						'transaction_type'  => 'SALES PAYMENT RETURN',
						'reference_table_id'=> $spr_id,
						'debit_account_id'  => $refund_acc_id,
						'credit_account_id' => null,
						'debit_amt'         => $apply_amt,
						'credit_amt'        => 0,
						'process'           => 'SAVE',
						'note'              => $refund_note,
						'transaction_date'  => $CUR_DATE,
						'payment_code'      => $pay_code,
						'customer_id'       => $customer_id,
						'supplier_id'       => null,
					));
				}
				$this->sales_return_model->update_sales_payment_status_by_sales_id($tr->id, $customer_id);
				$rem_ref -= $apply_amt;
			}
		} elseif($return_id > 0){
			$this->load->model('sales_return_model');
			$this->sales_return_model->update_sales_payment_status_by_sales_id($return_id, $customer_id);
		}

		// 4. Process Added Items / Header Updates on db_sales & db_salesitems
		$add_items_total = 0.0;
		if(!empty($add_items)){
			foreach($add_items as $ai){
				$add_items_total += (float)$ai['total_cost'];
				$si_entry = array(
					'store_id'        => $store_id,
					'sales_id'        => $sales_id,
					'sales_status'    => 'Final',
					'item_date'       => $CUR_DATE,
					'item_id'         => $ai['item_id'],
					'description'     => $ai['description'],
					'sales_qty'       => $ai['sales_qty'],
					'price_per_unit'  => $ai['price_per_unit'],
					'tax_type'        => $ai['tax_type'],
					'tax_id'          => $ai['tax_id'],
					'tax_amt'         => $ai['tax_amt'],
					'discount_type'   => $ai['discount_type'],
					'discount_input'  => $ai['discount_input'],
					'discount_amt'    => $ai['discount_amt'],
					'unit_total_cost' => $ai['unit_total_cost'],
					'total_cost'      => $ai['total_cost'],
					'purchase_price'  => $ai['purchase_price'],
					'status'          => 1,
					'is_external'     => !empty($ai['is_external']) ? 1 : 0,
					'external_cost'   => isset($ai['external_cost']) ? $ai['external_cost'] : null,
					'external_source' => isset($ai['external_source']) ? $ai['external_source'] : null,
					'seller_points'   => get_seller_points($ai['item_id']) * $ai['sales_qty'],
				);
				$this->db->insert('db_salesitems', $si_entry);

				if(!empty($ai['is_external'])){
					$this->_record_external_sale_row(array(
						'store_id'            => $store_id,
						'warehouse_id'        => $warehouse_id,
						'segment_id'          => (int)$ai['segment_id'],
						'sales_id'            => $sales_id,
						'sales_code'          => $sale->sales_code,
						'sales_date'          => $CUR_DATE,
						'customer_id'         => $customer_id,
						'item_id'             => $ai['item_id'],
						'item_name'           => $ai['item_name'],
						'item_code'           => $ai['item_code'],
						'qty'                 => (float)$ai['sales_qty'],
						'unit_sale_price'     => (float)$ai['unit_total_cost'],
						'total_sale_amount'   => (float)$ai['total_cost'],
						'unit_external_cost'  => isset($ai['external_cost']) ? $ai['external_cost'] : null,
						'total_external_cost' => (isset($ai['external_cost']) && $ai['external_cost'] !== null) ? round((float)$ai['external_cost'] * (float)$ai['sales_qty'], 4) : null,
						'external_source'     => isset($ai['external_source']) ? $ai['external_source'] : null,
						'created_by'          => $CUR_USERNAME,
						'created_date'        => $CUR_DATE,
						'created_time'        => $CUR_TIME,
					));
				}
			}
		}

		if(!empty($add_items) || abs($extra_header_delta) >= 0.01 || $new_sales_note !== (string)$sale->sales_note || $return_id > 0 || $refund_amt_req > 0){
			$new_sub   = round((float)$sale->subtotal + $add_items_total, 2);
			$new_grand = max(0.0, round((float)$sale->grand_total + $add_items_total + $extra_header_delta, 2));
			$sale_upd = array(
				'subtotal'                => $new_sub,
				'other_charges_input'     => ($new_other_charges > 0) ? $new_other_charges : null,
				'other_charges_amt'       => ($new_other_charges > 0) ? $new_other_charges : null,
				'discount_to_all_input'   => ($new_disc_input > 0) ? $new_disc_input : null,
				'discount_to_all_type'    => $new_disc_type,
				'tot_discount_to_all_amt' => ($new_disc_all_amt > 0) ? $new_disc_all_amt : null,
				'grand_total'             => $new_grand,
				'updated_date'            => $CUR_DATE,
				'sales_note'              => $new_sales_note,
				'invoice_terms'           => $new_terms,
			);
			$this->db->where('id', $sales_id)->update('db_sales', $sale_upd);
		}

		// 5. Process Additional Customer Payments (if customer owed balance & paid via Cash / Multiple / Pay All)
		$by_cash = ($this->input->post('by_cash') === 'true' || $this->input->get('pay_all') === 'true' || $this->input->post('pay_all') === 'true');
		$pay_row_cnt = $by_cash ? 1 : (int)($this->input->post('payment_row_count') ?: 0);
		if($settlement_mode === 'collect' || $by_cash){
			for($pi = 1; $pi <= $pay_row_cnt; $pi++){
				$p_amt = $by_cash ? (float)($this->input->post('amend_collect_amount') ?: $this->input->post('amount_1')) : (float)($this->input->post('amount_'.$pi) ?: 0);
				if($p_amt <= 0){ continue; }
				$p_type = $by_cash ? 'Cash' : $this->xss_html_filter(trim((string)$this->input->post('payment_type_'.$pi)));
				if(empty($p_type)){ $p_type = 'Cash'; }
				$p_note = $this->xss_html_filter(trim((string)$this->input->post('payment_note_'.$pi)));
				$p_acc  = (int)($this->input->post('account_id_'.$pi) ?: $this->session->userdata('default_account_id'));
				$p_code = get_init_code('sales_payment');
				$sp_entry = array(
					'payment_code' => $p_code,
					'count_id'     => get_count_id('db_salespayments'),
					'store_id'     => $store_id,
					'sales_id'     => $sales_id,
					'payment_date' => $CUR_DATE,
					'payment_type' => $p_type,
					'payment'      => $p_amt,
					'payment_note' => $p_note,
					'created_date' => $CUR_DATE,
					'created_time' => $CUR_TIME,
					'created_by'   => $CUR_USERNAME,
					'system_ip'    => $SYSTEM_IP,
					'system_name'  => $SYSTEM_NAME,
					'change_return'=> 0,
					'status'       => 1,
					'customer_id'  => $customer_id,
					'account_id'   => ($p_acc > 0) ? $p_acc : null,
				);
				$this->db->insert('db_salespayments', $sp_entry);
				$sp_id = $this->db->insert_id();
				if($p_acc > 0){
					insert_account_transaction(array(
						'transaction_type'  => 'SALES PAYMENT',
						'reference_table_id'=> $sp_id,
						'debit_account_id'  => null,
						'credit_account_id' => $p_acc,
						'debit_amt'         => 0,
						'credit_amt'        => $p_amt,
						'process'           => 'SAVE',
						'note'              => $p_note,
						'transaction_date'  => $CUR_DATE,
						'payment_code'      => $p_code,
						'customer_id'       => $customer_id,
						'supplier_id'       => null,
					));
				}
			}
		}

		// 5b. Collect Previous Due (FIFO toward Opening Balance + Oldest Invoices)
		if($prev_due_paid_amt > 0){
			$alloc = $this->sales_model->allocate_customer_due_payment(array(
				'customer_id'             => $customer_id,
				'amount'                  => $prev_due_paid_amt,
				'payment_date'            => $CUR_DATE,
				'payment_type'            => !empty($prev_due_payment_type) ? $prev_due_payment_type : 'Cash',
				'account_id'              => ($prev_due_account_id > 0) ? $prev_due_account_id : null,
				'payment_note'            => 'Prev. due collected with ' . $sale->sales_code,
				'exclude_sales_id'        => $sales_id,
				'collected_with_sales_id' => $sales_id,
				'created_date'            => $CUR_DATE,
				'created_time'            => $CUR_TIME,
				'created_by'              => $CUR_USERNAME,
				'system_ip'               => $SYSTEM_IP,
				'system_name'             => $SYSTEM_NAME,
			));
			if(empty($alloc['ok'])){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => !empty($alloc['error']) ? $alloc['error'] : 'Failed to allocate previous due payment.');
			}
			$prev_alloc_amt = (float)$alloc['allocated'];
			$prev_sum_txt   = !empty($alloc['summary']) ? ($alloc['summary'] . ' (' . $prev_due_payment_type . ')') : '';
			$new_prev_col   = round((float)$sale->prev_due_collected + $prev_alloc_amt, 2);
			$merged_note    = trim(((string)$sale->prev_due_note ? $sale->prev_due_note . ' | ' : '') . $prev_sum_txt);
			$this->db->where('id', $sales_id)->update('db_sales', array(
				'prev_due_collected' => $new_prev_col,
				'prev_due_note'      => $merged_note,
				'updated_date'       => $CUR_DATE,
			));
		}

		// 6. Refresh Payment Status, Customer Totals, and Item Stock
		$this->sales_model->update_sales_payment_status($sales_id, $customer_id);
		$this->_sync_external_sales_payment_info($sales_id);

		$touched_items = array_unique($touched_items);
		foreach($touched_items as $tid){
			$this->update_items_quantity((int)$tid);
		}
		if(!empty($touched_items)){
			$item_pairs = array();
			foreach($touched_items as $tid){ $item_pairs[] = array('item_id' => (int)$tid); }
			update_warehouse_items($item_pairs);
		}

		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => 'Database error while updating invoice.');
		}
		$this->db->trans_commit();

		log_pos_notification(array(
			'store_id' => $store_id,
			'category' => 'amendment',
			'title'    => 'Invoice #' . $sale->sales_code . ' Amended / Updated',
			'message'  => ($return_id > 0 ? 'Return & amendment processed' : 'Invoice updated via POS') . ' on #' . $sale->sales_code,
			'link_url' => 'sales/invoice/' . (int)$sales_id,
			'icon'     => 'fa-pencil-square-o',
			'color'    => 'yellow',
			'ref_type' => 'db_sales_amendment',
			'ref_id'   => (int)$sales_id,
		));

		return array(
			'ok'         => true,
			'sales_id'   => $sales_id,
			'sales_code' => $sale->sales_code,
			'return_id'  => $return_id,
			'message'    => 'Invoice #' . $sale->sales_code . ' updated successfully!',
		);
	}

	/**
	 * Collect standalone previous due payment from POS without requiring any item purchase or return.
	 */
	public function collect_customer_due(){
		$customer_id  = (int)$this->input->post('customer_id');
		$amount       = round((float)($this->input->post('amount') ?: 0), 2);
		$payment_type = $this->xss_html_filter(trim((string)$this->input->post('payment_type')));
		$account_id   = (int)$this->input->post('account_id');
		$payment_note = $this->xss_html_filter(trim((string)$this->input->post('payment_note')));
		$raw_date     = trim((string)$this->input->post('payment_date'));
		$pay_date     = !empty($raw_date) ? system_fromatted_date($raw_date) : date('Y-m-d');
		if(empty($pay_date) || $pay_date == '1970-01-01'){ $pay_date = date('Y-m-d'); }
		if(empty($payment_type)){ $payment_type = 'Cash'; }

		if($customer_id <= 1){
			return array('ok' => false, 'message' => 'Please select a valid customer first.');
		}
		$cust = get_customer_details($customer_id);
		if(empty($cust) || (int)$cust->delete_bit === 1){
			return array('ok' => false, 'message' => 'Walk-in customer cannot have previous due payments.');
		}
		if($amount <= 0){
			return array('ok' => false, 'message' => 'Enter a valid payment amount greater than 0.');
		}

		$this->load->model('sales_model');
		$live_due = round((float)$this->sales_model->get_customer_live_due($customer_id), 2);
		if($amount > $live_due + 0.01){
			return array('ok' => false, 'message' => 'Payment (' . store_number_format($amount, false) . ') exceeds live customer due (' . store_number_format($live_due, false) . ').');
		}

		$CUR_DATE     = date('Y-m-d');
		$CUR_TIME     = date('h:i:s a');
		$CUR_USERNAME = $this->session->userdata('inv_username');
		$SYSTEM_IP    = $_SERVER['REMOTE_ADDR'];
		$SYSTEM_NAME  = gethostbyaddr($_SERVER['REMOTE_ADDR']);

		$this->db->trans_begin();
		$alloc = $this->sales_model->allocate_customer_due_payment(array(
			'customer_id'  => $customer_id,
			'amount'       => $amount,
			'payment_date' => $pay_date,
			'payment_type' => $payment_type,
			'account_id'   => ($account_id > 0) ? $account_id : null,
			'payment_note' => !empty($payment_note) ? $payment_note : 'Previous due deposit via POS',
			'created_date' => $CUR_DATE,
			'created_time' => $CUR_TIME,
			'created_by'   => $CUR_USERNAME,
			'system_ip'    => $SYSTEM_IP,
			'system_name'  => $SYSTEM_NAME,
		));

		if(empty($alloc['ok'])){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => !empty($alloc['error']) ? $alloc['error'] : 'Failed to collect due payment.');
		}

		$last_sp = $this->db->select('sales_id')
		                    ->where('customer_id', $customer_id)
		                    ->where('sales_id IS NOT NULL', null, false)
		                    ->order_by('id DESC')
		                    ->limit(1)
		                    ->get('db_salespayments')->row();
		$receipt_sales_id = $last_sp ? (int)$last_sp->sales_id : 0;
		if($receipt_sales_id > 0){
			$this->db->where('id', $receipt_sales_id)->update('db_sales', array('updated_date' => $CUR_DATE));
		}

		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => 'Database error while saving payment.');
		}
		$this->db->trans_commit();

		$new_due = round((float)$this->sales_model->get_customer_live_due($customer_id), 2);
		$cust_fresh = get_customer_details($customer_id);
		return array(
			'ok'               => true,
			'allocated'        => (float)$alloc['allocated'],
			'summary'          => (string)$alloc['summary'],
			'new_due'          => store_number_format($new_due, false),
			'tot_advance'      => $cust_fresh ? (float)$cust_fresh->tot_advance : 0,
			'receipt_sales_id' => $receipt_sales_id,
			'message'          => 'Collected ' . store_number_format((float)$alloc['allocated'], false) . ' from ' . $cust->customer_name . ($alloc['summary'] ? ' (' . $alloc['summary'] . ')' : ''),
		);
	}

	/**
	 * Pay back unpaid Pay-Later return credits owed by the shop to customer (FIFO across db_salesreturn).
	 */
	public function pay_customer_refund(){
		$store_id     = get_current_store_id();
		$customer_id  = (int)$this->input->post('customer_id');
		$sales_id     = (int)$this->input->post('sales_id');
		$amount       = round((float)($this->input->post('amount') ?: 0), 2);
		$payment_type = $this->xss_html_filter(trim((string)$this->input->post('payment_type')));
		$account_id   = (int)$this->input->post('account_id');
		$payment_note = $this->xss_html_filter(trim((string)$this->input->post('payment_note')));
		$raw_date     = trim((string)$this->input->post('payment_date'));
		$pay_date     = !empty($raw_date) ? system_fromatted_date($raw_date) : date('Y-m-d');
		if(empty($pay_date) || $pay_date == '1970-01-01'){ $pay_date = date('Y-m-d'); }
		if(empty($payment_type)){ $payment_type = 'Cash'; }

		if($customer_id <= 0 && $sales_id > 0){
			$customer_id = (int)$this->db->select('customer_id')->where('id', $sales_id)->where('store_id', $store_id)->get('db_sales')->row('customer_id');
		}
		if($customer_id <= 0){
			return array('ok' => false, 'message' => 'Please select a customer or invoice first.');
		}
		if($amount <= 0){
			return array('ok' => false, 'message' => 'Enter a valid refund amount greater than 0.');
		}

		$cust = get_customer_details($customer_id);
		if(!$cust){
			return array('ok' => false, 'message' => 'Customer not found.');
		}

		// If Walk-in, restrict to loaded sales_id so unrelated Walk-in bills are never touched
		if((int)$cust->delete_bit === 1 && $sales_id <= 0){
			return array('ok' => false, 'message' => 'Select the specific Walk-in Invoice # to settle its return refund.');
		}

		$where_extra = ((int)$cust->delete_bit === 1 || $sales_id > 0) ? ($sales_id > 0 ? " AND sr.sales_id = " . (int)$sales_id : "") : "";
		$unpaid_rets = $this->db->query("
			SELECT sr.id, sr.sales_id, sr.return_code, sr.grand_total, sr.paid_amount
			FROM db_salesreturn sr
			WHERE sr.store_id = ? AND sr.customer_id = ?
			  AND (COALESCE(sr.grand_total,0) - COALESCE(sr.paid_amount,0)) > 0.001
			  {$where_extra}
			ORDER BY sr.return_date ASC, sr.id ASC
		", array($store_id, $customer_id))->result();

		if(empty($unpaid_rets)){
			return array('ok' => false, 'message' => 'No unpaid return refund credit found.');
		}

		$tot_owed = 0.0;
		foreach($unpaid_rets as $ur){
			$tot_owed += max(0.0, (float)$ur->grand_total - (float)$ur->paid_amount);
		}
		$tot_owed = round($tot_owed, 2);
		if($amount > $tot_owed + 0.01){
			return array('ok' => false, 'message' => 'Refund amount (' . store_number_format($amount, false) . ') exceeds pending return credit (' . store_number_format($tot_owed, false) . ').');
		}

		$CUR_DATE     = date('Y-m-d');
		$CUR_TIME     = date('h:i:s a');
		$CUR_USERNAME = $this->session->userdata('inv_username');
		$SYSTEM_IP    = $_SERVER['REMOTE_ADDR'];
		$SYSTEM_NAME  = gethostbyaddr($_SERVER['REMOTE_ADDR']);

		$this->load->model('sales_return_model');
		$this->load->model('sales_model');
		$this->db->trans_begin();

		$rem = $amount;
		$paid_sum = 0.0;
		$summary_codes = array();
		$touched_sales = array();
		$first_sales_id = 0;

		foreach($unpaid_rets as $ur){
			if($rem <= 0.001){ break; }
			$due_here = max(0.0, round((float)$ur->grand_total - (float)$ur->paid_amount, 2));
			if($due_here <= 0){ continue; }
			$pay_here = min($rem, $due_here);

			$pay_code = get_init_code('sales_return_payment');
			$spr_entry = array(
				'payment_code' => $pay_code,
				'count_id'     => get_count_id('db_salespaymentsreturn'),
				'store_id'     => $store_id,
				'sales_id'     => $ur->sales_id,
				'return_id'    => $ur->id,
				'payment_date' => $pay_date,
				'payment_type' => $payment_type,
				'payment'      => $pay_here,
				'payment_note' => !empty($payment_note) ? $payment_note : 'Pay-Later return refund settled via POS',
				'created_date' => $CUR_DATE,
				'created_time' => $CUR_TIME,
				'created_by'   => $CUR_USERNAME,
				'system_ip'    => $SYSTEM_IP,
				'system_name'  => $SYSTEM_NAME,
				'status'       => 1,
				'account_id'   => ($account_id > 0) ? $account_id : null,
				'customer_id'  => $customer_id,
			);
			$this->db->insert('db_salespaymentsreturn', $spr_entry);
			$spr_id = (int)$this->db->insert_id();
			if($spr_id <= 0){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Failed to save return payment.');
			}
			if($account_id > 0){
				insert_account_transaction(array(
					'transaction_type'   => 'SALES PAYMENT RETURN',
					'reference_table_id' => $spr_id,
					'debit_account_id'   => $account_id,
					'credit_account_id'  => null,
					'debit_amt'          => $pay_here,
					'credit_amt'         => 0,
					'process'            => 'SAVE',
					'note'               => !empty($payment_note) ? $payment_note : ('Refund ' . $ur->return_code),
					'transaction_date'   => $pay_date,
					'payment_code'       => $pay_code,
					'customer_id'        => $customer_id,
					'supplier_id'        => null,
				));
			}

			$this->sales_return_model->update_sales_payment_status_by_sales_id($ur->id, $customer_id);
			if(!empty($ur->sales_id)){
				$sid = (int)$ur->sales_id;
				if($first_sales_id <= 0){ $first_sales_id = $sid; }
				$touched_sales[$sid] = true;
				$this->db->where('id', $sid)->update('db_sales', array('updated_date' => $CUR_DATE));
				$this->sales_model->update_sales_payment_status($sid, $customer_id);
			}
			$summary_codes[] = $ur->return_code . ': ' . store_number_format($pay_here, false);
			$paid_sum += $pay_here;
			$rem -= $pay_here;
		}

		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => 'Database error while paying refund.');
		}
		$this->db->trans_commit();

		$new_due = ((int)$cust->delete_bit === 1) ? 0.0 : round((float)$this->sales_model->get_customer_live_due($customer_id), 2);
		$new_ref_credit = ((int)$cust->delete_bit === 1)
			? ($sales_id > 0 ? (float)$this->db->query("SELECT COALESCE(SUM(GREATEST(0, COALESCE(grand_total,0)-COALESCE(paid_amount,0))),0) AS rc FROM db_salesreturn WHERE store_id=? AND sales_id=?", array($store_id, $sales_id))->row()->rc : 0.0)
			: (float)$this->db->query("SELECT COALESCE(SUM(GREATEST(0, COALESCE(grand_total,0)-COALESCE(paid_amount,0))),0) AS rc FROM db_salesreturn WHERE store_id=? AND customer_id=?", array($store_id, $customer_id))->row()->rc;

		return array(
			'ok'               => true,
			'paid'             => round($paid_sum, 2),
			'new_due'          => store_number_format($new_due, false),
			'refund_credit'    => store_number_format($new_ref_credit, false),
			'refund_credit_raw'=> round($new_ref_credit, 2),
			'receipt_sales_id' => $first_sales_id > 0 ? $first_sales_id : $sales_id,
			'message'          => 'Paid refund ' . store_number_format($paid_sum, false) . ' to ' . $cust->customer_name . (!empty($summary_codes) ? ' (' . implode(', ', $summary_codes) . ')' : ''),
		);
	}

	/**
	 * Fetch all invoices + prev/next navigation + active invoice full ledger for Customer Invoices Viewer tab.
	 */
	public function get_customer_invoices_viewer_data($customer_id = 0, $sales_id = 0){
		$store_id = get_current_store_id();
		$customer_id = (int)$customer_id;
		$sales_id    = (int)$sales_id;

		if($sales_id > 0){
			$s_chk = $this->db->select('id, customer_id')
			                  ->where('id', $sales_id)
			                  ->where('store_id', $store_id)
			                  ->get('db_sales')->row();
			if($s_chk){
				if($customer_id <= 0){
					$customer_id = (int)$s_chk->customer_id;
				}
			} else {
				$sales_id = 0;
			}
		}

		if($customer_id <= 0){
			return array('ok' => false, 'message' => 'Customer or Invoice not specified.');
		}

		$cust = $this->db->select('*')->where('id', $customer_id)->where('store_id', $store_id)->get('db_customers')->row();
		if(!$cust){
			return array('ok' => false, 'message' => 'Customer not found in current store.');
		}

		$is_walk_in = ((int)$cust->delete_bit === 1);
		$limit_sql  = $is_walk_in ? " LIMIT 30" : "";

		$invoices = $this->db->query("
			SELECT s.id, s.sales_code, s.sales_date, s.updated_date, s.grand_total, s.paid_amount,
			       s.payment_status, s.return_bit, s.sales_note,
			       COALESCE((SELECT SUM(sr.grand_total) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ret_total,
			       COALESCE((SELECT SUM(sr.paid_amount) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ret_paid
			FROM db_sales s
			WHERE s.store_id = ? AND s.customer_id = ? AND s.sales_status = 'Final'
			ORDER BY s.sales_date DESC, s.id DESC
			{$limit_sql}
		", array($store_id, $customer_id))->result();

		if($is_walk_in && $sales_id > 0){
			$found_in_list = false;
			foreach($invoices as $inv){ if((int)$inv->id === $sales_id){ $found_in_list = true; break; } }
			if(!$found_in_list){
				$extra = $this->db->query("
					SELECT s.id, s.sales_code, s.sales_date, s.updated_date, s.grand_total, s.paid_amount,
					       s.payment_status, s.return_bit, s.sales_note,
					       COALESCE((SELECT SUM(sr.grand_total) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ret_total,
					       COALESCE((SELECT SUM(sr.paid_amount) FROM db_salesreturn sr WHERE sr.sales_id = s.id), 0) AS ret_paid
					FROM db_sales s
					WHERE s.id = ? AND s.store_id = ?
				", array($sales_id, $store_id))->row();
				if($extra){ array_unshift($invoices, $extra); }
			}
		}

		$active_idx = -1;
		if(!empty($invoices)){
			if($sales_id > 0){
				foreach($invoices as $idx => $inv){
					if((int)$inv->id === $sales_id){
						$active_idx = $idx;
						break;
					}
				}
			}
			if($active_idx < 0){
				$active_idx = 0;
				$sales_id = (int)$invoices[0]->id;
			}
		}

		// Note: invoices ordered DESC (0 = newest). Previous (Older) = idx+1, Next (Newer) = idx-1.
		$prev_invoice = ($active_idx >= 0 && ($active_idx + 1) < count($invoices)) ? $invoices[$active_idx + 1] : null;
		$next_invoice = ($active_idx > 0) ? $invoices[$active_idx - 1] : null;

		$this->load->model('sales_model');
		$live_due = $is_walk_in ? 0.0 : round((float)$this->sales_model->get_customer_live_due($customer_id), 2);

		$active_detail = null;
		if($sales_id > 0){
			$active_sale = $this->db->select('*')->where('id', $sales_id)->get('db_sales')->row();
			$active_items = $this->db->query("
				SELECT si.*, i.item_name, i.item_code, i.hsn, t.tax_name, t.tax AS tax_per
				FROM db_salesitems si
				JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE si.sales_id = ?
				ORDER BY si.id ASC
			", array($sales_id))->result();
			$active_payments = $this->db->query("
				SELECT sp.*, a.account_name
				FROM db_salespayments sp
				LEFT JOIN ac_accounts a ON a.id = sp.account_id
				WHERE sp.sales_id = ? AND sp.payment <> 0
				ORDER BY sp.payment_date ASC, sp.id ASC
			", array($sales_id))->result();
			$active_returns = $this->db->query("
				SELECT sr.*,
				       COALESCE((SELECT GROUP_CONCAT(DISTINCT spr.payment_date ORDER BY spr.payment_date SEPARATOR ', ') FROM db_salespaymentsreturn spr WHERE spr.return_id = sr.id), '') AS refund_dates
				FROM db_salesreturn sr
				WHERE sr.sales_id = ?
				ORDER BY sr.return_date ASC, sr.id ASC
			", array($sales_id))->result();
			$item_ret_rows = $this->db->query("
				SELECT sir.item_id, SUM(sir.return_qty) AS ret_qty,
				       GROUP_CONCAT(DISTINCT CONCAT(DATE_FORMAT(sr.return_date, '%d-%m-%Y'), ' (-', TRIM(TRAILING '.00' FROM TRIM(TRAILING '0' FROM sir.return_qty)), CASE WHEN COALESCE(sir.description,'') <> '' THEN CONCAT(': ', sir.description) ELSE '' END, ')') ORDER BY sr.return_date SEPARATOR '; ') AS ret_events
				FROM db_salesitemsreturn sir
				JOIN db_salesreturn sr ON sr.id = sir.return_id
				WHERE sr.sales_id = ?
				GROUP BY sir.item_id
			", array($sales_id))->result();
			$ret_by_item = array();
			foreach($item_ret_rows as $irr){
				$ret_by_item[(int)$irr->item_id] = $irr;
			}
			$ret_summary = get_sales_return_summary_for_sale($sales_id);
			$ledger_sum  = get_invoice_customer_ledger_summary($sales_id);
			$active_detail = array(
				'sale'        => $active_sale,
				'items'       => $active_items,
				'payments'    => $active_payments,
				'returns'     => $active_returns,
				'ret_by_item' => $ret_by_item,
				'ret_summary' => $ret_summary,
				'ledger_sum'  => $ledger_sum,
			);
		}

		$store = $this->db->select('*')->where('id', $store_id)->get('db_store')->row();

		return array(
			'ok'            => true,
			'store'         => $store,
			'customer'      => $cust,
			'is_walk_in'    => $is_walk_in,
			'live_due'      => $live_due,
			'invoices'      => $invoices,
			'active_idx'    => $active_idx,
			'active_id'     => $sales_id,
			'prev_invoice'  => $prev_invoice,
			'next_invoice'  => $next_invoice,
			'active_detail' => $active_detail,
		);
	}

	private function _record_external_sale_row($params){
		$cust_id = isset($params['customer_id']) ? (int)$params['customer_id'] : 0;
		$cust_row = ($cust_id > 0) ? $this->db->select('customer_name')->where('id', $cust_id)->get('db_customers')->row() : null;
		$cust_name = $cust_row ? $cust_row->customer_name : 'Walk-in customer';

		$entry = array(
			'store_id'            => (int)$params['store_id'],
			'warehouse_id'        => isset($params['warehouse_id']) ? (int)$params['warehouse_id'] : null,
			'segment_id'          => isset($params['segment_id']) ? (int)$params['segment_id'] : 3,
			'sales_id'            => (int)$params['sales_id'],
			'sales_code'          => (string)$params['sales_code'],
			'sales_date'          => (string)$params['sales_date'],
			'customer_id'         => $cust_id > 0 ? $cust_id : null,
			'customer_name'       => $cust_name,
			'item_id'             => (int)$params['item_id'],
			'item_name'           => (string)$params['item_name'],
			'item_code'           => (string)$params['item_code'],
			'qty'                 => (float)$params['qty'],
			'unit_sale_price'     => (float)$params['unit_sale_price'],
			'total_sale_amount'   => (float)$params['total_sale_amount'],
			'unit_external_cost'  => isset($params['unit_external_cost']) ? $params['unit_external_cost'] : null,
			'total_external_cost' => isset($params['total_external_cost']) ? $params['total_external_cost'] : null,
			'external_source'     => isset($params['external_source']) ? $params['external_source'] : null,
			'payment_status'      => 'Unpaid',
			'payment_mode'        => 'Due Sale',
			'created_by'          => (string)$params['created_by'],
			'created_date'        => (string)$params['created_date'],
			'created_time'        => (string)$params['created_time'],
		);
		$this->db->insert('db_external_sales', $entry);
	}

	private function _sync_external_sales_payment_info($sales_id){
		$sales_id = (int)$sales_id;
		if($sales_id <= 0){ return; }
		$cnt = $this->db->where('sales_id', $sales_id)->count_all_results('db_external_sales');
		if($cnt <= 0){ return; }

		$sale = $this->db->select('payment_status, paid_amount')->where('id', $sales_id)->get('db_sales')->row();
		if(!$sale){ return; }

		$pay_rows = $this->db->select('payment_type')->where('sales_id', $sales_id)->where('payment >', 0)->group_by('payment_type')->get('db_salespayments')->result();
		$modes = array();
		foreach($pay_rows as $pr){
			if(!empty($pr->payment_type)){
				$modes[] = $pr->payment_type;
			}
		}
		if(empty($modes)){
			$payment_mode = ((float)$sale->paid_amount <= 0) ? 'Due Sale' : 'Paid';
		} elseif($sale->payment_status === 'Partial'){
			$payment_mode = implode(' + ', $modes) . ' + Due';
		} else {
			$payment_mode = implode(' + ', $modes);
		}

		$this->db->where('sales_id', $sales_id)->update('db_external_sales', array(
			'payment_status' => $sale->payment_status ?: 'Unpaid',
			'payment_mode'   => $payment_mode,
		));
	}
}
