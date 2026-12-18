<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Dompdf\Dompdf;
use Dompdf\Options;

class Sales_return extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		$this->load->model('sales_return_model','sales');
		$this->load->helper('sms_template_helper');
	}

	public function is_sms_enabled(){
		return is_sms_enabled();
	}

	public function index()
	{
		$this->permission_check('sales_return_view');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_returns_list');
		$this->load->view('sales-return-list',$data);
	}

	public function create(){
		$this->permission_check('sales_return_add');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_return');
		$data['oper']='create_new_return';
		$data['subtitle']='Select Invoice to Return & Update';
		$data['segment_id']=(int)$this->input->get('segment_id');
		$this->load->view('sales-return', $data);
	}

  public function add($id){
  		$this->belong_to('db_sales',$id);
  		if(!$this->permissions('sales_return_add') && !$this->permissions('sales_return_edit')){
			$this->show_access_denied_page();
		}
  		$q2=$this->db->query("select sales_status, segment_id from db_sales where id=".(int)$id);
  		if($q2->num_rows()==0){ show_404();exit(); }
		if($q2->row()->sales_status=='Quotation'){
			$this->session->set_flashdata('warning','Sorry! Quotation could not be returned!');
			redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : base_url('sales'));
			exit();
		}
		$existing_returns = $this->db->select('id, return_code, return_date, grand_total, paid_amount, payment_status')
			->from('db_salesreturn')
			->where('sales_id', (int)$id)
			->order_by('id', 'desc')
			->get()->result();

	    $data=$this->data;
	    $data['sales_id']=(int)$id;
	    $data['existing_returns']=$existing_returns;
	    $seg_get = (int)$this->input->get('segment_id');
	    $data['segment_id'] = ($seg_get > 0) ? $seg_get : (int)$q2->row()->segment_id;
	    $data['page_title']=$this->lang->line('sales_return');
	    $data['oper']='return_against_sales';
	    $data['subtitle']='Return Items & Update Invoice';
	    $this->load->view('sales-return', $data);
	  }

	public function ajax_search_sales_invoices(){
		$this->permission_check('sales_return_add');
		$q = trim((string)$this->input->get('q'));
		$customer_id = (int)$this->input->get('customer_id');
		$segment_id = (int)$this->input->get('segment_id');
		$page = max(1, (int)$this->input->get('page'));
		$limit = 30;
		$offset = ($page - 1) * $limit;

		$this->db->select("s.id, s.sales_code, s.sales_date, s.grand_total, s.paid_amount, s.payment_status, COALESCE(s.return_bit,0) AS return_bit, c.customer_name, c.mobile, COALESCE(s.segment_id, 0) AS segment_id");
		$this->db->from("db_sales s");
		$this->db->join("db_customers c", "c.id = s.customer_id", "inner");
		$this->db->where("s.store_id", get_current_store_id());
		$this->db->where("s.sales_status", "Final");
		if($segment_id > 0){
			$this->db->where("s.segment_id", $segment_id);
		}
		if($customer_id > 0){
			$this->db->where("s.customer_id", $customer_id);
		}
		if($q !== ''){
			$like = $this->db->escape_like_str($q);
			$this->db->where("(s.sales_code LIKE '%{$like}%' OR COALESCE(s.reference_no,'') LIKE '%{$like}%' OR c.customer_name LIKE '%{$like}%' OR COALESCE(c.mobile,'') LIKE '%{$like}%')");
		}
		$this->db->order_by("s.sales_date DESC, s.id DESC");
		$this->db->limit($limit + 1, $offset);
		$rows = $this->db->get()->result();

		$has_more = count($rows) > $limit;
		if($has_more){ array_pop($rows); }

		$items_summary = array();
		if(!empty($rows)){
			$ids = implode(',', array_map(function($r){ return (int)$r->id; }, $rows));
			$it_q = $this->db->query("
				SELECT si.sales_id, GROUP_CONCAT(CONCAT(i.item_name, ' x', ROUND(si.sales_qty, 2)) ORDER BY si.id SEPARATOR ', ') AS summary
				FROM db_salesitems si
				JOIN db_items i ON i.id = si.item_id
				WHERE si.sales_id IN ({$ids})
				GROUP BY si.sales_id
			")->result();
			foreach($it_q as $ir){
				$items_summary[(int)$ir->sales_id] = $ir->summary;
			}
		}

		$results = array();
		foreach($rows as $r){
			$due = max(0, (float)$r->grand_total - (float)$r->paid_amount);
			$items_txt = isset($items_summary[(int)$r->id]) ? $items_summary[(int)$r->id] : '';
			$results[] = array(
				'id'         => (int)$r->id,
				'text'       => $r->sales_code . ' | ' . show_date($r->sales_date) . ' | ' . $r->customer_name . ' (Total: ' . store_number_format($r->grand_total) . ')',
				'sales_code' => $r->sales_code,
				'sales_date' => show_date($r->sales_date),
				'customer'   => $r->customer_name,
				'mobile'     => $r->mobile,
				'total'      => store_number_format($r->grand_total),
				'paid'       => store_number_format($r->paid_amount),
				'due'        => store_number_format($due),
				'returned'   => ((int)$r->return_bit === 1),
				'items'      => $items_txt,
				'segment_id' => (int)$r->segment_id,
			);
		}
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array('results' => $results, 'pagination' => array('more' => $has_more)));
		exit;
	}

	public function sales_save_and_update(){
		$this->form_validation->set_rules('return_date', 'Return Date', 'trim|required');
		$this->form_validation->set_rules('customer_id', 'Customer Name', 'trim|required');
		
		if ($this->form_validation->run() == TRUE) {
	    	$result = $this->sales->verify_save_and_update();
	    	echo $result;
		} else {
			echo "Please Fill Compulsory(* marked) Fields.";
		}
	}
	
	
	public function edit($id){
		$this->belong_to('db_salesreturn',$id);
		$this->permission_check('sales_return_edit');
		$data=$this->data;
		$data=array_merge($data,array('return_id'=>$id));
		$data['oper']='edit_existing_return';
		$data['subtitle']=$this->lang->line('edit_return_sales_entry');;
		$data['page_title']=$this->lang->line('sales_return');
		$this->load->view('sales-return', $data);
	}
	

	public function ajax_list()
	{
		$list = $this->sales->get_datatables();
		
		$data = array();
		$no = $_POST['start'];
		foreach ($list as $sales) {
			
			$no++;
			$row = array();
			$row[] = '<input type="checkbox" name="checkbox[]" value='.$sales->id.' class="checkbox column_checkbox" >';
			
			$row[] = show_date($sales->return_date);
			$row[] = $sales->sales_code;
			$row[] = $sales->return_code;
			$row[] = $sales->return_status;
			$row[] = $sales->reference_no;
			$row[] = $sales->customer_name;
			
			$row[] = store_number_format($sales->grand_total);
			$row[] = store_number_format($sales->paid_amount);
					$str='';
					if($sales->payment_status=='Unpaid')
			          $str= "<span class='label label-danger' style='cursor:pointer'>Unpaid </span>";
			        if($sales->payment_status=='Partial')
			          $str="<span class='label label-warning' style='cursor:pointer'> Partial </span>";
			        if($sales->payment_status=='Paid')
			          $str="<span class='label label-success' style='cursor:pointer'> Paid </span>";

			$row[] = $str;
			$row[] = ($sales->created_by);

					
					 	$str1='sales_return/edit/';
					

					$str2 = '<div class="btn-group" title="View Account">
										<a class="btn btn-primary btn-o dropdown-toggle" data-toggle="dropdown" href="#">
											Action <span class="caret"></span>
										</a>
										<ul role="menu" class="dropdown-menu dropdown-light pull-right">';
											if($this->permissions('sales_return_view'))
											$str2.='<li>
												<a title="View Invoice" href="'.base_url().'sales_return/invoice/'.$sales->id.'" >
													<i class="fa fa-fw fa-eye text-blue"></i>View sales
												</a>
											</li>';

											if($this->permissions('sales_return_edit'))
											$str2.='<li>
												<a title="Update Record ?" href="'.base_url().''.$str1.$sales->id.'">
													<i class="fa fa-fw fa-edit text-blue"></i>Edit
												</a>
											</li>';

											if($this->permissions('sales_return_payment_view'))
											$str2.='<li>
												<a title="Pay" class="pointer" onclick="view_payments('.$sales->id.')" >
													<i class="fa fa-fw fa-money text-blue"></i>View Payments
												</a>
											</li>';

											if($this->permissions('sales_return_payment_add'))
											$str2.='<li>
												<a title="Pay" class="pointer" onclick="pay_now('.$sales->id.')" >
													<i class="fa fa-fw fa-hourglass-half text-blue"></i>Pay Now
												</a>
											</li>';

											if($this->permissions('sales_return_add') || $this->permissions('sales_return_edit'))
											$str2.='<li>
												<a title="Take Print" target="_blank" href="sales_return/print_invoice/'.$sales->id.'">
													<i class="fa fa-fw fa-print text-blue"></i>Print
												</a>
											</li>

											<li>
												<a title="Download PDF" target="_blank" href="'.base_url().'sales_return/pdf/'.$sales->id.'">
													<i class="fa fa-fw fa-file-pdf-o text-blue"></i>PDF
												</a>
											</li>
											';

											if(!empty($sales->sales_id)){
											$str2.='<li>
												<a title="Print Updated Sales Invoice (With Dates)" target="_blank" href="'.base_url().'sales/print_invoice/'.$sales->sales_id.'">
													<i class="fa fa-fw fa-print text-green"></i>Print Updated Invoice
												</a>
											</li>
											<li>
												<a title="Updated Sales Invoice PDF" target="_blank" href="'.base_url().'pdf/sales/'.$sales->sales_id.'">
													<i class="fa fa-fw fa-file-pdf-o text-green"></i>Updated Invoice PDF
												</a>
											</li>';
											}

											if($this->permissions('sales_return_delete'))
											$str2.='<li>
												<a style="cursor:pointer" title="Delete Record ?" onclick="delete_return(\''.$sales->id.'\')">
													<i class="fa fa-fw fa-trash text-red"></i>Delete
												</a>
											</li>
											
										</ul>
									</div>';			

			$row[] = $str2;

			$data[] = $row;
		}

		$output = array(
						"draw" => $_POST['draw'],
						"recordsTotal" => $this->sales->count_all(),
						"recordsFiltered" => $this->sales->count_filtered(),
						"data" => $data,
				);
		//output to json format
		echo json_encode($output);
	}
	public function update_status(){
		$this->permission_check('sales_return_edit');
		$id=$this->input->post('id');
		$status=$this->input->post('status');

		
		$result=$this->sales->update_status($id,$status);
		return $result;
	}
	public function delete_return(){
		$this->permission_check_with_msg('sales_return_delete');
		$id=$this->input->post('q_id');
		echo $this->sales->delete_return($id);
	}
	public function multi_delete(){
		$this->permission_check_with_msg('sales_return_delete');
		$ids=implode (",",$_POST['checkbox']);
		echo $this->sales->delete_return($ids);
	}


	//Table ajax code
	public function search_item(){
		$q=$this->input->get('q');
		$result=$this->sales->search_item($q);
		echo $result;
	}
	public function find_item_details(){
		$id=$this->input->post('id');
		
		$result=$this->sales->find_item_details($id);
		echo $result;
	}

	//sales invoice form
	public function invoice($id)
	{	
		$this->belong_to('db_salesreturn',$id);
		if(!$this->permissions('sales_return_add') && !$this->permissions('sales_return_edit')){
			$this->show_access_denied_page();
		}
		$data=$this->data;
		$data=array_merge($data,array('return_id'=>$id));
		$data['page_title']=$this->lang->line('sales_return_invoice');
		$this->load->view('sal-return-invoice',$data);
	}
	
	//Print sales invoice 
	public function print_invoice($return_id)
	{
		$this->belong_to('db_salesreturn',$return_id);
		if(!$this->permissions('sales_return_add') && !$this->permissions('sales_return_edit')){
			$this->show_access_denied_page();
		}
		$data=$this->data;
		$data=array_merge($data,array(
			'return_id'    => $return_id,
			'paper_size'   => resolve_invoice_paper_size(),
			'is_pdf'       => false,
			'pdf_url_a4'   => base_url('sales_return/pdf/'.$return_id.'?paper=a4'),
			'pdf_url_half' => base_url('sales_return/pdf/'.$return_id.'?paper=half_a4'),
		));
		$data['page_title']=$this->lang->line('return_invoice');
		$this->load->view('print-sales-return-invoice-2',$data);
		
	}

	//Print sales POS invoice 
	public function print_invoice_pos($return_id)
	{
		$this->belong_to('db_salesreturn',$return_id);
		if(!$this->permissions('sales_return_add') && !$this->permissions('sales_return_edit')){
			$this->show_access_denied_page();
		}
		$data=$this->data;
		$data=array_merge($data,array('return_id'=>$return_id));
		$data['page_title']=$this->lang->line('sales_return_invoice');
		$this->load->view('sal-invoice-pos',$data);
	}
	public function pdf($return_id){
		$this->belong_to('db_salesreturn',$return_id);
		if(!$this->permissions('sales_return_add') && !$this->permissions('sales_return_edit')){
			$this->show_access_denied_page();
		}
		
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_invoice');
        $data=array_merge($data,array(
			'return_id'  => $return_id,
			'paper_size' => resolve_invoice_paper_size(),
			'is_pdf'     => true,
		));
      
		$this->load->view('print-sales-return-invoice-2',$data);
       

        // Get output html
        $html = $this->output->get_output();

        $options = new Options();
		$options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);

        // Load HTML content
        $dompdf->loadHtml($html,'UTF-8');
        
        // (Optional) Setup the paper size and orientation
        $dompdf->setPaper('A4', 'portrait');/*landscape or portrait*/
        
        // Render the HTML as PDF
        $dompdf->render();
        
        // Output the generated PDF (1 = download and 0 = preview)
        $dompdf->stream("Sales-return-$return_id-".date('M')."_".date('d')."_".date('Y'), array("Attachment"=>0));
	}
	
	

	
	/*v1.1*/
	public function return_row_with_data($rowcount,$item_id){
		echo $this->sales->get_items_info($rowcount,$item_id);
	}
	/*Retrive existing return list*/
	public function return_sales_list($return_id){
		echo $this->sales->return_sales_list($return_id);
	}
	/*Sales List from existing sales entry*/
	public function sales_list($sales_id){
		echo $this->sales->sales_list($sales_id);
	}
	public function delete_payment(){
		$this->permission_check_with_msg('sales_return_payment_delete');
		$payment_id = $this->input->post('payment_id');
		echo $this->sales->delete_payment($payment_id);
	}
	public function show_pay_now_modal(){
		$this->permission_check_with_msg('sales_return_view');
		$return_id=$this->input->post('return_id');
		echo $this->sales->show_pay_now_modal($return_id);
	}
	public function save_payment(){
		$this->permission_check_with_msg('sales_return_add');
		echo $this->sales->save_payment();
	}
	public function view_payments_modal(){
		$this->permission_check_with_msg('sales_return_view');
		$return_id=$this->input->post('return_id');
		echo $this->sales->view_payments_modal($return_id);
	}
}
