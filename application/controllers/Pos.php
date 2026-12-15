<?php
defined('BASEPATH') OR exit('No direct script access allowed');

//use chillerlan\QRCode\{QRCode, QROptions};


class Pos extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		$this->load->model('pos_model','pos_model');
		$this->load->helper('sms_template_helper');
	}

	public function is_sms_enabled(){
		return is_sms_enabled();
	}
	
	public function index()
	{
		$this->permission_check('pos');
		$data=$this->data;

		//Sales Code
		$init_code=get_only_init_code('sales');
      	$count_id=get_last_count_id('db_sales');

		$data['page_title']='POS';
		$data['init_code']=$init_code;
		$data['count_id']=$count_id;
		

		$data['warehouse_id'] = '';
		$data['result'] = $this->get_hold_invoice_list();
		$data['tot_count'] = $this->get_hold_invoice_count();
		$this->load->view('pos',$data);
	}

	//adding new item from Modal
	public function newcustomer(){
	
		$this->form_validation->set_rules('customer_name', 'Customer Name', 'trim|required');
		
		if ($this->form_validation->run() == TRUE) {
			$this->load->model('customers_model');
			$result=$this->customers_model->verify_and_save();
			//fetch latest item details
			$res=array();
			$query=$this->db->query("select id,customer_name,mobile,delete_bit from db_customers order by id desc limit 1");
			$res['id']=$query->row()->id;
			$res['customer_name']=$query->row()->customer_name;
			$res['mobile']=$query->row()->mobile;
			$res['delete_bit']=(int)$query->row()->delete_bit;
			$res['result']=$result;
			
			echo json_encode($res);

		} 
		else {
			echo "Please Fill Compulsory(* marked) Fields.";
		}
	}

	public function get_details(){
		echo $this->pos_model->get_details();
	}
	public function receive_order(){
	    echo $this->pos_model->receive_order();
	}
	public function pos_save_update(){
		$amend_sales_id = (int)$this->input->post('amend_sales_id');
		if($amend_sales_id > 0){
			echo "Error: Loaded invoice is in Edit/Update mode. Please use Save & Update instead of creating a new bill.";
			return;
		}
	    $response = $this->pos_model->pos_save_update();

	    $explode = explode("<<<###>>>",$response);
	    if($explode['0']=='success'){
	    	$init_code=get_only_init_code('sales');
      		$count_id=get_last_count_id('db_sales');
      		$cust_rec = get_customer_details($_REQUEST['customer_id']);
      		$customer_remaining_advance = $cust_rec ? $cust_rec->tot_advance : 0;
      		$this->load->model('sales_model');
      		$customer_new_prev_due = store_number_format($this->sales_model->get_customer_live_due($_REQUEST['customer_id']), false);
	    	$response .="<<<###>>>".$init_code."<<<###>>>".$count_id."<<<###>>>".$customer_remaining_advance."<<<###>>>".$customer_new_prev_due;
	    }
	    echo $response;
	}
	public function edit($sales_id){
		$this->belong_to('db_sales',$sales_id);
		$this->permission_check('sales_edit');
	    $data=$this->data;
	    $data['sales_id']=$sales_id;
	    $data['page_title']='POS Update';

	    //Get sales details
	    $sales_details = get_sales_details($sales_id);
	    $customer_id = $sales_details->customer_id;
	    $init_code = $sales_details->init_code;
	    $count_id = $sales_details->count_id;

	    $data['warehouse_id'] = '';
	    
	    $data['customer_id']=$customer_id;
	    $data['init_code']=$init_code;
	    $data['count_id']=$count_id;
	    $data['result'] = $this->get_hold_invoice_list();
		$data['tot_count'] = $this->get_hold_invoice_count();
		$this->load->view('pos',$data);
	}
	public function fetch_sales($sales_id){
	    $result=$this->pos_model->edit_pos($sales_id);
	}
	/* ######################################## HOLD INVOICE ############################# */
	public function hold_invoice(){
	    echo $this->pos_model->hold_list_save_update();
	}
	public function hold_invoice_list(){
		$data =array();
		$data['result'] = $this->get_hold_invoice_list();
		$data['tot_count'] = $this->get_hold_invoice_count();
		echo json_encode($data);
	}

	public function get_hold_invoice_list(){
		$data =array();
		$result= $this->pos_model->hold_invoice_list();
		return $result;
	}
	public function get_hold_invoice_count(){
		$q1=$this->db->query("SELECT * FROM db_hold WHERE store_id=".get_current_store_id());
		return $q1->num_rows();
	}
	public function hold_invoice_delete($invoice_id){
		$result=$this->pos_model->hold_invoice_delete($invoice_id);
		echo trim($result);
	}
	public function hold_invoice_edit(){
		echo $this->pos_model->hold_invoice_edit();
	}
	public function add_payment_row(){
		return $this->load->view('modals_pos_payment/modal_payments_multi_sub');
	}

	public function print_qr($data='')
	{
		$this->load->model('Qrcode_model','qr');

		return $this->qr->qr_image($data);

		exit;

		$data  = trim($data);	

		//if the parameter value has slash
		$data = base64_decode(str_replace('-', '=', str_replace('_', '/', $data)));

		// quick and simple:
		//return '<img src="'.(new QRCode)->render($data).'" alt="QR Code" />';
		$options = new QROptions([
			
		]);

		return (!empty($data)) ? '<img src="'.(new QRCode($options))->render($data).'" alt="QR Code" />' : '';		
	}

	//Print sales POS invoice 
	public function print_invoice_pos($sales_id){
		if(!$this->permissions('sales_add') && !$this->permissions('sales_edit')){
			$this->show_access_denied_page();
		}
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_invoice');
		$data=array_merge($data,array('sales_id'=>$sales_id));
		
		$this->load->view('sal-invoice-pos',$data);
		
	}
	public function get_item_details(){
		echo $this->pos_model->get_item_details($this->input->post('item_id'));
	}

	public function find_customer_by_mobile(){
		if(!$this->permissions('pos') && !$this->permissions('sales_add')){
			echo json_encode(array('found' => false, 'error' => 'Permission denied'));
			return;
		}
		$mobile = $this->input->post('mobile', true);
		echo json_encode($this->pos_model->find_customer_by_mobile($mobile));
	}

	public function ajax_search_invoices(){
		if(!$this->permissions('pos') && !$this->permissions('sales_view')){
			echo json_encode(array('results' => array(), 'pagination' => array('more' => false)));
			return;
		}
		$q           = trim((string)$this->input->post('q', true));
		$customer_id = (int)$this->input->post('customer_id');
		$segment_id  = (int)$this->input->post('segment_id');
		$page        = max(1, (int)$this->input->post('page'));
		echo json_encode($this->pos_model->search_invoices_for_pos($q, $customer_id, $segment_id, $page));
	}

	public function fetch_invoice_for_amendment($sales_id = 0){
		$sales_id = (int)$sales_id;
		if($sales_id <= 0){
			echo json_encode(array('ok' => false, 'message' => 'Invalid invoice ID'));
			return;
		}
		$this->belong_to('db_sales', $sales_id);
		if(!$this->permissions('pos_amendment')){
			echo json_encode(array('ok' => false, 'message' => 'Permission denied'));
			return;
		}
		echo json_encode($this->pos_model->fetch_invoice_for_amendment($sales_id));
	}

	public function save_invoice_amendment(){
		if(!$this->permissions('pos_amendment')){
			echo json_encode(array('ok' => false, 'message' => 'Permission denied'));
			return;
		}
		$sales_id = (int)$this->input->post('amend_sales_id');
		if($sales_id <= 0){
			echo json_encode(array('ok' => false, 'message' => 'Invalid invoice selected'));
			return;
		}
		$this->belong_to('db_sales', $sales_id);
		echo json_encode($this->pos_model->save_invoice_amendment());
	}

	public function collect_customer_due(){
		if(!$this->permissions('pos') && !$this->permissions('sales_payment_add') && !$this->permissions('sales_add')){
			echo json_encode(array('ok' => false, 'message' => 'Permission denied'));
			return;
		}
		echo json_encode($this->pos_model->collect_customer_due());
	}

	public function pay_customer_refund(){
		if(!$this->permissions('pos') && !$this->permissions('sales_return_payment_add') && !$this->permissions('sales_return_add')){
			echo json_encode(array('ok' => false, 'message' => 'Permission denied'));
			return;
		}
		echo json_encode($this->pos_model->pay_customer_refund());
	}

	public function customer_invoices($sales_id_seg = 0){
		if(!$this->permissions('pos') && !$this->permissions('sales_view')){
			$this->show_access_denied_page();
		}
		$customer_id = (int)$this->input->get('customer_id');
		$sales_id    = (int)$this->input->get('sales_id');
		if($sales_id <= 0 && (int)$sales_id_seg > 0){
			$sales_id = (int)$sales_id_seg;
		}
		$viewer_data = $this->pos_model->get_customer_invoices_viewer_data($customer_id, $sales_id);
		$data = array_merge($this->data, $viewer_data);
		$data['page_title'] = 'Customer Invoices & History';
		$this->load->view('pos-customer-invoices', $data);
	}

}
