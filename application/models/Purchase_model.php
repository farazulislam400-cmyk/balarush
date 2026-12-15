<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Purchase_model extends CI_Model {
	//Datatable start
	var $table = 'db_purchase as a';
	var $column_order = array( 
								'a.id',
								'a.purchase_date',
								'a.purchase_code',
								'a.purchase_status',
								'a.reference_no',
								'b.supplier_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.return_bit',
								'a.store_id'
								); //set column field database for datatable orderable
	var $column_search = array( 
								'a.id',
								'a.purchase_date',
								'a.purchase_code',
								'a.purchase_status',
								'a.reference_no',
								'b.supplier_name',
								'a.grand_total',
								'a.paid_amount',
								'a.payment_status',
								'a.created_by',
								'a.return_bit',
								'a.store_id'
								); //set column field database for datatable searchable 
	var $order = array('a.id' => 'desc'); // default order 

	public function __construct()
	{
		parent::__construct();
	}

	private function _get_datatables_query()
	{
		$this->db->select($this->column_order);
		$this->db->from($this->table);
		$this->db->join('db_suppliers as b','b.id=a.supplier_id','left');
		
		/*If warehouse selected*/
		$warehouse_id = $this->input->post('warehouse_id');
		if(!empty($warehouse_id)){
			$this->db->join('db_warehouse as w','w.id='.$warehouse_id,'left');
			$this->db->where('a.warehouse_id',$warehouse_id);
		}

		/*If segment selected*/
		$segment_id = $this->input->post('segment_id');
		if(empty($segment_id)){
			$segment_id = $this->input->get('segment_id');
		}
		if(!empty($segment_id)){
			$this->db->where('a.segment_id', (int)$segment_id);
		}

		if(!is_admin()){
	      	if($this->session->userdata('role_id')!='2'){
	      		if(!permissions('show_all_users_purchase_invoices')){
	      			$this->db->where("upper(a.created_by)",strtoupper($this->session->userdata('inv_username')));
	      		}
	      	}
	      }
		
		//if not admin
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
		$segment_id = $this->input->post('segment_id');
		if(empty($segment_id)){ $segment_id = $this->input->get('segment_id'); }
		if(!empty($segment_id)){
			$this->db->where('segment_id', (int)$segment_id);
		}
		$this->db->where("store_id",get_current_store_id());
		$this->db->from($this->table);
		return $this->db->count_all_results();
	}
	//Datatable end

	private function _detect_purchase_segment_id($rowcount, $fallback_segment_id){
		$item_ids = array();
		for($i = 1; $i <= (int)$rowcount; $i++){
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

	public function xss_html_filter($input){
		return $this->security->xss_clean(html_escape($input));
	}

	//Save Cutomers
	public function verify_save_and_update(){
		//Filtering XSS and html escape from user inputs 
		extract($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));
		//echo "<pre>";print_r($this->xss_html_filter(array_merge($this->data,$_POST,$_GET)));exit();
		
		//varify max sales usage of the package subscription
		validate_package_offers('max_invoices','db_purchase');
		//END

		$this->db->trans_begin();
		$pur_date=system_fromatted_date($pur_date);

		if($other_charges_input=='' || $other_charges_input==0){$other_charges_input=null;}
	    if($other_charges_tax_id=='' || $other_charges_tax_id==0){$other_charges_tax_id=null;}
	    if($other_charges_amt=='' || $other_charges_amt==0){$other_charges_amt=null;}
	    if($discount_to_all_input=='' || $discount_to_all_input==0){$discount_to_all_input=null;}
	    if($tot_discount_to_all_amt=='' || $tot_discount_to_all_amt==0){$tot_discount_to_all_amt=null;}
	    if($tot_round_off_amt=='' || $tot_round_off_amt==0){$tot_round_off_amt=null;}

	    $prev_item_ids = array();
	    
	    if($command=='save'){//Create purchase code unique if first time entry
		    
			$this->db->query("ALTER TABLE db_purchase AUTO_INCREMENT = 1");
			
		    $purchase_entry = array(
		    				'purchase_code' 			=> get_init_code('purchase'), 
		    				'count_id' 					=> get_count_id('db_purchase'), 
		    				'reference_no' 				=> $reference_no, 
		    				'purchase_date' 			=> $pur_date,
		    				'purchase_status' 			=> $purchase_status,
		    				'supplier_id' 				=> $supplier_id,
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
		    				'purchase_note' 			=> $purchase_note,
		    				/*System Info*/
		    				'created_date' 				=> $CUR_DATE,
		    				'created_time' 				=> $CUR_TIME,
		    				'created_by' 				=> $CUR_USERNAME,
		    				'system_ip' 				=> $SYSTEM_IP,
		    				'system_name' 				=> $SYSTEM_NAME,
		    				'status' 					=> 1,
		    			);
		    $purchase_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
		    $purchase_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();
		    $purchase_entry['segment_id'] = $this->_detect_purchase_segment_id($rowcount, isset($segment_id) ? $segment_id : 0);
			$q1 = $this->db->insert('db_purchase', $purchase_entry);
			$purchase_id = $this->db->insert_id();
		}
		else if($command=='update'){	
			$purchase_entry = array(
		    				'reference_no' 				=> $reference_no, 
		    				'purchase_date' 			=> $pur_date,
		    				'purchase_status' 			=> $purchase_status,
		    				'supplier_id' 				=> $supplier_id,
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
		    				'purchase_note' 			=> $purchase_note,
		    			);
			$purchase_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  
			$purchase_entry['warehouse_id']=(warehouse_module() && warehouse_count()>1) ? $warehouse_id : get_store_warehouse_id();  		
			$purchase_entry['segment_id'] = $this->_detect_purchase_segment_id($rowcount, isset($segment_id) ? $segment_id : 0);
			$q1 = $this->db->where('id',$purchase_id)->update('db_purchase', $purchase_entry);

			##############################################START
			//FIND THE PREVIOUSE ITEM LIST ID'S
			$prev_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id",$purchase_id)->get()->result_array();
			##############################################END

			$q11=$this->db->query("delete from db_purchaseitems where purchase_id='$purchase_id'");
			if(!$q11){
				return "failed";
			}
		}
		//end

		

		//Import post data from form
		for($i=1;$i<=$rowcount;$i++){
		
			if(isset($_REQUEST['tr_item_id_'.$i]) && !empty($_REQUEST['tr_item_id_'.$i])){

				$item_id 			=$this->xss_html_filter(trim($_REQUEST['tr_item_id_'.$i]));
				$purchase_qty		=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_3']));
				$price_per_unit 	=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_4']));
				$tax_id 			=$this->xss_html_filter(trim($_REQUEST['tr_tax_id_'.$i]));
				$tax_amt 			=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_5']));
				$tax_type			=$this->xss_html_filter(trim($_REQUEST['tr_tax_type_'.$i]));
				
				$unit_total_cost	=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_10']));
				$total_cost			=$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_9']));
				
				$discount_type 		=$this->xss_html_filter(trim($_REQUEST['item_discount_type_'.$i]));
				$discount_input 	=$this->xss_html_filter(trim($_REQUEST['item_discount_input_'.$i]));
				$discount_amt	    =$this->xss_html_filter(trim($_REQUEST['td_data_'.$i.'_8']));//Amount
				$description		=$this->xss_html_filter(trim($_REQUEST['description_'.$i]));


				
				$purchaseitems_entry = array(
		    				'purchase_id' 		=> $purchase_id,
		    				'purchase_status'	=> $purchase_status,
		    				'item_id' 			=> $item_id,
		    				'purchase_qty' 		=> $purchase_qty,
		    				'price_per_unit' 	=> $price_per_unit,
		    				'tax_id' 			=> $tax_id,
		    				'tax_amt' 			=> $tax_amt,
		    				'tax_type' 			=> $tax_type,
		    				'discount_input' 	=> $discount_input,
		    				'discount_amt' 		=> $discount_amt,
		    				'unit_total_cost' 	=> $unit_total_cost,
		    				'total_cost' 		=> $total_cost,
		    				'discount_type' 	=> $discount_type,
		    				'description' 		=> $description, 
		    				'status'			=> 1,
		    			);
				$purchaseitems_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
				
				$q2 = $this->db->insert('db_purchaseitems', $purchaseitems_entry);
				
				//UPDATE itemS QUANTITY IN itemS TABLE
				$this->load->model('pos_model');				
				$q6=$this->pos_model->update_items_quantity($item_id);
				if(!$q6){
					return "failed";
				}

				
			}
		
		}//for end

		if($amount=='' || $amount==0){$amount=null;}
		if($amount>0 && !empty($payment_type)){

			if($amount>$tot_total_amt){
				echo "Payble amount should not be exceeds Invoice Amount!!";exit;
			}

			/**
			 * @update
			 * Verifieng previous and current payment total with invoice amount
			*/
			if($command=='update'){
				$tot_payment = $this->db->select('coalesce(sum(payment),0) as payment')->where('purchase_id',$purchase_id)->get('db_purchasepayments')->row()->payment;
				if(($tot_payment+$amount)>$tot_total_amt){
					echo "Payble amount should not be exceeds Invoice Amount!!\nPlease check previous payments as well.";exit;
				}
			}


			$payment_code=get_init_code('purchase_payment');
			$purchasepayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_purchasepayments'),
					'purchase_id' 		=> $purchase_id, 
					'payment_date'		=> $pur_date,//Current Payment with Purchase entry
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
    				'supplier_id' 		=> $supplier_id,
				);
			$purchasepayments_entry['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();  	
			$q3 = $this->db->insert('db_purchasepayments', $purchasepayments_entry);

			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'PURCHASE PAYMENT',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $CUR_DATE,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> null,
															'supplier_id'  			=> $supplier_id,
													));
				if(!$insert_bit){
					return "failed";
				}
			}
			//end
			
		}
		
		$q10=$this->update_purchase_payment_status($purchase_id);
		if($q10!=1){
			return "failed";
		}

		##############################################START
		//FIND THE PREVIOUSE ITEM LIST ID'S
		$curr_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id",$purchase_id)->get()->result_array();
		$two_array = array_merge($prev_item_ids,$curr_item_ids);

		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($two_array);
		if(!$q7){
			return "failed";
		}
		##############################################END
		
		$this->db->trans_commit();
		$this->session->set_flashdata('success', 'Success!! Record Saved Successfully!');
		return "success<<<###>>>$purchase_id";
		
	}//verify_save_and_update() function end

	public function delete_payment($payment_id){
        $this->db->trans_begin();
         //ACCOUNT RESET
		$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
									->where("ref_purchasepayments_id in ($payment_id)")
									->group_by("debit_account_id,credit_account_id")
									->get("ac_transactions");
		//ACCOUNT RESET END

		$purchase_id = $this->db->query("select purchase_id from db_purchasepayments where id=$payment_id")->row()->purchase_id;

		$q1=$this->db->query("delete from db_purchasepayments where id='$payment_id'");
		$q2=$this->update_purchase_payment_status($purchase_id);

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

	public function update_purchase_payment_status_by_purchase_id($purchase_id){
		$q8=$this->db->query("select COALESCE(SUM(payment),0) as payment from db_purchasepayments where purchase_id='$purchase_id'");
		$sum_of_payments=$q8->row()->payment;
		

		$q9=$this->db->query("select coalesce(grand_total,0) as total from db_purchase where id='$purchase_id'");
		$payble_total=$q9->row()->total;
		
		//$pending_amt=$payble_total-$sum_of_payments;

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


		$q7=$this->db->query("update db_purchase set 
							payment_status='$payment_status',
							paid_amount=$sum_of_payments 
							where id='$purchase_id'");
		$supplier_id =$this->db->query("select supplier_id from db_purchase where id=$purchase_id")->row()->supplier_id;

		$purchase_due =$this->db->query("select COALESCE(SUM(grand_total),0)-COALESCE(SUM(paid_amount),0) as purchase_due from db_purchase where supplier_id=$supplier_id and purchase_status='Received'")->row()->purchase_due;
		
		$q12 = $this->db->query("update db_suppliers set purchase_due=$purchase_due where id=$supplier_id");
		if(!$q7 || !$q12)
		{
			return false;
		}
		else{
			return true;
		}
	}

	function update_purchase_payment_status($purchase_id=null){
	//UPDATE PRODUCTS QUANTITY IN PRODUCTS TABLE
		if(empty($purchase_id)){ //If purchase ID not exist you need setup all the suppliers purchase due
			$q11=$this->db->query("select id from db_suppliers");
			if($q11->num_rows()>0){
				foreach ($q11->result() as $res) {
					$q12=$this->db->query("select id from db_purchase where supplier_id=".$res->id);
					if($q12->num_rows()>0){
						foreach ($q12->result() as $res12) {
							if(!$this->update_purchase_payment_status_by_purchase_id($res12->id)){
								return false;
							}
						}
					}
					else{
						$q13=$this->db->query("update db_suppliers set purchase_due=0 where id=".$res->id);
						if(!$q13){
							return false;
						}
					}
				}
			}
			return true;
		}
		else{
					if(!$this->update_purchase_payment_status_by_purchase_id($purchase_id)){
						return false;
					}
					return true;
		}
	}

	function fun_temp_update_suppliers_purchase_due(){
		
		
		$q11=$this->db->query("select id from db_suppliers");
		if($q11->num_rows()>0){
			foreach ($q11->result() as $res) {

				$q12=$this->db->query("select id from db_purchase where supplier_id=".$res->id);
				if($q12->num_rows()>0){
					foreach ($q12->result() as $res12) {
						if(!$this->purchase_model->update_purchase_payment_status($res12->id)){
							return false;
						}
					}
				}
				else{
					$q13=$this->db->query("update db_suppliers set purchase_due=0 where id=".$res->id);
					if(!$q13){
						return false;
					}
				}
			}
		}
		return true;
	}



	public function delete_purchase($ids){
      	$this->db->trans_begin();

      	//ACCOUNT RESET
		$reset_accounts = $this->db->select("debit_account_id,credit_account_id")
									->where("ref_purchasepayments_id in ($ids)")
									->group_by("debit_account_id,credit_account_id")
									->get("ac_transactions");
		//ACCOUNT RESET END

      	##############################################START
		//FIND THE PREVIOUSE ITEM LIST ID'S
		$prev_item_ids = $this->db->select("item_id")->from("db_purchaseitems")->where("purchase_id in ($ids)")->get()->result_array();
		##############################################END

		$q8=$this->db->query("SELECT COUNT(*) AS tot_invoices,a.purchase_id,b.purchase_code FROM db_purchasereturn AS a INNER JOIN db_purchase AS b ON b.id=a.purchase_id WHERE purchase_id IN($ids) GROUP BY purchase_id");

		if($q8->num_rows()>0){
			$i=1;
			echo "Sorry! Records Not Deleted! Return Invoices Found Against Purchases:";
			foreach($q8->result() as $res){
				echo "<br>".$i++.".Return Invoice Against Purchase Id:".$res->purchase_code;
			}
			echo "<br>To Delete Purchase! You need to Delete Purchase Return Invoices!";
			exit();
		}
		
		#----------------------------------
		$this->db->where("id in ($ids)");
		//if not admin
		if(!is_admin()){
			$this->db->where("store_id",get_current_store_id());
		}

		$q3=$this->db->delete("db_purchase");
		#----------------------------------
		#----------------------------------
		$this->db->where("purchase_id in ($ids)");
		//if not admin
		if(!is_admin()){
			$this->db->where("store_id",get_current_store_id());
		}

		$q5=$this->db->delete("db_purchasepayments");
		#----------------------------------
		$this->db->where("purchase_id in ($ids)");
		//if not admin
		if(!is_admin()){
			$this->db->where("store_id",get_current_store_id());
		}

		$q7=$this->db->delete("db_purchaseitems");
		#----------------------------------

		$q6=$this->db->query("select id from db_items");
		if($q6->num_rows()>0){
			$this->load->model('pos_model');				
			foreach ($q6->result() as $res6) {
				$q6=$this->pos_model->update_items_quantity($res6->id);
				if(!$q6){
					return "failed";
				}
			}
		}

		##############################################START
		/*Update items in all warehouses of the item*/
		$q7=update_warehouse_items($prev_item_ids);
		if(!$q7){
			return "failed";
		}
		##############################################END
		
		$q2=$this->update_purchase_payment_status();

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

		if($q3!=1 || $q5!=1 || $q2!=1)
		{
			$this->db->trans_rollback();
		    return "failed";
		}
		else{
			$this->db->trans_commit();
		        return "success";
		}
	}
	public function search_item($q){
		$json_array=array();
        $query1="select id,item_name from db_items where (upper(item_name) like upper('%$q%') or upper(item_code) like upper('%$q%')) and store_id=$store_id";

        $q1=$this->db->query($query1);
        if($q1->num_rows()>0){
            foreach ($q1->result() as $value) {
            	$json_array[]=['id'=>$value->id, 'text'=>$value->item_name];
            }
        }
        return json_encode($json_array);
	}
	
	public function find_item_details($id){
		$json_array=array();
        $query1="select id,item_name,tax_id,sales_price,price,stock,tax_type,profit_margin from db_items where id=$id";

        $q1=$this->db->query($query1);
        if($q1->num_rows()>0){
            foreach ($q1->result() as $value) {
            	$json_array=['id'=>$value->id, 
        			 'item_name'=>$value->item_name,
        			 'purchase_price'=>$value->price,
        			 'sales_price'=>$value->sales_price,
        			 'tax_id'=>$value->tax_id,
        			 'stock'=>$value->stock,
        			 'profit_margin'=>$value->profit_margin,
        			 'tax_type'=>$value->tax_type,
        			];
            }
        }
        return json_encode($json_array);
	}

	

	
	public function inclusive($price='',$tax_per){
		return $price/(($tax_per/100)+1)/10;
	}

	
	public function get_items_info($rowcount,$item_id){
		$res1=$this->db->select('*')->from('db_items')->where("id=$item_id")->get()->row();
		$q3=$this->db->query("select * from db_tax where id=".$res1->tax_id)->row();
		$item_tax_amt = ($res1->tax_type=='Inclusive') ? calculate_inclusive($res1->sales_price,$q3->tax) :calculate_exclusive($res1->sales_price,$q3->tax);

		$info = array(
							'item_id' 					=> $res1->id, 
							'description' 				=> '', 
							'item_name' 				=> $res1->item_name,
							'item_available_qty' 		=> $res1->stock,
							'item_price' 				=> $res1->price, 
							'item_purchase_price' 		=> $res1->price, 
							'item_tax_name' 			=> $q3->tax_name, 
							'item_purchase_qty' 		=> 1, 
							'item_tax_id' 				=> $res1->tax_id, 
							'item_tax' 					=> $q3->tax, 
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> $item_tax_amt, 
							'item_discount' 			=> 0, 
							'item_discount_type' 		=> 'Percentage', 
							'item_discount_input' 		=> 0, 
							'service_bit' 				=> $res1->service_bit, 
						);

		$this->return_row_with_data($rowcount,$info);
	}

	/* For Purchase Items List Retrieve*/
	public function return_purchase_list($purchase_id){
		$q1=$this->db->select('*')->from('db_purchaseitems')->where("purchase_id=$purchase_id")->get();
		$rowcount =1;
		foreach ($q1->result() as $res1) {
			$res2=$this->db->query("select * from db_items where id=".$res1->item_id)->row();
			$q3=$this->db->query("select * from db_tax where id=".$res1->tax_id)->row();
			
			
			$info = array(
							'item_id' 					=> $res1->item_id, 
							'description' 				=> $res1->description, 
							'item_name' 				=> $res2->item_name,
							'item_available_qty' 		=> $res2->stock,
							'item_price' 				=> $res2->price, 
							'item_purchase_price' 		=> $res1->price_per_unit, 
							'item_tax_name' 			=> $q3->tax_name, 
							'item_purchase_qty' 		=> $res1->purchase_qty, 
							'item_tax_id' 				=> $res1->tax_id, 
							'item_tax' 					=> $q3->tax, 
							'item_tax_type' 			=> $res1->tax_type, 
							'item_tax_amt' 				=> $res1->tax_amt, 
							'item_discount' 			=> $res1->discount_input, 
							'item_discount_type' 		=> $res1->discount_type, 
							'item_discount_input' 		=> $res1->discount_input, 
							'service_bit' 				=> $res2->service_bit, 
						);

			$result = $this->return_row_with_data($rowcount++,$info);
		}
		return $result;
	}

	public function return_row_with_data($rowcount,$info){
		extract($info);
		
		$item_unit_cost = $item_purchase_price+$item_tax_amt;
		$item_amount = $item_unit_cost * $item_purchase_qty;
	
		?>
            <tr id="row_<?=$rowcount;?>" data-row='<?=$rowcount;?>'>
               <td id="td_<?=$rowcount;?>_1">
                  <label class='form-control' style='height:auto;' data-toggle="tooltip" title='Edit ?' >
                  <a id="td_data_<?=$rowcount;?>_1" href="javascript:void()" onclick="show_purchase_item_modal(<?=$rowcount;?>)" title=""><?=$item_name;?></a> 
                  		<i onclick="show_purchase_item_modal(<?=$rowcount;?>)" class="fa fa-edit pointer"></i>
                  	</label>
               </td>
               <!-- Qty -->
               <td id="td_<?=$rowcount;?>_3">
                  <div class="input-group ">
                     <span class="input-group-btn">
                     <button onclick="decrement_qty(<?=$rowcount;?>)" type="button" class="btn btn-default btn-flat"><i class="fa fa-minus text-danger"></i></button></span>
                     <input typ="text" value="<?=format_qty($item_purchase_qty);?>" class="form-control no-padding text-center" onkeyup="calculate_tax(<?=$rowcount;?>)" id="td_data_<?=$rowcount;?>_3" name="td_data_<?=$rowcount;?>_3">
                     <span class="input-group-btn">
                     <button onclick="increment_qty(<?=$rowcount;?>)" type="button" class="btn btn-default btn-flat"><i class="fa fa-plus text-success"></i></button></span>
                  </div>
               </td>
               <!-- Purchase Price -->
               <td id="td_<?=$rowcount;?>_4"><input type="text" name="td_data_<?=$rowcount;?>_4" id="td_data_<?=$rowcount;?>_4" class="form-control text-right no-padding only_currency text-center" onkeyup="calculate_tax(<?=$rowcount;?>)" value="<?=store_number_format($item_purchase_price,0);?>" ></td>

              
               <!-- Discount -->
               <td id="td_<?=$rowcount;?>_8">
                  <input type="text" data-toggle="tooltip" title="Click to Change" name="td_data_<?=$rowcount;?>_8" id="td_data_<?=$rowcount;?>_8" class="pointer form-control text-right no-padding only_currency text-center item_discount" value="<?=store_number_format($item_discount,0);?>" onclick="show_purchase_item_modal(<?=$rowcount;?>)" readonly>
               </td>

               <!-- Tax Amount -->
               <td id="td_<?=$rowcount;?>_5"><input type="text" name="td_data_<?=$rowcount;?>_5" id="td_data_<?=$rowcount;?>_5" class="form-control text-right no-padding only_currency text-center" readonly  value="<?=store_number_format($item_tax_amt,0);?>"></td>

               <!-- Unit Cost -->
               <td id="td_<?=$rowcount;?>_10"><input type="text" name="td_data_<?=$rowcount;?>_10" id="td_data_<?=$rowcount;?>_10" class="form-control text-right no-padding only_currency text-center" readonly value="<?=store_number_format($item_unit_cost,0);?>"></td>

               <!-- Amount -->
               <td id="td_<?=$rowcount;?>_9"><input type="text" name="td_data_<?=$rowcount;?>_9" id="td_data_<?=$rowcount;?>_9" class="form-control text-right no-padding only_currency text-center" style='border-color: #f39c12;' title='Total' readonly value="<?=store_number_format($item_amount,0);?>"></td>

               <!-- ADD button -->
               <td id="td_<?=$rowcount;?>_16" style="text-align: center;">
                  <a class=" fa fa-fw fa-minus-square text-red" style="cursor: pointer;font-size: 34px;" onclick="removerow(<?=$rowcount;?>)" title="Delete ?" name="td_data_<?=$rowcount;?>_16" id="td_data_<?=$rowcount;?>_16"></a>
               </td>
               <input type="hidden" id="tr_available_qty_<?=$rowcount;?>_13" value="<?=$item_available_qty;?>">
               <input type="hidden" id="tr_item_id_<?=$rowcount;?>" name="tr_item_id_<?=$rowcount;?>" value="<?=$item_id;?>">

               <input type="hidden" id="tr_tax_type_<?=$rowcount;?>" name="tr_tax_type_<?=$rowcount;?>" value="<?=$item_tax_type;?>">
               <input type="hidden" id="tr_tax_id_<?=$rowcount;?>" name="tr_tax_id_<?=$rowcount;?>" value="<?=$item_tax_id;?>">
               <input type="hidden" id="tr_tax_value_<?=$rowcount;?>" name="tr_tax_value_<?=$rowcount;?>" value="<?=$item_tax;?>">

               <input type="hidden" id="description_<?=$rowcount;?>" name="description_<?=$rowcount;?>" value="<?=$description;?>">
               <input type="hidden" id="service_bit_<?=$rowcount;?>" name="service_bit_<?=$rowcount;?>" value="<?=$service_bit;?>">

               <input type="hidden" id="item_discount_type_<?=$rowcount;?>" name="item_discount_type_<?=$rowcount;?>" value="<?=$item_discount_type;?>">
               <input type="hidden" id="item_discount_input_<?=$rowcount;?>" name="item_discount_input_<?=$rowcount;?>" value="<?=store_number_format($item_discount_input,0);?>">
               
            </tr>
		<?php

	}

	public function show_pay_now_modal($purchase_id){
		$q1=$this->db->query("select * from db_purchase where id=$purchase_id");
		$res1=$q1->row();
		$supplier_id = $res1->supplier_id;
		$q2=$this->db->query("select * from db_suppliers where id=$supplier_id");
		$res2=$q2->row();

		$supplier_name=$res2->supplier_name;
	    $supplier_mobile=$res2->mobile;
	    $supplier_phone=$res2->phone;
	    $supplier_email=$res2->email;
	    $supplier_state=$res2->state_id;
	    $supplier_address=$res2->address;
	    $supplier_postcode=$res2->postcode;
	    $supplier_gst_no=$res2->gstin;
	    $supplier_tax_number=$res2->tax_number;
	    $supplier_opening_balance=$res2->opening_balance;

	    $purchase_date=$res1->purchase_date;
	    $reference_no=$res1->reference_no;
	    $purchase_code=$res1->purchase_code;
	    $purchase_note=$res1->purchase_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    $supplier_country = $this->db->query("select country from db_country where id=".$res2->country_id)->row()->country;
	    if(!empty($supplier_state)){
    		$supplier_state = $this->db->query("select state from db_states where id=".$res2->state_id)->row()->state;
    	}


		?>
		<div class="modal fade" id="pay_now">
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
			          <?= $this->lang->line('supplier_details'); ?>
			          <address>
			            <strong><?php echo  $supplier_name; ?></strong><br>
			            <?php echo (!empty(trim($supplier_mobile))) ? $this->lang->line('mobile').": ".$supplier_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_phone))) ? $this->lang->line('phone').": ".$supplier_phone."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_email))) ? $this->lang->line('email').": ".$supplier_email."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_gst_no))) ? $this->lang->line('gst_number').": ".$supplier_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_tax_number))) ? $this->lang->line('tax_number').": ".$supplier_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			          <?= $this->lang->line('purchase_details'); ?>:
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $purchase_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?php echo  show_date($purchase_date); ?></b><br>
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
		                      <?php
                                echo '<option value="">-None-</option>'; 
                                echo get_accounts_select_list();
                                ?>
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
		      	<input type="hidden" id="supplier_id" value="<?=$supplier_id?>">
		        <button type="button" class="btn btn-default btn-lg" data-dismiss="modal">Close</button>
		        <button type="button" onclick="save_payment(<?=$purchase_id;?>)" class="btn bg-green btn-lg place_order btn-lg payment_save">Save<i class="fa  fa-check "></i></button>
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

			$payment_code=get_init_code('purchase_payment');

			$purchasepayments_entry = array(
					'payment_code' 		=> $payment_code,
		    		'count_id'	  		=> get_count_id('db_purchasepayments'),
					'purchase_id' 		=> $purchase_id, 
					'payment_date'		=> system_fromatted_date($payment_date),//Current Payment with Purchase entry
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
    				'supplier_id' 		=> $supplier_id,
				);
			$purchasepayments_entry['store_id']=$this->db->select("store_id")->where('id',$purchase_id)->get('db_purchase')->row()->store_id;
			$q3 = $this->db->insert('db_purchasepayments', $purchasepayments_entry);
			//Set the payment to specified account
			if(!empty($account_id)){
				//ACCOUNT INSERT
				$insert_bit = insert_account_transaction(array(
															'transaction_type'  	=> 'PURCHASE PAYMENT',
															'reference_table_id'  	=> $this->db->insert_id(),
															'debit_account_id'  	=> $account_id,
															'credit_account_id'  	=> null,
															'debit_amt'  			=> $amount,
															'credit_amt'  			=> 0,
															'process'  				=> 'SAVE',
															'note'  				=> $payment_note,
															'transaction_date'  	=> $CUR_DATE,
															'payment_code'  		=> $payment_code,
															'customer_id'  			=> null,
															'supplier_id'  			=> $supplier_id,
													));
				if(!$insert_bit){
					return "failed";
				}
			}
			//end
		}
		else{
			return "Please Enter Valid Amount!";
		}
		
		$q10=$this->update_purchase_payment_status($purchase_id);
		if($q10!=1){
			return "failed";
		}
		return "success";

	}
	
	public function view_payments_modal($purchase_id){
		$q1=$this->db->query("select * from db_purchase where id=$purchase_id");
		$res1=$q1->row();
		$supplier_id = $res1->supplier_id;
		$q2=$this->db->query("select * from db_suppliers where id=$supplier_id");
		$res2=$q2->row();

		$supplier_name=$res2->supplier_name;
	    $supplier_mobile=$res2->mobile;
	    $supplier_phone=$res2->phone;
	    $supplier_email=$res2->email;
	    $supplier_state=$res2->state_id;
	    $supplier_address=$res2->address;
	    $supplier_postcode=$res2->postcode;
	    $supplier_gst_no=$res2->gstin;
	    $supplier_tax_number=$res2->tax_number;
	    $supplier_opening_balance=$res2->opening_balance;

	    $purchase_date=$res1->purchase_date;
	    $reference_no=$res1->reference_no;
	    $purchase_code=$res1->purchase_code;
	    $purchase_note=$res1->purchase_note;
	    $grand_total=$res1->grand_total;
	    $paid_amount=$res1->paid_amount;
	    $due_amount =$grand_total - $paid_amount;

	    $supplier_country = $this->db->query("select country from db_country where id=".$res2->country_id)->row()->country;
	    $supplier_state=(!empty($supplier_state)) ? $this->db->query("select state from db_states where id=".$res2->state_id)->row()->state : '';
	    

		?>
		<div class="modal fade" id="view_payments_modal">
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
			          <?= $this->lang->line('supplier_details'); ?>
			          <address>
			            <strong><?php echo  $supplier_name; ?></strong><br>
			            <?php echo (!empty(trim($supplier_mobile))) ? $this->lang->line('mobile').": ".$supplier_mobile."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_phone))) ? $this->lang->line('phone').": ".$supplier_phone."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_email))) ? $this->lang->line('email').": ".$supplier_email."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_gst_no))) ? $this->lang->line('gst_number').": ".$supplier_gst_no."<br>" : '';?>
			            <?php echo (!empty(trim($supplier_tax_number))) ? $this->lang->line('tax_number').": ".$supplier_tax_number."<br>" : '';?>
			          </address>
			        </div>
			        <!-- /.col -->
			        <div class="col-sm-4 invoice-col">
			         <?= $this->lang->line('purchase_details'); ?>:
			          <address>
			            <b><?= $this->lang->line('invoice'); ?> #<?php echo  $purchase_code; ?></b><br>
			            <b><?= $this->lang->line('date'); ?> :<?=  show_date($purchase_date); ?></b><br>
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
                                	$q1=$this->db->query("select * from db_purchasepayments where purchase_id=$purchase_id");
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
										
											echo "<td><a onclick='delete_purchase_payment(".$res1->id.")' class='pointer btn  btn-danger' ><i class='fa fa-trash'></i></</td>";	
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

	private function _norm_sheet_key($val){
		$s = trim((string)$val);
		if($s === ''){ return ''; }
		$s = preg_replace('/\s+/', ' ', $s);
		return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
	}

	private function _parse_sheet_date($raw){
		$s = trim((string)$raw);
		if($s === ''){
			return date('Y-m-d');
		}
		// Handle Excel serial date numbers (e.g. 46370)
		if(is_numeric($s)){
			$num = (float)$s;
			if($num >= 20000 && $num <= 90000){
				$unix = (int)round(($num - 25569) * 86400);
				return gmdate('Y-m-d', $unix);
			}
		}
		if(preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $s, $m)){
			$y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
			if(checkdate($mo, $d, $y)){
				return sprintf('%04d-%02d-%02d', $y, $mo, $d);
			}
		}
		if(preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $s, $m)){
			$d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3];
			if(checkdate($mo, $d, $y)){
				return sprintf('%04d-%02d-%02d', $y, $mo, $d);
			}
		}
		return false;
	}

	private function _detect_segment_from_items($item_ids, $fallback_segment_id = 3){
		$ids = array_values(array_unique(array_filter(array_map('intval', (array)$item_ids))));
		if(!empty($ids)){
			$segs = $this->db->select("DISTINCT COALESCE(segment_id, 3) AS segment_id", false)
				->where_in("id", $ids)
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

	/**
	 * Strictly parse and mathematically validate a Purchase CSV/XLSX sheet
	 * without modifying any database records.
	 */
	public function parse_and_validate_purchase_sheet($rows, $store_id, $warehouse_id, $default_segment_id = 3){
		$store_id = (int)$store_id;
		$warehouse_id = (int)$warehouse_id;
		$default_segment_id = ($default_segment_id > 0) ? (int)$default_segment_id : 3;
		$round_off_enabled = function_exists('is_enabled_round_off') ? is_enabled_round_off() : false;

		if(empty($rows) || count($rows) < 2){
			return array(
				'ok' => false,
				'errors' => array(array('row' => 1, 'field' => 'FILE', 'message' => 'Uploaded sheet has no data rows beneath the header.')),
				'duplicates' => array(),
				'bills' => array(),
				'summary' => array('total_rows' => 0, 'bill_count' => 0, 'item_count' => 0, 'total_qty' => 0, 'grand_total' => 0, 'paid_total' => 0, 'due_total' => 0),
			);
		}

		// Map existing suppliers (by name, code, mobile)
		$sup_by_name = array();
		$sup_by_code = array();
		$sup_by_mob  = array();
		$sup_q = $this->db->select('id, supplier_code, supplier_name, mobile')->where('store_id', $store_id)->where('status', 1)->get('db_suppliers');
		foreach($sup_q->result() as $s){
			$kn = $this->_norm_sheet_key($s->supplier_name);
			if($kn !== '' && !isset($sup_by_name[$kn])){ $sup_by_name[$kn] = $s; }
			$kc = $this->_norm_sheet_key($s->supplier_code);
			if($kc !== '' && !isset($sup_by_code[$kc])){ $sup_by_code[$kc] = $s; }
			$km = preg_replace('/[^0-9]/', '', (string)$s->mobile);
			if($km !== '' && !isset($sup_by_mob[$km])){ $sup_by_mob[$km] = $s; }
		}

		// Map existing items (by item_code, sku, custom_barcode, item_name)
		$item_by_code = array();
		$item_by_sku  = array();
		$item_by_bc   = array();
		$item_by_name = array();
		$itm_q = $this->db->select('id, item_code, sku, custom_barcode, item_name, price, tax_id, tax_type, segment_id')
			->where('store_id', $store_id)
			->where('status', 1)
			->get('db_items');
		foreach($itm_q->result() as $it){
			$ic = $this->_norm_sheet_key($it->item_code);
			if($ic !== ''){ $item_by_code[$ic] = $it; }
			$sk = $this->_norm_sheet_key($it->sku);
			if($sk !== ''){ $item_by_sku[$sk] = $it; }
			$bc = $this->_norm_sheet_key($it->custom_barcode);
			if($bc !== '' && $bc !== '0'){ $item_by_bc[$bc] = $it; }
			$in = $this->_norm_sheet_key($it->item_name);
			if($in !== '' && !isset($item_by_name[$in])){ $item_by_name[$in] = $it; }
		}

		// Map taxes
		$tax_by_id = array();
		$tax_by_name = array();
		$tax_q = $this->db->select('id, tax_name, tax')->where('store_id', $store_id)->where('status', 1)->get('db_tax');
		foreach($tax_q->result() as $tx){
			$tax_by_id[(int)$tx->id] = $tx;
			$tn = $this->_norm_sheet_key($tx->tax_name);
			if($tn !== ''){ $tax_by_name[$tn] = $tx; }
		}

		// Map payment types & accounts
		$pay_type_map = array();
		$pt_q = $this->db->select('payment_type')->where('store_id', $store_id)->where('status', 1)->get('db_paymenttypes');
		foreach($pt_q->result() as $pt){
			$pk = $this->_norm_sheet_key($pt->payment_type);
			if($pk !== ''){ $pay_type_map[$pk] = $pt->payment_type; }
		}

		$acct_map = array();
		$ac_q = $this->db->select('id, account_name')->where('store_id', $store_id)->where('status', 1)->get('ac_accounts');
		foreach($ac_q->result() as $ac){
			$ak = $this->_norm_sheet_key($ac->account_name);
			if($ak !== ''){ $acct_map[$ak] = $ac; }
		}

		// Existing non-empty purchase references per supplier to block duplicate re-imports
		$existing_refs = array();
		$ref_q = $this->db->select('supplier_id, reference_no, purchase_code')
			->where('store_id', $store_id)
			->where("TRIM(COALESCE(reference_no, '')) !=", '')
			->get('db_purchase');
		foreach($ref_q->result() as $rq){
			$rk = (int)$rq->supplier_id . '|' . $this->_norm_sheet_key($rq->reference_no);
			$existing_refs[$rk] = $rq->purchase_code;
		}

		$errors = array();
		$duplicates = array();
		$bill_groups = array();
		$total_data_rows = 0;

		foreach($rows as $idx => $raw_row){
			$row_num = $idx + 1;
			if($idx === 0){
				// Header row
				continue;
			}
			$raw_row[0] = isset($raw_row[0]) ? preg_replace('/^\xEF\xBB\xBF/', '', (string)$raw_row[0]) : '';
			$non_empty = false;
			foreach($raw_row as $cval){
				if(trim((string)$cval) !== ''){ $non_empty = true; break; }
			}
			if(!$non_empty){ continue; }
			$total_data_rows++;

			$ref_no         = trim((string)($raw_row[0] ?? ''));
			$date_raw       = trim((string)($raw_row[1] ?? ''));
			$sup_raw        = trim((string)($raw_row[2] ?? ''));
			$status_raw     = trim((string)($raw_row[3] ?? ''));
			$item_raw       = trim((string)($raw_row[4] ?? ''));
			$qty_raw        = trim((string)($raw_row[5] ?? ''));
			$price_raw      = trim((string)($raw_row[6] ?? ''));
			$disc_type_raw  = trim((string)($raw_row[7] ?? ''));
			$disc_val_raw   = trim((string)($raw_row[8] ?? ''));
			$tax_name_raw   = trim((string)($raw_row[9] ?? ''));
			$tax_type_raw   = trim((string)($raw_row[10] ?? ''));
			$other_chg_raw  = trim((string)($raw_row[11] ?? ''));
			$all_disc_t_raw = trim((string)($raw_row[12] ?? ''));
			$all_disc_v_raw = trim((string)($raw_row[13] ?? ''));
			$paid_raw       = trim((string)($raw_row[14] ?? ''));
			$pay_type_raw   = trim((string)($raw_row[15] ?? ''));
			$acct_raw       = trim((string)($raw_row[16] ?? ''));
			$note_raw       = trim((string)($raw_row[17] ?? ''));

			// 1. Validate Date
			$pur_date = $this->_parse_sheet_date($date_raw);
			if($pur_date === false){
				$errors[] = array('row' => $row_num, 'field' => 'PURCHASE DATE', 'message' => "Invalid date '{$date_raw}'. Use DD-MM-YYYY or YYYY-MM-DD.");
				continue;
			}

			// 2. Validate Supplier
			$sup_key = $this->_norm_sheet_key($sup_raw);
			$sup_mob = preg_replace('/[^0-9]/', '', $sup_raw);
			$supplier = null;
			if($sup_key === ''){
				$errors[] = array('row' => $row_num, 'field' => 'SUPPLIER NAME', 'message' => 'Supplier Name/Code/Mobile is required.');
				continue;
			}
			if(isset($sup_by_name[$sup_key])){ $supplier = $sup_by_name[$sup_key]; }
			elseif(isset($sup_by_code[$sup_key])){ $supplier = $sup_by_code[$sup_key]; }
			elseif($sup_mob !== '' && isset($sup_by_mob[$sup_mob])){ $supplier = $sup_by_mob[$sup_mob]; }
			if(!$supplier){
				$errors[] = array('row' => $row_num, 'field' => 'SUPPLIER NAME', 'message' => "Supplier '{$sup_raw}' not found in your Suppliers list.");
				continue;
			}

			// Check duplicate non-empty reference_no for same supplier already saved
			if($ref_no !== ''){
				$dup_k = (int)$supplier->id . '|' . $this->_norm_sheet_key($ref_no);
				if(isset($existing_refs[$dup_k])){
					$duplicates[] = array(
						'row' => $row_num,
						'identifier' => $supplier->supplier_name . ' / Ref: ' . $ref_no,
						'reason' => 'Already imported (Purchase #' . $existing_refs[$dup_k] . ')',
					);
					continue;
				}
			}

			// 3. Validate Status
			$pur_status = 'Received';
			if($status_raw !== ''){
				$st_l = strtolower($status_raw);
				if($st_l === 'received'){ $pur_status = 'Received'; }
				elseif($st_l === 'pending'){ $pur_status = 'Pending'; }
				elseif($st_l === 'ordered'){ $pur_status = 'Ordered'; }
				else{
					$errors[] = array('row' => $row_num, 'field' => 'PURCHASE STATUS', 'message' => "Invalid status '{$status_raw}'. Must be Received, Pending, or Ordered.");
					continue;
				}
			}

			// 4. Validate Item
			$itm_key = $this->_norm_sheet_key($item_raw);
			$item = null;
			if($itm_key === ''){
				$errors[] = array('row' => $row_num, 'field' => 'ITEM CODE OR NAME', 'message' => 'Item Code, SKU, Barcode, or Name is required.');
				continue;
			}
			if(isset($item_by_code[$itm_key])){ $item = $item_by_code[$itm_key]; }
			elseif(isset($item_by_sku[$itm_key])){ $item = $item_by_sku[$itm_key]; }
			elseif(isset($item_by_bc[$itm_key])){ $item = $item_by_bc[$itm_key]; }
			elseif(isset($item_by_name[$itm_key])){ $item = $item_by_name[$itm_key]; }
			if(!$item){
				$errors[] = array('row' => $row_num, 'field' => 'ITEM CODE OR NAME', 'message' => "Item '{$item_raw}' not found in your Items list.");
				continue;
			}

			// 5. Validate Quantity & Price
			if($qty_raw === '' || !is_numeric($qty_raw) || (float)$qty_raw <= 0){
				$errors[] = array('row' => $row_num, 'field' => 'QUANTITY', 'message' => "Quantity must be a number greater than 0 (got '{$qty_raw}').");
				continue;
			}
			$qty = round((float)$qty_raw, 2);

			if($price_raw === ''){
				$price_per_unit = round((float)$item->price, 4);
			} else {
				if(!is_numeric($price_raw) || (float)$price_raw < 0){
					$errors[] = array('row' => $row_num, 'field' => 'PURCHASE PRICE', 'message' => "Purchase price must be >= 0 (got '{$price_raw}').");
					continue;
				}
				$price_per_unit = round((float)$price_raw, 4);
			}

			// 6. Validate Item Discount
			$item_disc_type = 'Percentage';
			if($disc_type_raw !== ''){
				$dt_l = strtolower($disc_type_raw);
				if($dt_l === 'percentage' || $dt_l === 'per%' || $dt_l === '%'){ $item_disc_type = 'Percentage'; }
				elseif($dt_l === 'fixed' || $dt_l === 'amount'){ $item_disc_type = 'Fixed'; }
				else{
					$errors[] = array('row' => $row_num, 'field' => 'ITEM DISCOUNT TYPE', 'message' => "Invalid item discount type '{$disc_type_raw}'. Use Percentage or Fixed.");
					continue;
				}
			}
			$item_disc_input = 0.0;
			if($disc_val_raw !== ''){
				if(!is_numeric($disc_val_raw) || (float)$disc_val_raw < 0){
					$errors[] = array('row' => $row_num, 'field' => 'ITEM DISCOUNT', 'message' => "Item discount must be >= 0 (got '{$disc_val_raw}').");
					continue;
				}
				$item_disc_input = round((float)$disc_val_raw, 4);
			}

			// 7. Validate Tax
			$tax_id = (int)$item->tax_id;
			$tax_per = isset($tax_by_id[$tax_id]) ? (float)$tax_by_id[$tax_id]->tax : 0.0;
			if($tax_name_raw !== ''){
				$tk = $this->_norm_sheet_key($tax_name_raw);
				if(!isset($tax_by_name[$tk])){
					$errors[] = array('row' => $row_num, 'field' => 'TAX NAME', 'message' => "Tax '{$tax_name_raw}' not found in store Tax Rates.");
					continue;
				}
				$tax_id = (int)$tax_by_name[$tk]->id;
				$tax_per = (float)$tax_by_name[$tk]->tax;
			}
			$tax_type = !empty($item->tax_type) ? $item->tax_type : 'Exclusive';
			if($tax_type_raw !== ''){
				$ttl = strtolower($tax_type_raw);
				if($ttl === 'exclusive'){ $tax_type = 'Exclusive'; }
				elseif($ttl === 'inclusive'){ $tax_type = 'Inclusive'; }
				else{
					$errors[] = array('row' => $row_num, 'field' => 'TAX TYPE', 'message' => "Invalid Tax Type '{$tax_type_raw}'. Must be Exclusive or Inclusive.");
					continue;
				}
			}

			// Line math matching purchase.php set_tax_value() & calculate_tax()
			$gross_amt = round($qty * $price_per_unit, 4);
			$item_disc_amt = ($item_disc_type === 'Percentage')
				? round(($gross_amt * $item_disc_input) / 100, 2)
				: round($item_disc_input * $qty, 2);

			if($item_disc_amt > $gross_amt){
				$errors[] = array('row' => $row_num, 'field' => 'ITEM DISCOUNT', 'message' => "Item discount ({$item_disc_amt}) exceeds gross item amount ({$gross_amt}).");
				continue;
			}
			$net_after_disc = $gross_amt - $item_disc_amt;
			$item_tax_amt = ($tax_type === 'Inclusive')
				? round(($net_after_disc * $tax_per) / (100 + $tax_per), 2)
				: round(($net_after_disc * $tax_per) / 100, 2);
			$line_total = ($tax_type === 'Inclusive')
				? round($net_after_disc, 2)
				: round($net_after_disc + $item_tax_amt, 2);
			$unit_total_cost = round($line_total / $qty, 4);

			// 8. Parse bill-level optional numeric fields on this row
			$other_chg_val = null;
			if($other_chg_raw !== ''){
				if(!is_numeric($other_chg_raw) || (float)$other_chg_raw < 0){
					$errors[] = array('row' => $row_num, 'field' => 'OTHER CHARGES', 'message' => "Other charges must be >= 0 (got '{$other_chg_raw}').");
					continue;
				}
				$other_chg_val = round((float)$other_chg_raw, 2);
			}

			$all_disc_type_val = null;
			if($all_disc_t_raw !== ''){
				$adtl = strtolower($all_disc_t_raw);
				if($adtl === 'percentage' || $adtl === 'per%' || $adtl === '%' || $adtl === 'in_percentage'){
					$all_disc_type_val = 'in_percentage';
				} elseif($adtl === 'fixed' || $adtl === 'amount' || $adtl === 'in_fixed'){
					$all_disc_type_val = 'in_fixed';
				} else {
					$errors[] = array('row' => $row_num, 'field' => 'DISCOUNT ON ALL TYPE', 'message' => "Invalid Discount on All Type '{$all_disc_t_raw}'. Use Percentage or Fixed.");
					continue;
				}
			}

			$all_disc_val = null;
			if($all_disc_v_raw !== ''){
				if(!is_numeric($all_disc_v_raw) || (float)$all_disc_v_raw < 0){
					$errors[] = array('row' => $row_num, 'field' => 'DISCOUNT ON ALL', 'message' => "Discount on All must be >= 0 (got '{$all_disc_v_raw}').");
					continue;
				}
				$all_disc_val = round((float)$all_disc_v_raw, 2);
			}

			$paid_val = null;
			if($paid_raw !== ''){
				if(!is_numeric($paid_raw) || (float)$paid_raw < 0){
					$errors[] = array('row' => $row_num, 'field' => 'PAID AMOUNT', 'message' => "Paid Amount must be >= 0 (got '{$paid_raw}').");
					continue;
				}
				$paid_val = round((float)$paid_raw, 2);
			}

			$pay_type_val = null;
			if($pay_type_raw !== ''){
				$ptk = $this->_norm_sheet_key($pay_type_raw);
				if(!isset($pay_type_map[$ptk])){
					$errors[] = array('row' => $row_num, 'field' => 'PAYMENT TYPE', 'message' => "Payment Type '{$pay_type_raw}' not found in store Payment Types.");
					continue;
				}
				$pay_type_val = $pay_type_map[$ptk];
			}

			$acct_id_val = null;
			$acct_name_val = null;
			if($acct_raw !== ''){
				$ack = $this->_norm_sheet_key($acct_raw);
				if(!isset($acct_map[$ack])){
					$errors[] = array('row' => $row_num, 'field' => 'ACCOUNT NAME', 'message' => "Account '{$acct_raw}' not found in Accounts list.");
					continue;
				}
				$acct_id_val = (int)$acct_map[$ack]->id;
				$acct_name_val = $acct_map[$ack]->account_name;
			}

			// Group key: rows with same non-empty reference_no + supplier_id + purchase_date merge into 1 bill
			$gkey = ($ref_no !== '')
				? ($supplier->id . '|' . $pur_date . '|' . $this->_norm_sheet_key($ref_no))
				: ('__single_' . $row_num);

			if(!isset($bill_groups[$gkey])){
				$bill_groups[$gkey] = array(
					'first_row'              => $row_num,
					'supplier_id'            => (int)$supplier->id,
					'supplier_name'          => $supplier->supplier_name,
					'reference_no'           => $ref_no,
					'purchase_date'          => $pur_date,
					'purchase_status'        => $pur_status,
					'status_explicit'        => ($status_raw !== ''),
					'other_charges_input'    => $other_chg_val,
					'discount_to_all_type'   => $all_disc_type_val,
					'discount_to_all_input'  => $all_disc_val,
					'paid_amount'            => $paid_val,
					'payment_type'           => $pay_type_val,
					'account_id'             => $acct_id_val,
					'account_name'           => $acct_name_val,
					'purchase_note'          => $note_raw,
					'items'                  => array(),
				);
			} else {
				$first_r = $bill_groups[$gkey]['first_row'];
				if($status_raw !== '' && $bill_groups[$gkey]['purchase_status'] !== $pur_status){
					$errors[] = array('row' => $row_num, 'field' => 'PURCHASE STATUS', 'message' => "Conflicting Purchase Status across rows of Bill '{$ref_no}' (Row #{$first_r} vs #{$row_num}).");
					continue;
				}
				if($other_chg_val !== null){
					if($bill_groups[$gkey]['other_charges_input'] === null){ $bill_groups[$gkey]['other_charges_input'] = $other_chg_val; }
					elseif(abs($bill_groups[$gkey]['other_charges_input'] - $other_chg_val) > 0.001){
						$errors[] = array('row' => $row_num, 'field' => 'OTHER CHARGES', 'message' => "Conflicting Other Charges for Bill '{$ref_no}' between Row #{$first_r} and #{$row_num}.");
						continue;
					}
				}
				if($all_disc_type_val !== null){
					if($bill_groups[$gkey]['discount_to_all_type'] === null){ $bill_groups[$gkey]['discount_to_all_type'] = $all_disc_type_val; }
					elseif($bill_groups[$gkey]['discount_to_all_type'] !== $all_disc_type_val){
						$errors[] = array('row' => $row_num, 'field' => 'DISCOUNT ON ALL TYPE', 'message' => "Conflicting Discount on All Type for Bill '{$ref_no}' on Row #{$row_num}.");
						continue;
					}
				}
				if($all_disc_val !== null){
					if($bill_groups[$gkey]['discount_to_all_input'] === null){ $bill_groups[$gkey]['discount_to_all_input'] = $all_disc_val; }
					elseif(abs($bill_groups[$gkey]['discount_to_all_input'] - $all_disc_val) > 0.001){
						$errors[] = array('row' => $row_num, 'field' => 'DISCOUNT ON ALL', 'message' => "Conflicting Discount on All amount for Bill '{$ref_no}' on Row #{$row_num}.");
						continue;
					}
				}
				if($paid_val !== null){
					if($bill_groups[$gkey]['paid_amount'] === null){ $bill_groups[$gkey]['paid_amount'] = $paid_val; }
					elseif(abs($bill_groups[$gkey]['paid_amount'] - $paid_val) > 0.001){
						$errors[] = array('row' => $row_num, 'field' => 'PAID AMOUNT', 'message' => "Conflicting Paid Amount for Bill '{$ref_no}' between Row #{$first_r} and #{$row_num}.");
						continue;
					}
				}
				if($pay_type_val !== null){
					if($bill_groups[$gkey]['payment_type'] === null){ $bill_groups[$gkey]['payment_type'] = $pay_type_val; }
					elseif(strcasecmp($bill_groups[$gkey]['payment_type'], $pay_type_val) !== 0){
						$errors[] = array('row' => $row_num, 'field' => 'PAYMENT TYPE', 'message' => "Conflicting Payment Type for Bill '{$ref_no}' on Row #{$row_num}.");
						continue;
					}
				}
				if($acct_id_val !== null){
					if($bill_groups[$gkey]['account_id'] === null){
						$bill_groups[$gkey]['account_id'] = $acct_id_val;
						$bill_groups[$gkey]['account_name'] = $acct_name_val;
					} elseif((int)$bill_groups[$gkey]['account_id'] !== (int)$acct_id_val){
						$errors[] = array('row' => $row_num, 'field' => 'ACCOUNT NAME', 'message' => "Conflicting Account Name for Bill '{$ref_no}' on Row #{$row_num}.");
						continue;
					}
				}
				if($note_raw !== '' && $note_raw !== $bill_groups[$gkey]['purchase_note']){
					$bill_groups[$gkey]['purchase_note'] = trim($bill_groups[$gkey]['purchase_note'] . ($bill_groups[$gkey]['purchase_note'] !== '' ? ' | ' : '') . $note_raw);
				}
			}

			$bill_groups[$gkey]['items'][] = array(
				'row'             => $row_num,
				'item_id'         => (int)$item->id,
				'item_code'       => $item->item_code,
				'item_name'       => $item->item_name,
				'purchase_qty'    => $qty,
				'price_per_unit'  => $price_per_unit,
				'tax_id'          => $tax_id,
				'tax_amt'         => $item_tax_amt,
				'tax_type'        => $tax_type,
				'discount_type'   => $item_disc_type,
				'discount_input'  => $item_disc_input,
				'discount_amt'    => $item_disc_amt,
				'unit_total_cost' => $unit_total_cost,
				'total_cost'      => $line_total,
			);
		}

		// Finalize & strictly check every bill's totals
		$validated_bills = array();
		$sum_qty = 0.0;
		$sum_grand = 0.0;
		$sum_paid = 0.0;
		$sum_due = 0.0;
		$sum_items = 0;

		foreach($bill_groups as $bg){
			$subtotal = 0.0;
			$bill_qty = 0.0;
			$item_ids = array();
			foreach($bg['items'] as $li){
				$subtotal += $li['total_cost'];
				$bill_qty += $li['purchase_qty'];
				$item_ids[] = $li['item_id'];
			}
			$subtotal = round($subtotal, 2);
			$other_chg = ($bg['other_charges_input'] !== null) ? round($bg['other_charges_input'], 2) : 0.0;
			$taxable = $subtotal + $other_chg;

			$disc_type = ($bg['discount_to_all_type'] !== null) ? $bg['discount_to_all_type'] : 'in_percentage';
			$disc_in   = ($bg['discount_to_all_input'] !== null) ? round($bg['discount_to_all_input'], 2) : 0.0;
			$tot_disc  = ($disc_type === 'in_fixed') ? $disc_in : round(($taxable * $disc_in) / 100, 2);

			$after_disc = $taxable - $tot_disc;
			if($after_disc < -0.0001){
				$errors[] = array('row' => $bg['first_row'], 'field' => 'DISCOUNT ON ALL', 'message' => "Overall bill discount ({$tot_disc}) exceeds Bill Subtotal + Charges ({$taxable}).");
				continue;
			}
			if($after_disc < 0){ $after_disc = 0.0; }

			$grand_total = $round_off_enabled ? round($after_disc) : round($after_disc, 2);
			$round_off   = round($grand_total - $after_disc, 2);
			$paid_amt    = ($bg['paid_amount'] !== null) ? round($bg['paid_amount'], 2) : 0.0;

			if($paid_amt > ($grand_total + 0.001)){
				$errors[] = array('row' => $bg['first_row'], 'field' => 'PAID AMOUNT', 'message' => "Paid Amount (" . number_format($paid_amt, 2) . ") exceeds Bill Grand Total (" . number_format($grand_total, 2) . ").");
				continue;
			}

			$pay_type = $bg['payment_type'];
			if($paid_amt > 0 && empty($pay_type)){
				if(isset($pay_type_map['cash'])){ $pay_type = $pay_type_map['cash']; }
				elseif(!empty($pay_type_map)){ $pay_type = reset($pay_type_map); }
				else{
					$errors[] = array('row' => $bg['first_row'], 'field' => 'PAYMENT TYPE', 'message' => 'Payment Type is required when Paid Amount > 0.');
					continue;
				}
			}

			$due_amt = max(0.0, round($grand_total - $paid_amt, 2));
			if($paid_amt <= 0){ $pay_stat = 'Unpaid'; }
			elseif($due_amt <= 0.001){ $pay_stat = 'Paid'; }
			else{ $pay_stat = 'Partial'; }

			$bg['segment_id']              = $this->_detect_segment_from_items($item_ids, $default_segment_id);
			$bg['warehouse_id']            = $warehouse_id;
			$bg['other_charges_input']     = ($other_chg > 0) ? $other_chg : null;
			$bg['other_charges_amt']       = ($other_chg > 0) ? $other_chg : null;
			$bg['discount_to_all_input']   = ($disc_in > 0) ? $disc_in : null;
			$bg['discount_to_all_type']    = $disc_type;
			$bg['tot_discount_to_all_amt'] = ($tot_disc > 0) ? $tot_disc : null;
			$bg['subtotal']                = $subtotal;
			$bg['round_off']               = (abs($round_off) > 0.001) ? $round_off : null;
			$bg['grand_total']             = $grand_total;
			$bg['paid_amount']             = $paid_amt;
			$bg['due_amount']              = $due_amt;
			$bg['payment_status']          = $pay_stat;
			$bg['payment_type']            = $pay_type;
			$bg['total_qty']               = $bill_qty;
			$bg['item_count']              = count($bg['items']);

			$validated_bills[] = $bg;
			$sum_qty   += $bill_qty;
			$sum_grand += $grand_total;
			$sum_paid  += $paid_amt;
			$sum_due   += $due_amt;
			$sum_items += $bg['item_count'];
		}

		return array(
			'ok'         => empty($errors),
			'errors'     => $errors,
			'duplicates' => $duplicates,
			'bills'      => $validated_bills,
			'summary'    => array(
				'total_rows'  => $total_data_rows,
				'bill_count'  => count($validated_bills),
				'item_count'  => $sum_items,
				'total_qty'   => round($sum_qty, 2),
				'grand_total' => round($sum_grand, 2),
				'paid_total'  => round($sum_paid, 2),
				'due_total'   => round($sum_due, 2),
			),
		);
	}

	/**
	 * Atomically commit validated Purchase Bills to db_purchase, db_purchaseitems,
	 * db_purchasepayments, ac_transactions, db_items stock, db_warehouseitems, and supplier due.
	 */
	public function import_validated_purchase_bills($parsed, $store_id, $meta){
		$store_id = (int)$store_id;
		$bills = isset($parsed['bills']) ? $parsed['bills'] : array();
		if(empty($parsed['ok']) || empty($bills)){
			return array('ok' => false, 'message' => 'No valid purchase bills available to import.');
		}

		$this->load->model('pos_model');
		$this->db->trans_begin();

		$all_touched_items = array();
		$created_bills = array();

		foreach($bills as $bill){
			$purchase_code = get_init_code('purchase');
			$count_id      = get_count_id('db_purchase');

			$purchase_entry = array(
				'store_id'                => $store_id,
				'warehouse_id'            => (int)$bill['warehouse_id'],
				'segment_id'              => (int)$bill['segment_id'],
				'count_id'                => $count_id,
				'purchase_code'           => $purchase_code,
				'reference_no'            => $bill['reference_no'],
				'purchase_date'           => $bill['purchase_date'],
				'purchase_status'         => $bill['purchase_status'],
				'supplier_id'             => (int)$bill['supplier_id'],
				'other_charges_input'     => $bill['other_charges_input'],
				'other_charges_tax_id'    => null,
				'other_charges_amt'       => $bill['other_charges_amt'],
				'discount_to_all_input'   => $bill['discount_to_all_input'],
				'discount_to_all_type'    => $bill['discount_to_all_type'],
				'tot_discount_to_all_amt' => $bill['tot_discount_to_all_amt'],
				'subtotal'                => $bill['subtotal'],
				'round_off'               => $bill['round_off'],
				'grand_total'             => $bill['grand_total'],
				'purchase_note'           => $bill['purchase_note'],
				'created_date'            => $meta['created_date'],
				'created_time'            => $meta['created_time'],
				'created_by'              => $meta['created_by'],
				'system_ip'               => $meta['system_ip'],
				'system_name'             => $meta['system_name'],
				'status'                  => 1,
			);

			if(!$this->db->insert('db_purchase', $purchase_entry)){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Failed while inserting purchase header record.');
			}
			$purchase_id = (int)$this->db->insert_id();

			foreach($bill['items'] as $li){
				$purchaseitems_entry = array(
					'store_id'        => $store_id,
					'purchase_id'     => $purchase_id,
					'purchase_status' => $bill['purchase_status'],
					'item_id'         => (int)$li['item_id'],
					'purchase_qty'    => $li['purchase_qty'],
					'price_per_unit'  => $li['price_per_unit'],
					'tax_id'          => (int)$li['tax_id'],
					'tax_amt'         => $li['tax_amt'],
					'tax_type'        => $li['tax_type'],
					'discount_type'   => $li['discount_type'],
					'discount_input'  => $li['discount_input'],
					'discount_amt'    => $li['discount_amt'],
					'unit_total_cost' => $li['unit_total_cost'],
					'total_cost'      => $li['total_cost'],
					'description'     => '',
					'status'          => 1,
				);
				if(!$this->db->insert('db_purchaseitems', $purchaseitems_entry)){
					$this->db->trans_rollback();
					return array('ok' => false, 'message' => 'Failed while inserting purchase line items.');
				}
				if(!$this->pos_model->update_items_quantity((int)$li['item_id'])){
					$this->db->trans_rollback();
					return array('ok' => false, 'message' => 'Failed while recalculating stock for item ID ' . (int)$li['item_id']);
				}
				$all_touched_items[(int)$li['item_id']] = array('item_id' => (int)$li['item_id']);
			}

			if((float)$bill['paid_amount'] > 0 && !empty($bill['payment_type'])){
				$payment_code = get_init_code('purchase_payment');
				$purchasepayments_entry = array(
					'store_id'     => $store_id,
					'payment_code' => $payment_code,
					'count_id'     => get_count_id('db_purchasepayments'),
					'purchase_id'  => $purchase_id,
					'payment_date' => $bill['purchase_date'],
					'payment_type' => $bill['payment_type'],
					'payment'      => $bill['paid_amount'],
					'payment_note' => 'Sheet Import Payment' . (!empty($bill['reference_no']) ? (' (' . $bill['reference_no'] . ')') : ''),
					'created_date' => $meta['created_date'],
					'created_time' => $meta['created_time'],
					'created_by'   => $meta['created_by'],
					'system_ip'    => $meta['system_ip'],
					'system_name'  => $meta['system_name'],
					'status'       => 1,
					'account_id'   => !empty($bill['account_id']) ? (int)$bill['account_id'] : null,
					'supplier_id'  => (int)$bill['supplier_id'],
				);
				if(!$this->db->insert('db_purchasepayments', $purchasepayments_entry)){
					$this->db->trans_rollback();
					return array('ok' => false, 'message' => 'Failed while recording purchase payment.');
				}
				$payment_id = (int)$this->db->insert_id();

				if(!empty($bill['account_id'])){
					$acct_ok = insert_account_transaction(array(
						'transaction_type'   => 'PURCHASE PAYMENT',
						'reference_table_id' => $payment_id,
						'debit_account_id'   => (int)$bill['account_id'],
						'credit_account_id'  => null,
						'debit_amt'          => $bill['paid_amount'],
						'credit_amt'         => 0,
						'process'            => 'SAVE',
						'note'               => 'Purchase Sheet Import #' . $purchase_code,
						'transaction_date'   => $bill['purchase_date'],
						'payment_code'       => $payment_code,
						'customer_id'        => null,
						'supplier_id'        => (int)$bill['supplier_id'],
					));
					if(!$acct_ok){
						$this->db->trans_rollback();
						return array('ok' => false, 'message' => 'Failed while posting account transaction.');
					}
				}
			}

			if(!$this->update_purchase_payment_status($purchase_id)){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Failed while updating supplier due & payment status.');
			}

			$created_bills[] = array(
				'id'            => $purchase_id,
				'purchase_code' => $purchase_code,
				'reference_no'  => $bill['reference_no'],
				'supplier_name' => $bill['supplier_name'],
				'segment_id'    => (int)$bill['segment_id'],
				'grand_total'   => $bill['grand_total'],
				'paid_amount'   => $bill['paid_amount'],
				'due_amount'    => $bill['due_amount'],
			);
		}

		if(!empty($all_touched_items)){
			if(!update_warehouse_items(array_values($all_touched_items))){
				$this->db->trans_rollback();
				return array('ok' => false, 'message' => 'Failed while syncing warehouse stock.');
			}
		}

		if($this->db->trans_status() === FALSE){
			$this->db->trans_rollback();
			return array('ok' => false, 'message' => 'Database transaction failed during Purchase import.');
		}

		$this->db->trans_commit();

		if(function_exists('log_pos_notification') && !empty($created_bills)){
			$summary = $parsed['summary'];
			log_pos_notification(array(
				'store_id' => $store_id,
				'category' => 'purchase',
				'title'    => count($created_bills) . ' Purchase Bill(s) Imported via Sheet',
				'message'  => $summary['item_count'] . ' line item(s), Qty: ' . $summary['total_qty'] . ' — Grand Total: ' . store_number_format($summary['grand_total']) . ' (Paid: ' . store_number_format($summary['paid_total']) . ', Due: ' . store_number_format($summary['due_total']) . ')',
				'link_url' => 'purchase',
				'icon'     => 'fa-file-excel-o',
				'color'    => 'blue',
				'ref_type' => 'db_purchase_import',
				'ref_id'   => (int)$created_bills[0]['id'],
			));
		}

		return array(
			'ok'            => true,
			'created_bills' => $created_bills,
		);
	}
}
