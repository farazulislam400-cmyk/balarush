<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sales_return_model extends CI_Model {
	//Datatable start
	var $table = 'db_salesreturn as a';
	var $column_order = array( 
								'a.id',
								'a.return_date',
								'c.sales_code',
								'a.return_code',
								'a.return_status',
								'a.reference_no',
								'b.customer_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.pos',
								'a.store_id'
								); //set column field database for datatable orderable
	var $column_search = array( 
								'a.id',
								'a.return_date',
								'c.sales_code',
								'a.return_code',
								'a.return_status',
								'a.reference_no',
								'b.customer_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.pos',
								'a.store_id'
								); //set column field database for datatable searchable 
	var $order = array('a.id' => 'desc'); // default order  

	public function __construct()
	{
		parent::__construct();
		$CI =& get_instance();
	}

	private function _get_segment_id(){
		$seg = $this->input->post('segment_id');
		if(empty($seg)){ $seg = $this->input->get('segment_id'); }
		if(empty($seg) && !empty($_SERVER['HTTP_REFERER'])){
			$parts = parse_url($_SERVER['HTTP_REFERER']);
			if(!empty($parts['query'])){
				parse_str($parts['query'], $qp);
				if(!empty($qp['segment_id'])){ $seg = $qp['segment_id']; }
			}
		}
		return (int)$seg;
	}

	private function _apply_segment_filter(){
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("(c.segment_id = $seg_id OR EXISTS (SELECT 1 FROM db_salesitemsreturn sri JOIN db_items seg_i ON seg_i.id = sri.item_id WHERE sri.return_id = a.id AND COALESCE(seg_i.segment_id, 3) = $seg_id))");
		}
	}

	private function _get_datatables_query()
	{
		
		$this->db->select($this->column_order);
		$this->db->select('a.sales_id');
		$this->db->from($this->table);
		$this->db->join('db_customers as b','b.id=a.customer_id','left');
		$this->db->join('db_sales as c','c.id=a.sales_id','left');

		$this->_apply_segment_filter();

		/*If warehouse selected*/
		$warehouse_id = $this->input->post('warehouse_id');
		if(!empty($warehouse_id)){
			$this->db->join('db_warehouse as w','w.id='.$warehouse_id,'left');
			$this->db->where('a.warehouse_id',$warehouse_id);
		}

		if(!is_admin()){
	      	if($this->session->userdata('role_id')!='2'){
	      		if(!permissions('show_all_users_sales_return_invoices')){
	      			$this->db->where("upper(a.created_by)",strtoupper($this->session->userdata('inv_username')));
	      		}
	      	}
	      }

		/*if(!is_admin()){*/
	      $this->db->where("a.store_id",get_current_store_id());
	    /*}*/

		$i = 0;
	
		foreach ($this->column_search as $item) // loop column 
		{
			if($_POST['search']['value']) // if datatable send POST for search
			{
				
				

				if($i===0) // first loop
				{
					$this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.

					$this->db->like($item, $_POST['search']['value']);

				}
				else
				{
					$this->db->or_like($item, $_POST['search']['value']);
				}

				


				if(count($this->column_search) - 1 == $i) //last loop
					$this->db->group_end(); //close bracket
			}
			$i++;
		}
		
		if(isset($_POST['order'])) // here order processing
		{
			$this->db->order_by($this->column_order[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
		} 
		else if(isset($this->order))
		{
			$order = $this->order;
			$this->db->order_by(key($order), $order[key($order)]);
		}
	}

	function get_datatables()
	{
		$this->_get_datatables_query();
		if($_POST['length'] != -1)
		$this->db->limit($_POST['length'], $_POST['start']);
		$query = $this->db->get();
		return $query->result();
	}

	function count_filtered()
	{
		$this->_get_datatables_query();
		$query = $this->db->get();
		return $query->num_rows();
	}

	public function count_all()
	{
		$this->db->from($this->table);
		$this->db->join('db_sales as c','c.id=a.sales_id','left');
		$this->db->where("a.store_id",get_current_store_id());
		$this->_apply_segment_filter();
		return $this->db->count_all_results();
	}
	//Datatable end

	public function xss_html_filter($input){
		return $this->security->xss_clean(html_escape($input));
	}

	//Save Sales
	public function verify_save_and_update(){
		//Filtering XSS and html escape from user inputs 
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
		//echo "<pre>";print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();
		
		//varify max sales usage of the package subscription
		validate_package_offers('max_invoices','db_salesreturn');
		//END

		$this->db->trans_begin();
		$return_date=system_fromatted_date($return_date);

		if($other_charges_input=='' || $other_charges_input==0){$other_charges_input=null;}
	    if($other_charges_tax_id=='' || $other_charges_tax_id==0){$other_charges_tax_id=null;}
	    if($other_charges_amt=='' || $other_charges_amt==0){$other_charges_amt=null;}
	    if($discount_to_all_input=='' || $discount_to_all_input==0){$discount_to_all_input=null;}
	    if($tot_discount_to_all_amt=='' || $tot_discount_to_all_amt==0){$tot_discount_to_all_amt=null;}
	    if($tot_round_off_amt=='' || $tot_round_off_amt==0){$tot_round_off_amt=null;}
	    $sales_id = (isset($sales_id)&&!empty($sales_id)) ? $sales_id : null;

	    //If you are editing the return products.
	    if(isset($return_id) && !empty($return_id)){
			//$previous_return=$this->db->query("select item_id,return_qty from db_salesitemsreturn where return_id=".$return_id);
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
	    
	    $sales_entry_init = array(
		    				'coupon_id' 				=> $customer_coupon_id,
		    				'coupon_amt' 				=> $coupon_discount_amt,
	    					);



		$prev_item_ids = array();

	    if($command=='save' || $command=='create'){//Create sales code unique if first time entry

		    
			$this->db->query("ALTER TABLE db_salesreturn AUTO_INCREMENT = 1");
			
		    $sales_entry = array(
		    				'sales_id' 		=> $sales_id,
		    				'count_id' 					=> get_count_id('db_salesreturn'),
		    				'return_code' 				=> get_init_code('sales_return'), 
		    				'reference_no' 				=> $reference_no, 
		    				'return_date' 				=> $return_date,
		    				'return_status' 			=> $return_status,
		    				'customer_id' 				=> $customer_id,
		    				/*'warehouse_id' 				=> $warehouse_id,*/
		    				/*Other Charges*/
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_tax_id' 		=> $other_charges_tax_id,
		    				'other_charges_amt' 		=> $other_charges_amt,
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_to_all_input,
		    				'discount_to_all_type' 		=> $discount_to_all_type,
		    				'tot_discount_to_all_amt' 	=> $tot_discount_to_all_amt,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_subtotal_amt,
		    				'round_off' 				=> $tot_round_off_amt,
		    				'grand_total' 				=> $tot_total_amt,
		    				'return_note' 				=> $return_note,
		    				/*System Info*/
		    				'created_date' 				=> $CUR_DATE,
		    				'created_time' 				=> $CUR_TIME,
		    				'created_by' 				=> $CUR_USERNAME,
		    				'system_ip' 				=> $SYSTEM_IP,
		    				'system_name' 				=> $SYSTEM_NAME,
		    				'status' 					=> 1,
		    			);
		    $sales_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  
		    $sales_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();	
			$q1 = $this->db->insert('db_salesreturn', array_merge($sales_entry,$sales_entry_init));

			$return_id = $this->db->insert_id();
		}
		else if($command=='update'){	
			$sales_entry = array(
							'sales_id' 		=> $sales_id,
		    				'reference_no' 				=> $reference_no, 
		    				'return_date' 			=> $return_date,
		    				'return_status' 			=> $return_status,
		    				'customer_id' 				=> $customer_id,
		    				/*'warehouse_id' 				=> $warehouse_id,*/
		    				/*Other Charges*/
		    				'other_charges_input' 		=> $other_charges_input,
		    				'other_charges_tax_id' 		=> $other_charges_tax_id,
		    				'other_charges_amt' 		=> $other_charges_amt,
		    				/*Discount*/
		    				'discount_to_all_input' 	=> $discount_to_all_input,
		    				'discount_to_all_type' 		=> $discount_to_all_type,
		    				'tot_discount_to_all_amt' 	=> $tot_discount_to_all_amt,
		    				/*Subtotal & Total */
		    				'subtotal' 					=> $tot_subtotal_amt,
		    				'round_off' 				=> $tot_round_off_amt,
		    				'grand_total' 				=> $tot_total_amt,
		    				'return_note' 			=> $return_note,
		    			);
			$sales_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
			$sales_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();
			$q1 = $this->db->where('id',$return_id)->update('db_salesreturn', array_merge($sales_entry,$sales_entry_init));

			##############################################START
			//FIND THE PREVIOUSE ITEM LIST ID'S
			$prev_item_ids = $this->db->select("item_id")->from("db_salesitemsreturn")->where("return_id",$return_id)->get()->result_array();
			##############################################END

			$q11=$this->db->query("delete from db_salesitemsreturn where return_id='$return_id'");
			if(!$q11){
				return "failed";
			}
		}
		//end

		/*if(isset($return_id) && isset($previous_return)){
			foreach ($previous_return->result() as $row){
					if(!empty($sales_id)){
			         $this->adjust_sales_item($sales_id,$row->item_id,$row->return_qty,'add_qty_in_update_mode');
					}
			}
		}*/

		//Import post data from form
		$saved_items = 0;
		$prev_returned_map = (!empty($sales_id)) ? $this->_get_already_returned_map($sales_id, ($command=='update' ? (int)$return_id : 0)) : array();
		$sold_qty_map = array();
		if(!empty($sales_id)){
			$sq_rows = $this->db->select("item_id, COALESCE(SUM(sales_qty),0) AS sq")
				->from("db_salesitems")->where("sales_id", (int)$sales_id)->group_by("item_id")->get()->result();
			foreach($sq_rows as $sqr){ $sold_qty_map[(int)$sqr->item_id] = (float)$sqr->sq; }
		}

		for($i=1;$i<=$rowcount;$i++){
		
			if(isset($_REQUEST['tr_item_id_'.$i]) && !empty($_REQUEST['tr_item_id_'.$i])){

				$item_id 			=(int)$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
				$return_qty			=(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_3']));
				if($return_qty <= 0){
					continue;
				}
				$item_details = get_item_details($item_id);
				if(!empty($sales_id)){
					$sold_q = isset($sold_qty_map[$item_id]) ? $sold_qty_map[$item_id] : 0.0;
					$prev_q = isset($prev_returned_map[$item_id]) ? $prev_returned_map[$item_id] : 0.0;
					$max_ret = max(0.0, $sold_q - $prev_q);
					if($return_qty > ($max_ret + 0.0001)){
						$this->db->trans_rollback();
						return "Return qty for " . $item_details->item_name . " exceeds remaining returnable qty (" . format_qty($max_ret) . ")!";
					}
				}
				$saved_items++;
				$price_per_unit 	=(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_4']));
				$tax_id 			=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_15']));
				$tax_amt 			=(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_11']));
				$unit_total_cost	=(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_10']));
				$total_cost			=(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_9']));
				$unit_tax			=(float)$this->xss_html_filter(trim($_REQUEST['tr_tax_value_'.$i]));
				$description		=$this->xss_html_filter(trim($_REQUEST['description_'.$i]));

				$tax_type			=$this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));
				$discount_type 		=$this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
				$discount_input 	=(float)$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
				$discount_amt	    =(float)$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_8']));//Amount
				
				$discount_amt_per_unit = $discount_amt/$return_qty;
				if($tax_type=='Exclusive'){
					$single_unit_total_cost = $price_per_unit + ($unit_tax * $price_per_unit / 100);
				}
				else{//Inclusive
					$single_unit_total_cost =$price_per_unit;
				}
				$single_unit_total_cost -=$discount_amt_per_unit;


				
				

				if($tax_id=='' || $tax_id==0){$tax_id=null;}
				if($tax_amt=='' || $tax_amt==0){$tax_amt=null;}
				if($discount_input=='' || $discount_input==0){$discount_input=null;}
				//if($unit_total_cost=='' || $unit_total_cost==0){$unit_total_cost=null;}
				if($total_cost=='' || $total_cost==0){$total_cost=null;}
				
				$item_details = get_item_details($item_id);
				$purchase_price = $item_details->price;

			
				$salesitems_entry = array(
		    				'sales_id' 			=> $sales_id,
		    				'return_id' 		=> $return_id, 
		    				'return_status'		=> $return_status, 
		    				'item_id' 			=> $item_id, 
		    				'description' 		=> $description, 
		    				'return_qty' 		=> $return_qty,
		    				'price_per_unit' 	=> $price_per_unit,
		    				'tax_id' 			=> $tax_id,
		    				'tax_amt' 			=> $tax_amt,
		    				'tax_type' 			=> $tax_type,
		    				'discount_input' 	=> $discount_input,
		    				'discount_amt' 		=> $discount_amt,
		    				'discount_type' 	=> $discount_type,
		    				'unit_total_cost' 	=> $single_unit_total_cost,
		    				'total_cost' 		=> $total_cost,
		    				'purchase_price' 	=> $purchase_price,
		    				'status'	 		=> 1,


		    			);
				$salesitems_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
				$q2 = $this->db->insert('db_salesitemsreturn', $salesitems_entry);
				
				/*Find the Item Exist in sales entry or not*/
				//$this->adjust_sales_item($sales_id,$item_id,$return_qty,$command);

				//UPDATE itemS QUANTITY IN itemS TABLE
				$this->load->model('pos_model');				
				$q6=$this->pos_model->update_items_quantity($item_id);
				if(!$q6){
					$this->db->trans_rollback();
					return "failed";
				}
				
			}
		
		}//for end

		if($saved_items === 0){
			$this->db->trans_rollback();
			return "Please enter Return Quantity greater than 0 for at least one item!";
		}

		if($command != 'update' && isset($refund_mode) && $refund_mode === 'keep_credit'){
			$amount = 0;
		}
		if($amount=='' || $amount==0){$amount=null;}
		if($amount>0 && !empty($payment_type)){

			if($amount>$tot_total_amt){
				$this->db->trans_rollback();
				return "Payble amount should not be exceeds Invoice Amount!!";
			}

			/**
			 * @update
			 * Verifieng previous and current payment total with invoice amount
			*/
			if($command=='update'){
				$tot_payment = $this->db->select('coalesce(sum(payment),0) as payment')->where('return_id',$return_id)->get('db_salespaymentsreturn')->row()->payment;
				if(($tot_payment+$amount)>$tot_total_amt){
					$this->db->trans_rollback();
					return "Payble amount should not be exceeds Invoice Amount!!\nPlease check previous payments as well.";
				}
			}

			
			$payment_code=get_init_code('sales_return_payment');
			$salespayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_salespaymentsreturn'),
					'sales_id' 			=> $sales_id,
					'return_id' 		=> $return_id, 
					'payment_date'		=> $return_date,//Current Payment with sales entry
					'payment_type' 		=> $payment_type,
					'payment' 			=> $amount,
					'payment_note' 		=> $payment_note,
					'created_date' 		=> $CUR_DATE,
    				'created_time' 		=> $CUR_TIME,
    				'created_by' 		=> $CUR_USERNAME,
    				'system_ip' 		=> $SYSTEM_IP,
    				'system_name' 		=> $SYSTEM_NAME,
    				'status' 			=> 1,
    				'account_id' 		=> (empty($account_id)) ? null : $account_id,
    				'customer_id' 		=> $customer_id,
				);
			$salespayments_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
			$q3 = $this->db->insert('db_salespaymentsreturn', $salespayments_entry);
			//echo $account_id;exit;
			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'SALES PAYMENT RETURN',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $return_date,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> $customer_id,
															'supplier_id'  			=> null,
													));
				if(!$insert_bit){
					$this->db->trans_rollback();
					return "failed";
				}
			}
			//end
			

		}
		

		if(isset($sales_id) && !empty($sales_id)){
			$this->db->set('return_bit',1)->where('id',$sales_id)->update('db_sales');
		}

		$q10=$this->update_sales_payment_status($return_id,$customer_id);
		if($q10!=1){
			return "failed";
		}

		$sms_info='';
		if(isset($send_sms) && $customer_id!=1){
			if(send_sms_using_template($return_id,2)==true){
				$sms_info = 'SMS Has been Sent!';
			}else{
				$sms_info = 'Failed to Send SMS';
			}
		}

		##############################################START
		//FIND THE PREVIOUSE ITEM LIST ID'S
		$curr_item_ids = $this->db->select("item_id")->from("db_salesitemsreturn")->where("return_id",$return_id)->get()->result_array();
		$two_array = array_merge($prev_item_ids,$curr_item_ids);

		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($two_array);
		if(!$q7){
			return "failed";
		}
		##############################################END

		$this->db->trans_commit();
		$msg = !empty($sales_id)
			? 'Success!! Sales Invoice Updated with Return Entry! ' . $sms_info
			: 'Success!! Record Saved Successfully! ' . $sms_info;
		$this->session->set_flashdata('success', $msg);
		return "success<<<###>>>$return_id<<<###>>>" . (int)$sales_id;
		
	}//verify_save_and_update() function end



	function update_sales_payment_status_by_sales_id($return_id,$customer_id){
	//UPDATE PRODUCTS QUANTITY IN PRODUCTS TABLE
		
		$q8=$this->db->query("select COALESCE(SUM(payment),0) as payment from db_salespaymentsreturn where return_id='$return_id'");
		$sum_of_payments=$q8->row()->payment;

		$q9=$this->db->query("select coalesce(sum(grand_total),0) as total from db_salesreturn where id='$return_id'");
		$payble_total=$q9->row()->total;
		
		$pending_amt=$payble_total-$sum_of_payments;

		$payment_status='';
		if($payble_total==$sum_of_payments){
			$payment_status="Paid";
		}
		else if($sum_of_payments!=0 && ($sum_of_payments<$payble_total)){
			$payment_status="Partial";
		}
		else if($sum_of_payments==0){
			$payment_status="Unpaid";
		}

		$q7=$this->db->query("update db_salesreturn set 
							payment_status='$payment_status',
							paid_amount=$sum_of_payments 
							where id='$return_id'");

		
		
		$q12 = $this->db->query("update db_customers set sales_return_due=(select COALESCE(SUM(grand_total),0)-COALESCE(SUM(paid_amount),0) from db_salesreturn where customer_id='$customer_id') where id=$customer_id");
		if(!$q7)
		{
			return false;
		}
		else{
			return true;
		}

	}

	function update_sales_payment_status($return_id=null,$customer_id=null){
	//UPDATE PRODUCTS QUANTITY IN PRODUCTS TABLE

		if(empty($return_id)){ //If sales ID not exist you need setup all the customers sales due
			$q11=$this->db->query("select id from db_customers");
			if($q11->num_rows()>0){
				foreach ($q11->result() as $res) {
					$q12=$this->db->query("select id from db_salesreturn where customer_id=".$res->id);
					if($q12->num_rows()>0){
						foreach ($q12->result() as $res12) {
							if(!$this->update_sales_payment_status_by_sales_id($res12->id,$res->id)){
								return false;
							}
						}
					}
					else{
						$q13=$this->db->query("update db_customers set sales_return_due=0 where id=".$res->id);
						if(!$q13){
							return false;
						}
					}
				}
			}
			return true;
		}
		else{
					if(!$this->update_sales_payment_status_by_sales_id($return_id,$customer_id)){
						return false;
					}
					return true;
		}
	}


	//Get sales_details
	public function get_details($id,$data){
		//Validate This sales already exist or not
		$query=$this->db->query("select * from db_sales where upper(id)=upper('$id')");
		if($query->num_rows()==0){
			show_404();exit;
		}
		else{
			$query=$query->row();
			$data['q_id']=$query->id;
			$data['item_code']=$query->item_code;
			$data['item_name']=$query->item_name;
			$data['category_name']=$query->category_name;
			$data['hsn']=$query->hsn;
			$data['unit_name']=$query->unit_name;
			$data['available_qty']=$query->available_qty;
			$data['alert_qty']=$query->alert_qty;
			$data['sales_price']=$query->sales_price;
			$data['sales_price']=$query->sales_price;
			$data['gst_percentage']=$query->gst_percentage;
			
			return $data;
		}
	}
	public function update_sales($data){
		//Validate This sales already exist or not
		$this->db->trans_begin();
		extract($this->xss_html_filter($data));
		$query=$this->db->query("select * from db_sales where upper(item_name)=upper('$item_name') and id<>$q_id");
		if($query->num_rows()>0){
			return "This sales Name already Exist.";
		}
		else{
			///Find category_id
			$query2="select id from db_category where category_name='$category_name'";
			$category_id=$this->db->query($query2)->row()->id;
			$query1="update db_sales set 
						sales_price='$sales_price',
						sales_price='$sales_price',
						item_name='$item_name',
						category_name='$category_name',
						category_id='$category_id',
						hsn='$hsn',
						alert_qty='$alert_qty',
						unit_name='$unit_name',
						gst_percentage='$gst_percentage' where id=$q_id";
						
			if ($this->db->simple_query($query1)){
				   $this->db->trans_commit();
			        return "success";
			}
			else{
					$this->db->trans_rollback();
			        return "failed";
			}
		}
	}
	public function update_status($id,$status){
		
        $query1="update db_salesreturn set status='$status' where id=$id";
        if ($this->db->simple_query($query1)){
            echo "success";
        }
        else{
            echo "failed";
        }
	}

	public function update_return_bit(){

		$q1=$this->db->query("SELECT COUNT(*) AS tot_sales_ids,sales_id FROM db_salesreturn  GROUP BY sales_id");

		/*Reset to null*/
		$this->db->set('return_bit',null)->update('db_sales');

		foreach ($q1->result() as $res) {
			if(!empty($res->sales_id)){
				$this->db->set('return_bit',1)->where('id',$res->sales_id)->update('db_sales');
			}
		}
	}
	
	public function delete_return($ids){
      	$this->db->trans_begin();
      	$clean_ids = implode(',', array_map('intval', explode(',', $ids)));
      	if(empty($clean_ids)){ return "failed"; }

      	//ACCOUNT RESET — look up payment IDs first because ref_salespaymentsreturn_id references db_salespaymentsreturn.id
      	$pay_rows = $this->db->select("id")->where("return_id in ($clean_ids)")->get("db_salespaymentsreturn")->result();
      	$pay_ids = array_map(function($r){ return (int)$r->id; }, $pay_rows);
      	$reset_accounts = null;
      	if(!empty($pay_ids)){
      		$pay_csv = implode(',', $pay_ids);
			$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
										->where("ref_salespaymentsreturn_id in ($pay_csv)")
										->group_by("debit_account_id,credit_account_id")
										->get("ac_transactions");
			$this->db->where("ref_salespaymentsreturn_id in ($pay_csv)")->delete("ac_transactions");
			$this->db->where("return_id in ($clean_ids)")->delete("db_salespaymentsreturn");
      	}

      	##############################################START
		//FIND THE PREVIOUS ITEM LIST ID'S
		$prev_item_ids = $this->db->select("item_id")->from("db_salesitemsreturn")->where("return_id in ($clean_ids)")->get()->result_array();
		##############################################END

		//find customer list group by
		$this->db->select("customer_id,id as return_id");
		$this->db->where("id in ($clean_ids)");
		$this->db->where("store_id",get_current_store_id());
		$this->db->group_by("customer_id");
		$customer_records=$this->db->get("db_salesreturn");
		//end

		$this->db->where("return_id in ($clean_ids)")->delete("db_salesitemsreturn");

		$this->db->where("id in ($clean_ids)");
		if(!is_admin()){
			$this->db->where("store_id",get_current_store_id());
		}
		$q3=$this->db->delete("db_salesreturn");
			
		$item_int_ids = array_values(array_unique(array_map(function($r){ return (int)$r['item_id']; }, $prev_item_ids)));
		if(!empty($item_int_ids)){
			$this->load->model('pos_model');				
			foreach ($item_int_ids as $iid) {
				$q6=$this->pos_model->update_items_quantity($iid);
				if(!$q6){
					$this->db->trans_rollback();
					return "failed";
				}
			}
		}
		
		$this->update_return_bit();

		if($customer_records->num_rows()>0){
        	foreach ($customer_records->result() as $res) {
        		if(!$this->update_sales_payment_status($res->return_id,$res->customer_id)){
		        	$this->db->trans_rollback();
		        	return 'failed';
		        }
        	}        		
        }

		##############################################START
		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($prev_item_ids);
		if(!$q7){
			$this->db->trans_rollback();
			return "failed";
		}
		##############################################END
		
		//ACCOUNT RESET
        if($reset_accounts && $reset_accounts->num_rows()>0){
        	foreach ($reset_accounts->result() as $res1) {
        		if(!empty($res1->debit_account_id) && !update_account_balance($res1->debit_account_id)){
					$this->db->trans_rollback();
					return 'failed';
				}
				if(!empty($res1->credit_account_id) && !update_account_balance($res1->credit_account_id)){
					$this->db->trans_rollback();
					return 'failed';
				}
        	}
        }
        //ACCOUNT RESET END

		$this->db->trans_commit();
		return "success";
	}
	public function search_item($q){
		$json_array=array();
        $query1="select id,item_name from db_items where (upper(item_name) like upper('%$q%') or upper(item_code) like upper('%$q%'))";

        $q1=$this->db->query($query1);
        if($q1->num_rows()>0){
            foreach ($q1->result() as $value) {
            	$json_array[]=['id'=>(int)$value->id, 'text'=>$value->item_name];
            }
        }
        return json_encode($json_array);
	}
	
	public function find_item_details($id){
		$json_array=array();
        $query1="select id,hsn,alert_qty,unit_name,sales_price,sales_price,gst_percentage,available_qty from db_items where id=$id";

        $q1=$this->db->query($query1);
        if($q1->num_rows()>0){
            foreach ($q1->result() as $value) {
            	$json_array=['id'=>$value->id, 
        			 'hsn'=>$value->hsn,
        			 'alert_qty'=>$value->alert_qty,
        			 'unit_name'=>$value->unit_name,
        			 'sales_price'=>$value->sales_price,
        			 'sales_price'=>$value->sales_price,
        			 'gst_percentage'=>$value->gst_percentage,
        			 'available_qty'=>$value->available_qty,
        			];
            }
        }
        return json_encode($json_array);
	}

	



	
	/*v1.1*/
	public function inclusive($price='',$tax_per){
		return ($tax_per!=0) ? $price/(($tax_per/100)+1)/10 : $tax_per;
	}
	private function _get_tax_row($tax_id){
		if(!empty($tax_id)){
			$row = $this->db->query("SELECT * FROM db_tax WHERE id = ?", array((int)$tax_id))->row();
			if($row){ return $row; }
		}
		return (object)array('id' => '', 'tax' => 0, 'tax_name' => 'None');
	}

	private function _get_already_returned_map($sales_id, $exclude_return_id = 0){
		$map = array();
		if(empty($sales_id)){ return $map; }
		$sql = "SELECT item_id, COALESCE(SUM(return_qty), 0) AS qty FROM db_salesitemsreturn WHERE sales_id = ?";
		$params = array((int)$sales_id);
		if($exclude_return_id > 0){
			$sql .= " AND return_id != ?";
			$params[] = (int)$exclude_return_id;
		}
		$sql .= " GROUP BY item_id";
		foreach($this->db->query($sql, $params)->result() as $r){
			$map[(int)$r->item_id] = (float)$r->qty;
		}
		return $map;
	}

	public function get_items_info($rowcount,$item_id){

		$sales_id = isset($_POST['sales_id']) ? (int)$_POST['sales_id'] : 0;

	    //Find the selected item exist or not in sales entry
	    $invoice_sales_qty=0;
	    $prev_returned_qty=0;
	    $orig_sales_date='';
	    if(!empty($sales_id)){
	      $invoice_sales_qty=(float)$this->db->query("select coalesce(sum(sales_qty),0) as sales_qty from db_salesitems where item_id=? and sales_id=?", array((int)$item_id, $sales_id))->row()->sales_qty;
	      if($invoice_sales_qty==0){
	        return 'item_not_exist';
	      }
	      $ret_map = $this->_get_already_returned_map($sales_id);
	      $prev_returned_qty = isset($ret_map[(int)$item_id]) ? $ret_map[(int)$item_id] : 0.0;
	      $s_row = $this->db->select("sales_date")->where("id", $sales_id)->get("db_sales")->row();
	      $orig_sales_date = $s_row ? show_date($s_row->sales_date) : '';
	    }

		$res1=$this->db->select('*')->from('db_items')->where("id", (int)$item_id)->get()->row();
		$q3=$this->_get_tax_row($res1->tax_id);
		$item_tax_amt = ($res1->tax_type=='Inclusive') ? calculate_inclusive($res1->sales_price,$q3->tax) :calculate_exclusive($res1->sales_price,$q3->tax);
		$max_ret = (!empty($sales_id)) ? max(0.0, $invoice_sales_qty - $prev_returned_qty) : $res1->stock;

			$info = array(
							'item_tax' 					=> $q3->tax, 
							'item_tax_name' 			=> $q3->tax_name, 
							'item_name' 				=> $res1->item_name,
							'item_price' 				=> $res1->price, 
							'item_available_qty' 		=> $max_ret,
							'orig_sold_qty'             => (!empty($sales_id)) ? $invoice_sales_qty : null,
							'prev_returned_qty'         => $prev_returned_qty,
							'orig_sales_date'           => $orig_sales_date,
							'is_sale_linked'            => (!empty($sales_id)),
							'item_id' 					=> $res1->id, 
							'item_sales_price' 			=> $res1->sales_price, 
							'item_tax_id' 				=> $q3->id, 
							'item_sales_qty' 			=> ($max_ret > 0 ? min(1, $max_ret) : 0), 
							'description' 				=> '', 
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> $item_tax_amt, 
							'item_discount' 			=> 0, 
							'item_discount_type' 		=> $res1->discount_type, 
							'item_discount_input' 		=> $res1->discount, 
						);

		$this->return_row_with_data($rowcount,$info);
	}

	/* For Sales Items List Retrieve*/
	public function sales_list($sales_id){
		$sales_id = (int)$sales_id;
		$sale_row = $this->db->select("sales_date")->where("id", $sales_id)->get("db_sales")->row();
		$orig_sales_date = $sale_row ? show_date($sale_row->sales_date) : '';
		$ret_map = $this->_get_already_returned_map($sales_id);

		$q1=$this->db->select('*')->from('db_salesitems')->where("sales_id", $sales_id)->order_by("id ASC")->get();
		$rowcount =1;
		$result = '';
		foreach ($q1->result() as $res1) {
			$res2=$this->db->query("select * from db_items where id=".(int)$res1->item_id)->row();
			$q3=$this->_get_tax_row($res1->tax_id);
			$prev_ret = isset($ret_map[(int)$res1->item_id]) ? $ret_map[(int)$res1->item_id] : 0.0;
			$returnable = max(0.0, (float)$res1->sales_qty - $prev_ret);
			
			$info = array(
							'item_tax' 					=> $q3->tax, 
							'item_tax_name' 			=> $q3->tax_name, 
							'item_name' 				=> $res2 ? $res2->item_name : ('Item #'.$res1->item_id),
							'item_price' 				=> $res2 ? $res2->price : 0, 
							'item_available_qty' 		=> $returnable,
							'orig_sold_qty'             => (float)$res1->sales_qty,
							'prev_returned_qty'         => $prev_ret,
							'orig_sales_date'           => $orig_sales_date,
							'is_sale_linked'            => true,
							'item_id' 					=> $res1->item_id, 
							'item_sales_price' 			=> $res1->price_per_unit, 
							'item_tax_id' 				=> $res1->tax_id, 
							'item_sales_qty' 			=> 0, 
							'description' 				=> $res1->description, 
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> 0, 
							'item_discount' 			=> 0, 
							'item_discount_type' 		=> $res1->discount_type, 
							'item_discount_input' 		=> $res1->discount_input, 
						);

			$result .= $this->return_row_with_data($rowcount++,$info);
		}
		return $result;
	}

	/* For Return Items List Retrieve*/
	public function return_sales_list($return_id){
		$return_id = (int)$return_id;
		$q1=$this->db->select('*')->from('db_salesitemsreturn')->where("return_id", $return_id)->order_by("id ASC")->get();
		$rowcount =1;
		$result = '';
		$ret_map = array();
		$orig_sales_date = '';
		$first_row = $q1->row();
		if($first_row && !empty($first_row->sales_id)){
			$ret_map = $this->_get_already_returned_map($first_row->sales_id, $return_id);
			$s_row = $this->db->select("sales_date")->where("id", (int)$first_row->sales_id)->get("db_sales")->row();
			$orig_sales_date = $s_row ? show_date($s_row->sales_date) : '';
		}
		foreach ($q1->result() as $res1) {
			$q2=$this->db->query("select item_name,stock,tax_type,price,sales_price from db_items where id=".(int)$res1->item_id);
			$q3=$this->_get_tax_row($res1->tax_id);
			
			$item_sales_qty=0;
			$prev_ret = 0;
			 if(!empty($res1->sales_id)) { 
			 	$sq_row = $this->db->query("select coalesce(sum(sales_qty),0) as sales_qty from db_salesitems where sales_id=? and item_id=?", array((int)$res1->sales_id, (int)$res1->item_id))->row();
			 	$item_sales_qty = $sq_row ? (float)$sq_row->sales_qty : 0;
			 	$prev_ret = isset($ret_map[(int)$res1->item_id]) ? $ret_map[(int)$res1->item_id] : 0.0;
		 	} 
			$item_stock_qty = $this->db->query("select coalesce(stock,0) as stock from db_items where id=".(int)$res1->item_id)->row()->stock;
			$item_available_qty = (!empty($res1->sales_id)) ? max(0.0, $item_sales_qty - $prev_ret) : ($item_stock_qty+$res1->return_qty);

			$info = array(
							'item_tax' 					=> $q3->tax, 
							'item_tax_name' 			=> $q3->tax_name, 
							'item_name' 				=> $q2->row()->item_name,
							'item_price' 				=> $q2->row()->price, 
							'item_available_qty' 		=> $item_available_qty,
							'orig_sold_qty'             => (!empty($res1->sales_id)) ? $item_sales_qty : null,
							'prev_returned_qty'         => $prev_ret,
							'orig_sales_date'           => $orig_sales_date,
							'is_sale_linked'            => (!empty($res1->sales_id)),
							'item_id' 					=> $res1->item_id, 
							'item_sales_price' 			=> $res1->price_per_unit, 
							'item_tax_id' 				=> $res1->tax_id, 
							'item_sales_qty' 			=> $res1->return_qty, 
							'description' 				=> $res1->description, 
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> $res1->tax_amt, 
							'item_discount' 			=> $res1->discount_input, 
							'item_discount_type' 		=> $res1->discount_type, 
							'item_discount_input' 		=> $res1->discount_input, 
						);

			$result .= $this->return_row_with_data($rowcount++,$info);
		}
		return $result;
	}


	public function return_row_with_data($rowcount,$info){
		extract($info);
		$item_amount = ($item_sales_price * $item_sales_qty) + (float)$item_tax_amt;
		$is_linked = !empty($is_sale_linked);
		$kept_now = isset($item_available_qty) ? max(0.0, (float)$item_available_qty - (float)$item_sales_qty) : 0.0;
		?>
            <tr id="row_<?=$rowcount;?>" data-row='<?=$rowcount;?>'>
               <td id="td_<?=$rowcount;?>_1">
                  <!-- item name  -->
                  <label class='form-control' style='height:auto;margin-bottom:0;' data-toggle="tooltip" title='Click to edit item details' >
                  <a id="td_data_<?=$rowcount;?>_1" href="javascript:void(0)" onclick="show_sales_item_modal(<?=$rowcount;?>)"><?=$item_name;?></a> 
                  		<i onclick="show_sales_item_modal(<?=$rowcount;?>)" class="fa fa-edit pointer"></i>
                  	</label>
               </td>
               <!-- Bought Qty -->
               <td class="text-center" style="vertical-align:middle;">
                  <?php if(isset($orig_sold_qty) && $orig_sold_qty !== null){ ?>
                    <span class="label label-default" style="font-size:12px;"><?= format_qty($orig_sold_qty); ?></span>
                    <?php if(!empty($orig_sales_date)){ ?>
                      <div class="text-muted" style="font-size:10px;margin-top:2px;"><?= $orig_sales_date; ?></div>
                    <?php } ?>
                    <?php if(!empty($prev_returned_qty) && $prev_returned_qty > 0){ ?>
                      <div class="text-orange" style="font-size:10px;">Prev Ret: <?= format_qty($prev_returned_qty); ?></div>
                    <?php } ?>
                  <?php } else { ?>
                    <span class="text-muted">-</span>
                  <?php } ?>
               </td>
               <!-- Return Qty -->
               <td id="td_<?=$rowcount;?>_3">
                  <div class="input-group ">
                     <span class="input-group-btn">
                     <button onclick="decrement_qty(<?=$rowcount;?>)" type="button" class="btn btn-default btn-flat"><i class="fa fa-minus text-danger"></i></button></span>
                     <input type="text" value="<?=format_qty($item_sales_qty);?>" class="form-control no-padding text-center ret-qty-input text-bold" data-linked="<?=$is_linked ? '1' : '0';?>" onkeyup="validate_and_calc_row(<?=$rowcount;?>)" onchange="validate_and_calc_row(<?=$rowcount;?>)" id="td_data_<?=$rowcount;?>_3" name="td_data_<?=$rowcount;?>_3">
                     <span class="input-group-btn">
                     <button onclick="increment_qty(<?=$rowcount;?>)" type="button" class="btn btn-default btn-flat"><i class="fa fa-plus text-success"></i></button></span>
                  </div>
                  <?php if($is_linked && $item_available_qty > 0){ ?>
                  <div class="text-center" style="margin-top:2px;">
                    <a href="javascript:void(0)" onclick="set_row_max_qty(<?=$rowcount;?>)" style="font-size:11px;font-weight:600;color:#06296e;">Return All (<?=format_qty($item_available_qty);?>)</a>
                  </div>
                  <?php } elseif($is_linked && $item_available_qty <= 0){ ?>
                  <div class="text-center text-red" style="font-size:11px;margin-top:2px;"><b>Fully Returned</b></div>
                  <?php } ?>
               </td>
               <!-- Kept Qty -->
               <td class="text-center" style="vertical-align:middle;">
                  <span id="kept_qty_<?=$rowcount;?>" class="label <?= ($kept_now > 0) ? 'label-success' : 'label-default'; ?>" style="font-size:12px;"><?= format_qty($kept_now); ?></span>
               </td>
               
               <!-- Unit Cost -->
               <td id="td_<?=$rowcount;?>_10"><input type="text" name="td_data_<?=$rowcount;?>_10" id="td_data_<?=$rowcount;?>_10" class="form-control text-right no-padding only_currency text-center" onkeyup="calculate_tax(<?=$rowcount;?>)" value="<?=store_number_format($item_sales_price,0);?>"></td>

               <!-- Discount -->
               <td id="td_<?=$rowcount;?>_8">
                  <input type="text" data-toggle="tooltip" title="Click to Change" onclick="show_sales_item_modal(<?=$rowcount;?>)" name="td_data_<?=$rowcount;?>_8" id="td_data_<?=$rowcount;?>_8" class="pointer form-control text-right no-padding only_currency text-center item_discount" value="<?=store_number_format($item_discount,0);?>" onkeyup="calculate_tax(<?=$rowcount;?>)" readonly>
               </td>


               <!-- Tax Details -->
               <td id="td_<?=$rowcount;?>_12" class="text-center">
                  <a id="td_data_<?=$rowcount;?>_12" href="javascript:void(0)" data-toggle="tooltip" title='Click to Change' onclick="show_sales_item_modal(<?=$rowcount;?>)"><?=$item_tax_name;?></a>
                  <input type="text" name="td_data_<?=$rowcount;?>_11" id="td_data_<?=$rowcount;?>_11" class="form-control input-sm text-center no-padding only_currency" value="<?=store_number_format($item_tax_amt,0);?>" readonly style="margin-top:2px;height:22px;font-size:11px;background:#f8fafc;">
               </td>

               <!-- Amount -->
               <td id="td_<?=$rowcount;?>_9"><input type="text" name="td_data_<?=$rowcount;?>_9" id="td_data_<?=$rowcount;?>_9" class="form-control text-right no-padding only_currency text-center" style="border-color: #f39c12;" readonly value="<?=store_number_format($item_amount,0);?>"></td>
               
               <!-- ADD button -->
               <td id="td_<?=$rowcount;?>_16" style="text-align: center;">
                  <a class=" fa fa-fw fa-minus-square text-red" style="cursor: pointer;font-size: 34px;" onclick="removerow(<?=$rowcount;?>)" title="Delete ?" name="td_data_<?=$rowcount;?>_16" id="td_data_<?=$rowcount;?>_16"></a>
               </td>
               <input type="hidden" id="td_data_<?=$rowcount;?>_4" name="td_data_<?=$rowcount;?>_4" value="<?=$item_sales_price;?>">
               <input type="hidden" id="td_data_<?=$rowcount;?>_15" name="td_data_<?=$rowcount;?>_15" value="<?=$item_tax_id;?>">
               <input type="hidden" id="td_data_<?=$rowcount;?>_5" name="td_data_<?=$rowcount;?>_5" value="<?=$item_tax_amt;?>">
               <input type="hidden" id="tr_available_qty_<?=$rowcount;?>_13" value="<?=$item_available_qty;?>">
               <input type="hidden" id="tr_item_id_<?=$rowcount;?>" name="tr_item_id_<?=$rowcount;?>" value="<?=$item_id;?>">

               <input type="hidden" id="tr_tax_type_<?=$rowcount;?>" name="tr_tax_type_<?=$rowcount;?>" value="<?=$item_tax_type;?>">
               <input type="hidden" id="tr_tax_id_<?=$rowcount;?>" name="tr_tax_id_<?=$rowcount;?>" value="<?=$item_tax_id;?>">
               <input type="hidden" id="tr_tax_value_<?=$rowcount;?>" name="tr_tax_value_<?=$rowcount;?>" value="<?=$item_tax;?>">
               <input type="hidden" id="description_<?=$rowcount;?>" name="description_<?=$rowcount;?>" value="<?=$description;?>">

               <input type="hidden" id="item_discount_type_<?=$rowcount;?>" name="item_discount_type_<?=$rowcount;?>" value="<?=$item_discount_type;?>">
               <input type="hidden" id="item_discount_input_<?=$rowcount;?>" name="item_discount_input_<?=$rowcount;?>" value="<?=store_number_format($item_discount_input,0);?>">

            </tr>
		<?php

	}
	public function delete_payment($payment_id){
        $this->db->trans_begin();
         //ACCOUNT RESET
		$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
									->where("ref_salespaymentsreturn_id in ($payment_id)")
									->group_by("debit_account_id,credit_account_id")
									->get("ac_transactions");
		//ACCOUNT RESET END

		//$return_id = $this->db->query("select return_id from db_salespaymentsreturn where id=$payment_id")->row()->return_id;

		$returnpayments = $this->db->query("select return_id,customer_id from db_salespaymentsreturn where id=$payment_id")->row();
		$return_id = $returnpayments->return_id;
		$customer_id = $returnpayments->customer_id;



		$q1=$this->db->query("delete from db_salespaymentsreturn where id='$payment_id'");
		$q2=$this->update_sales_payment_status($return_id,$customer_id);

		//ACCOUNT RESET
        if($reset_accounts->num_rows()>0){
        	foreach ($reset_accounts->result() as $res1) {
        		if(!update_account_balance($res1->debit_account_id)){
					return 'failed';
				}

				if(!update_account_balance($res1->credit_account_id)){
					return 'failed';
				}

        	}
        }
        //ACCOUNT RESET END

		if($q1!=1 || $q2!=1)
		{
			$this->db->trans_rollback();
		    return "failed";
		}
		else{
			$this->db->trans_commit();
		        return "success";
		}
	}

	public function show_pay_now_modal($return_id){
		$q1=$this->db->query("select * from db_salesreturn where id=$return_id");
		$res1=$q1->row();
		$customer_id = $res1->customer_id;
		$q2=$this->db->query("select * from db_customers where id=$customer_id");
		$res2=$q2->row();

		$customer_name=$res2->customer_name;
	    $customer_mobile=$res2->mobile;
	    $customer_phone=$res2->phone;
	    $customer_email=$res2->email;
	    $customer_country=$res2->country_id;
	    $customer_state=$res2->state_id;
	    $customer_address=$res2->address;
	    $customer_postcode=$res2->postcode;
	    $customer_gst_no=$res2->gstin;
	    $customer_tax_number=$res2->tax_number;
	    $customer_opening_balance=$res2->opening_balance;

	    $return_date=$res1->return_date;
	    $reference_no=$res1->reference_no;
	    $return_code=$res1->return_code;
	    $return_note=$res1->return_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    if(!empty($customer_country)){
	      $customer_country = $this->db->query("select country from db_country where id='$customer_country'")->row()->country;  
	    }
	    if(!empty($customer_state)){
	      $customer_state = $this->db->query("select state from db_states where id='$customer_state'")->row()->state;  
	    }

		?>
		<div class="modal fade" id="pay_now" tabindex='-1'>
		  <div class="modal-dialog ">
		    <div class="modal-content">
		      <div class="modal-header header-custom">
		        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
		          <span aria-hidden="true">&times;</span></button>
		        <h4 class="modal-title text-center"><?= $this->lang->line('payments'); ?></h4>
		      </div>
		      <div class="modal-body">
		        
		    <div class="row">
		      <div class="col-md-12">
		      	<div class="row invoice-info">
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('customer_details'); ?>
			          <address>
			            <strong><?php echo  $customer_name; ?></strong><br>
			            <?php echo (!empty(trim($customer_mobile))) ? $this->lang->line('mobile').": ".$customer_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($customer_phone))) ? $this->lang->line('phone').": ".$customer_phone."<br>" : '';?>
			            <?php echo (!empty(trim($customer_email))) ? $this->lang->line('email').": ".$customer_email."<br>" : '';?>
			            <?php echo (!empty(trim($customer_gst_no))) ? $this->lang->line('gst_number').": ".$customer_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($customer_tax_number))) ? $this->lang->line('tax_number').": ".$customer_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('sales_details'); ?>
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $return_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?php echo show_date($return_date); ?></b><br>
			            <b><?= $this->lang->line('grand_total'); ?> :<?php echo $grand_total; ?></b><br>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <b><?= $this->lang->line('paid_amount'); ?> :<span><?php echo number_format($paid_amount,decimals(),'.',''); ?></span></b><br>
			          <b><?= $this->lang->line('due_amount'); ?> :<span id='due_amount_temp'><?php echo number_format($due_amount,decimals(),'.',''); ?></span></b><br>
			         
			        </div>
			        <!-- /.col -->
			      </div>
			      <!-- /.row -->
		      </div>
		      <div class="col-md-12">
		        <div>
		        <input type="hidden" name="payment_row_count" id='payment_row_count' value="1">
		        <div class="col-md-12  payments_div">
		          <div class="box box-solid bg-gray">
		            <div class="box-body">
		              <div class="row">
		         		<div class="col-md-6">
		                  <div class="">
		                  <label for="payment_date"><?= $this->lang->line('date'); ?></label>
		                    <div class="input-group date">
			                      <div class="input-group-addon">
			                      <i class="fa fa-calendar"></i>
			                      </div>
			                      <input type="text" class="form-control pull-right datepicker" value="<?= show_date(date("d-m-Y")); ?>" id="payment_date" name="payment_date" readonly>
			                    </div>
		                      <span id="payment_date_msg" style="display:none" class="text-danger"></span>
		                </div>
		               </div>
		                <div class="col-md-6">
		                  <div class="">
		                  <label for="amount"><?= $this->lang->line('amount'); ?></label>
		                    <input type="text" class="form-control text-right paid_amt" id="amount" name="amount" placeholder="" value="<?=$due_amount;?>" onkeyup="calculate_payments()">
		                      <span id="amount_msg" style="display:none" class="text-danger"></span>
		                </div>
		               </div>
		                <div class="col-md-6">
		                  <div class="">
		                    <label for="payment_type"><?= $this->lang->line('payment_type'); ?></label>
		                    <select class="form-control" id='payment_type' name="payment_type">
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
		                    <span id="payment_type_msg" style="display:none" class="text-danger"></span>
		                  </div>
		                </div>
		                <div class="col-md-6">
		                  <div class="">
		                    <label for="account_id"><?= $this->lang->line('account'); ?></label>
		                    <select class="form-control" id='account_id' name="account_id">
		                      <option value="">-None-</option>
                                <?= get_accounts_select_list(get_store_details()->default_account_id);?>
		                    </select>
		                    <span id="account_id_msg" style="display:none" class="text-danger"></span>
		                  </div>
		                </div>
		            <div class="clearfix"></div>
		        </div>  
		        <div class="row">
		               <div class="col-md-12">
		                  <div class="">
		                    <label for="payment_note"><?= $this->lang->line('payment_note'); ?></label>
		                    <textarea type="text" class="form-control" id="payment_note" name="payment_note" placeholder="" ></textarea>
		                    <span id="payment_note_msg" style="display:none" class="text-danger"></span>
		                  </div>
		               </div>
		                
		            <div class="clearfix"></div>
		        </div>   
		        </div>
		        </div>
		      </div><!-- col-md-12 -->
		    </div>
		      </div><!-- col-md-9 -->
		      <!-- RIGHT HAND -->
		    </div>
		      </div>
		      <div class="modal-footer">
		      	<input type="hidden" id="customer_id" value="<?=$customer_id?>">
		        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
		        <button type="button" onclick="save_payment(<?=$return_id;?>)" class="btn bg-green btn-lg place_order btn-lg payment_save">Save<i class="fa  fa-check "></i></button>
		      </div>
		    </div>
		    <!-- /.modal-content -->
		  </div>
		  <!-- /.modal-dialog -->
		</div>
		<?php
	}

	public function save_payment(){
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
		//print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();
    	if($amount=='' || $amount==0){$amount=null;}
		if($amount>0 && !empty($payment_type)){
			$payment_code=get_init_code('sales_return_payment');

			$salespayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_salespaymentsreturn'),
					'return_id' 		=> $return_id, 
					'payment_date'		=> system_fromatted_date($payment_date),//Current Payment with sales entry
					'payment_type' 		=> $payment_type,
					'payment' 			=> $amount,
					'payment_note' 		=> $payment_note,
					'created_date' 		=> $CUR_DATE,
    				'created_time' 		=> $CUR_TIME,
    				'created_by' 		=> $CUR_USERNAME,
    				'system_ip' 		=> $SYSTEM_IP,
    				'system_name' 		=> $SYSTEM_NAME,
    				'status' 			=> 1,
    				'account_id' 		=> (empty($account_id)) ? null : $account_id,
    				'customer_id' 		=> $customer_id,
				);
			
			$salespayments_entry['store_id']=$this->db->select("store_id")->where('id',$return_id)->get('db_salesreturn')->row()->store_id;
			$q3 = $this->db->insert('db_salespaymentsreturn', $salespayments_entry);
			
			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'SALES PAYMENT RETURN',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $return_date,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> $customer_id,
															'supplier_id'  			=> null,
													));
				if(!$insert_bit){
					$this->db->trans_rollback();
					return "failed";
				}
			}
			//end

		}
		else{
			return "Please Enter Valid Amount!";
		}
		
		$q10=$this->update_sales_payment_status($return_id,$customer_id);
		if($q10!=1){
			return "failed";
		}
		return "success";

	}
	
	public function view_payments_modal($return_id){
		$q1=$this->db->query("select * from db_salesreturn where id=$return_id");
		$res1=$q1->row();
		$customer_id = $res1->customer_id;
		$q2=$this->db->query("select * from db_customers where id=$customer_id");
		$res2=$q2->row();

		$customer_name=$res2->customer_name;
	    $customer_mobile=$res2->mobile;
	    $customer_phone=$res2->phone;
	    $customer_email=$res2->email;
	    $customer_country=$res2->country_id;
	    $customer_state=$res2->state_id;
	    $customer_address=$res2->address;
	    $customer_postcode=$res2->postcode;
	    $customer_gst_no=$res2->gstin;
	    $customer_tax_number=$res2->tax_number;
	    $customer_opening_balance=$res2->opening_balance;

	    $return_date=$res1->return_date;
	    $reference_no=$res1->reference_no;
	    $return_code=$res1->return_code;
	    $return_note=$res1->return_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    if(!empty($customer_country)){
	      $customer_country = $this->db->query("select country from db_country where id='$customer_country'")->row()->country;  
	    }
	    if(!empty($customer_state)){
	      $customer_state = $this->db->query("select state from db_states where id='$customer_state'")->row()->state;  
	    }

		?>
		<div class="modal fade" id="view_payments_modal" tabindex='-1'>
		  <div class="modal-dialog modal-lg">
		    <div class="modal-content">
		      <div class="modal-header header-custom">
		        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
		          <span aria-hidden="true">&times;</span></button>
		        <h4 class="modal-title text-center"><?= $this->lang->line('payments'); ?></h4>
		      </div>
		      <div class="modal-body">
		        
		    <div class="row">
		      <div class="col-md-12">
		      	<div class="row invoice-info">
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('customer_details'); ?>
			          <address>
			            <strong><?php echo  $customer_name; ?></strong><br>
			            <?php echo (!empty(trim($customer_mobile))) ? $this->lang->line('mobile').": ".$customer_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($customer_phone))) ? $this->lang->line('phone').": ".$customer_phone."<br>" : '';?>
			            <?php echo (!empty(trim($customer_email))) ? $this->lang->line('email').": ".$customer_email."<br>" : '';?>
			            <?php echo (!empty(trim($customer_gst_no))) ? $this->lang->line('gst_number').": ".$customer_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($customer_tax_number))) ? $this->lang->line('tax_number').": ".$customer_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('sales_details'); ?>
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $return_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?php echo show_date($return_date); ?></b><br>
			            <b><?= $this->lang->line('grand_total'); ?> :<?php echo $grand_total; ?></b><br>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <b><?= $this->lang->line('paid_amount'); ?> :<span><?php echo number_format($paid_amount,decimals(),'.',''); ?></span></b><br>
			          <b><?= $this->lang->line('due_amount'); ?> :<span id='due_amount_temp'><?php echo number_format($due_amount,decimals(),'.',''); ?></span></b><br>
			         
			        </div>
			        <!-- /.col -->
			      </div>
			      <!-- /.row -->
		      </div>
		      <div class="col-md-12">
		       
		     
		              <div class="row">
		         		<div class="col-md-12">
		                  
		                      <table class="table table-bordered">
                                  <thead>
                                  <tr class="bg-primary">
                                    <th>#</th>
                                    <th><?= $this->lang->line('payment_date'); ?></th>
                                    <th><?= $this->lang->line('payment'); ?></th>
                                    <th><?= $this->lang->line('payment_type'); ?></th>
                                    <th><?= $this->lang->line('account'); ?></th>
                                    <th><?= $this->lang->line('payment_note'); ?></th>
                                    <th><?= $this->lang->line('created_by'); ?></th>
                                    <th><?= $this->lang->line('action'); ?></th>
                                  </tr>
                                </thead>
                                <tbody>
                                	<?php
                                	$q1=$this->db->query("select * from db_salespaymentsreturn where return_id=$return_id");
									$i=1;
									$str = '';
									if($q1->num_rows()>0){
										foreach ($q1->result() as $res1) {
											echo "<tr>";
											echo "<td>".$i++."</td>";
											echo "<td>".show_date($res1->payment_date)."</td>";
											echo "<td>".$res1->payment."</td>";
											echo "<td>".$res1->payment_type."</td>";
											echo "<td>".get_account_name($res1->account_id)."</td>";
											echo "<td>".$res1->payment_note."</td>";
											echo "<td>".ucfirst($res1->created_by)."</td>";
										
											echo "<td><a onclick='delete_sales_payment(".$res1->id.")' class='pointer btn  btn-danger' ><i class='fa fa-trash'></i></</td>";	
											echo "</tr>";
										}
									}
									else{
										echo "<tr><td colspan='7' class='text-danger text-center'>No Records Found</td></tr>";
									}
									?>
                                </tbody>
                            </table>
		               
		               </div>
		            <div class="clearfix"></div>
		        </div>    
		       
		     
		   
		      </div><!-- col-md-9 -->
		      <!-- RIGHT HAND -->
		    </div>
		      </div>
		      <div class="modal-footer">
		        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
		        
		      </div>
		    </div>
		    <!-- /.modal-content -->
		  </div>
		  <!-- /.modal-dialog -->
		</div>
		<?php
	}

	/**
	 * Return original sale vs return comparison breakdown for invoice & print views.
	 */
	public function get_return_invoice_comparison($return_id){
		$return_id = (int)$return_id;
		$ret = $this->db->select("id, sales_id, return_code, return_date, grand_total, paid_amount, payment_status")
			->where("id", $return_id)->get("db_salesreturn")->row();
		$res = array(
			'orig_sale' => null,
			'orig_due' => 0.0,
			'comparison_rows' => array(),
			'other_returns' => array(),
		);
		if(!$ret || empty($ret->sales_id)){ return $res; }
		$sales_id = (int)$ret->sales_id;
		$orig = $this->db->select("id, sales_code, sales_date, grand_total, paid_amount, payment_status")
			->where("id", $sales_id)->get("db_sales")->row();
		if(!$orig){ return $res; }
		$res['orig_sale'] = $orig;
		$res['orig_due'] = max(0.0, (float)$orig->grand_total - (float)$orig->paid_amount);

		// Items bought in original sale
		$sold_rows = $this->db->query("
			SELECT si.item_id, i.item_name, i.item_code,
			       COALESCE(SUM(si.sales_qty), 0) AS sold_qty,
			       MAX(si.price_per_unit) AS sold_rate,
			       COALESCE(SUM(si.total_cost), 0) AS sold_total
			FROM db_salesitems si
			JOIN db_items i ON i.id = si.item_id
			WHERE si.sales_id = ?
			GROUP BY si.item_id
			ORDER BY MIN(si.id) ASC
		", array($sales_id))->result();

		// Qty returned in THIS invoice
		$this_ret_map = array();
		$this_amt_map = array();
		foreach($this->db->query("SELECT item_id, COALESCE(SUM(return_qty),0) AS q, COALESCE(SUM(total_cost),0) AS amt FROM db_salesitemsreturn WHERE return_id = ? GROUP BY item_id", array($return_id))->result() as $tr){
			$this_ret_map[(int)$tr->item_id] = (float)$tr->q;
			$this_amt_map[(int)$tr->item_id] = (float)$tr->amt;
		}
		// Qty returned in OTHER return invoices for same sale
		$prev_ret_map = $this->_get_already_returned_map($sales_id, $return_id);

		foreach($sold_rows as $sr){
			$iid = (int)$sr->item_id;
			$sold_q = (float)$sr->sold_qty;
			$this_q = isset($this_ret_map[$iid]) ? $this_ret_map[$iid] : 0.0;
			$prev_q = isset($prev_ret_map[$iid]) ? $prev_ret_map[$iid] : 0.0;
			$rem_q  = max(0.0, $sold_q - $this_q - $prev_q);
			$res['comparison_rows'][] = (object)array(
				'item_id'         => $iid,
				'item_name'       => $sr->item_name,
				'item_code'       => $sr->item_code,
				'sales_date'      => $orig->sales_date,
				'sold_qty'        => $sold_q,
				'sold_rate'       => (float)$sr->sold_rate,
				'sold_total'      => (float)$sr->sold_total,
				'prev_ret_qty'    => $prev_q,
				'this_ret_qty'    => $this_q,
				'this_ret_amt'    => isset($this_amt_map[$iid]) ? $this_amt_map[$iid] : 0.0,
				'remaining_qty'   => $rem_q,
			);
		}

		$res['other_returns'] = $this->db->select("id, return_code, return_date, grand_total")
			->from("db_salesreturn")
			->where("sales_id", $sales_id)
			->where("id !=", $return_id)
			->order_by("id ASC")->get()->result();

		return $res;
	}
}
