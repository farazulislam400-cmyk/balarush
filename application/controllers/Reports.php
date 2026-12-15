<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		$this->load->model('reports_model','reports');
	}
	
	
	//Supplier Items Report 
	public function supplier_items(){
		$this->permission_check('supplier_items_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('supplier_items_report');
		$this->load->view('report-supplier_items', $data);
	}
	public function show_supplier_items_report(){
		echo $this->reports->show_supplier_items_report();
	}
	
	//Sales Report 
	public function sales(){
		$this->permission_check('sales_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_report');
		$this->load->view('report-sales', $data);
	}
	public function show_sales_report(){
		echo $this->reports->show_sales_report();
	}

	//Sales Return Report 
	public function sales_return(){
		$this->permission_check('sales_return_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_return_report');
		$this->load->view('report-sales-return', $data);
	}
	public function show_sales_return_report(){
		echo $this->reports->show_sales_return_report();
	}

	//Purchase report
	public function purchase(){
		$this->permission_check('purchase_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('purchase_report');
		$this->load->view('report-purchase', $data);
	}
	public function show_purchase_report(){
		echo $this->reports->show_purchase_report();
	}

	//Purchase Return report
	public function purchase_return(){
		$this->permission_check('purchase_return_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('purchase_return_report');
		$this->load->view('report-purchase-return', $data);
	}
	public function show_purchase_return_report(){
		echo $this->reports->show_purchase_return_report();
	}

	//Expense report
	public function expense(){
		$this->permission_check('expense_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('expense_report');
		$this->load->view('report-expense', $data);
	}
	public function show_expense_report(){
		echo $this->reports->show_expense_report();
	}
	//Profit report
	public function profit_loss(){
		$this->permission_check('profit_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('profit_and_loss_report');
		$data['pl_filters']=$this->reports->get_pl_filter_options();
		$this->load->view('report-profit-loss', $data);
	}
	public function get_modern_profit_loss(){
		$this->permission_check('profit_report');
		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($this->reports->get_modern_profit_loss()));
	}
	public function get_profit_by_item(){
		echo $this->reports->get_profit_by_item();
	}
	public function get_profit_by_invoice(){
		echo $this->reports->get_profit_by_invoice();
	}

	//Summary report
	public function stock(){
		$this->permission_check('stock_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('stock_report');
		$this->load->view('report-stock', $data);
	}
	/*Stock Report*/
	public function show_stock_report(){
		return $this->reports->show_stock_report();
	}
	public function brand_wise_stock(){
		return $this->reports->brand_wise_stock();
	}
	public function get_stock_report(){
		$data = array(
			'item_wise_report' => $this->show_stock_report(),
			'brand_wise_stock' => $this->brand_wise_stock(),
			//'category_wise_stock' => $this->category_wise_stock(),
		);
		//print_r($data);exit;
		echo json_encode($data); 
	}

	//Item Sales Report 
	public function item_sales(){
		$this->permission_check('item_sales_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('item_sales_report');
		$this->load->view('report-sales-item', $data);
	}
	public function show_item_sales_report(){
		echo $this->reports->show_item_sales_report();
	}
	//Return Item Report 
	public function return_item(){
		$this->permission_check('return_items_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('return_items_report');
		$this->load->view('report-return-item', $data);
	}
	public function show_return_items_report(){
		echo $this->reports->show_return_items_report();
	}
	
	//Purchase Payments report
	public function purchase_payments(){
		$this->permission_check('purchase_payments_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('purchase_payments_report');
		$this->load->view('report-purchase-payments', $data);
	}
	public function show_purchase_payments_report(){
		echo $this->reports->show_purchase_payments_report();
	}

	//Sales Payments report
	public function sales_payments(){
		$this->permission_check('sales_payments_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_payments_report');
		$this->load->view('report-sales-payments', $data);
	}
	public function show_sales_payments_report(){
		echo $this->reports->show_sales_payments_report();
	}

	//Sales Return Payments report
	public function sales_return_payments(){
		$this->permission_check('sales_payments_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_return_payments_report');
		$this->load->view('report-sales-return-payments', $data);
	}
	public function show_sales_return_payments_report(){
		echo $this->reports->show_sales_return_payments_report();
	}

	//Expired Items Report 
	public function expired_items(){
		$this->permission_check('expired_items_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('expired_items_report');
		$this->load->view('report-expired-items', $data);
	}
	public function show_expired_items_report(){
		echo $this->reports->show_expired_items_report();
	}
	public function get_profit_loss_report(){
		echo json_encode($this->reports->get_profit_loss_report());
	}


	//Item Sales Report 
	public function seller_points(){
		$this->permission_check('seller_points_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('seller_points_report');
		$this->load->view('report-seller-points', $data);
	}
	public function show_seller_points_report(){
		echo $this->reports->show_seller_points_report();
	}
	
	//Sales Tax Report 
	public function sales_tax(){
		$this->permission_check('sales_tax_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_tax_report');
		$this->load->view('report-sales-tax', $data);
	}
	public function show_sales_tax_report(){
		echo $this->reports->show_sales_tax_report();
	}

	//purchase Tax Report 
	public function purchase_tax(){
		$this->permission_check('purchase_tax_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('purchase_tax_report');
		$this->load->view('report-purchase-tax', $data);
	}
	public function show_purchase_tax_report(){
		echo $this->reports->show_purchase_tax_report();
	}

	//GSTR-1 Report 
	public function gstr_1(){
		$this->permission_check('gstr_1_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('gstr_1_report');
		$this->load->view('gst/report-gstr-1', $data);
	}
	public function show_gstr_1_report(){
		echo $this->reports->show_gstr_1_report();
	}
	//GSTR-2 Report 
	public function gstr_2(){
		$this->permission_check('gstr_2_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('gstr_2_report');
		$this->load->view('gst/report-gstr-2', $data);
	}
	public function show_gstr_2_report(){
		echo $this->reports->show_gstr_2_report();
	}

	//Customer Sales Item GST Report 
	public function sales_gst_report(){
		$this->permission_check('sales_gst_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_gst_report');
		$this->load->view('gst/report-sales-gst', $data);
	}
	public function show_sales_gst_report(){
		echo $this->reports->show_sales_gst_report();
	}
	//Purchase Item GST Report 
	public function purchase_gst_report(){
		$this->permission_check('purchase_gst_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('purchase_gst_report');
		$this->load->view('gst/report-purchase-gst', $data);
	}
	public function show_purchase_gst_report(){
		echo $this->reports->show_purchase_gst_report();
	}
	
	//Sales Report 
	public function customer_orders(){
		$this->permission_check('customer_orders_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('customer_orders');
		$this->load->view('report-customer-orders', $data);
	}
	public function show_customer_orders(){
		echo $this->reports->show_customer_orders();
	}

	//Delivery sheet report
	public function delivery_sheet(){
		$this->permission_check('delivery_sheet_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('delivery_sheet_report');
		$this->load->view('report-delivery-sheet', $data);
	}
	public function show_delivery_sheet(){
		echo $this->reports->show_delivery_sheet();
	}

	//Load sheet report
	public function load_sheet(){
		$this->permission_check('load_sheet_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('load_sheet_report');
		$this->load->view('report-load-sheet', $data);
	}
	public function show_load_sheet(){
		echo $this->reports->show_load_sheet();
	}
	
	//Sales & payments records 
	public function sales_and_payments(){
		$this->permission_check('sales_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_and_payments_report');
		$this->load->view('report-sales-and-payments', $data);
	}
	public function sales_and_payments_report(){
		echo $this->reports->sales_and_payments_report();
	}

	//Item Sales Report 
	public function stock_transfer(){
		$this->permission_check('stock_transfer_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('stock_transfer_report');
		$this->load->view('report-stock-transfer', $data);
	}
	public function show_stock_transfer_report(){
		echo $this->reports->show_stock_transfer_report();
	}

	// Sales Summary Report 
	public function sales_summary(){
		$this->permission_check('sales_summary_report');
		$data=$this->data;
		$data['page_title']=$this->lang->line('sales_summary_report');
		$this->load->view('report-sales-summary', $data);
	}
	public function show_sales_summary_report(){
		echo $this->reports->show_sales_summary_report();
	}

	// Owner Overall Business Report (Outside Segments)
	public function overall_report(){
		if(!$this->permissions('owner_overall_report') && !is_admin()){
			$this->show_access_denied_page(); exit;
		}
		$data = $this->data;
		$data['page_title'] = 'Owner Overall Business Report';

		$preset        = $this->input->get('preset');
		$from_date     = trim((string)$this->input->get('from_date'));
		$to_date       = trim((string)$this->input->get('to_date'));
		$segment_id    = (int)$this->input->get('segment_id');
		$account_id    = (int)$this->input->get('account_id');
		$payment_type  = strtoupper(trim((string)$this->input->get('payment_type')));
		$channel_group = strtolower(trim((string)$this->input->get('channel_group')));

		if($preset === '' && $from_date === '' && $to_date === ''){
			$preset = 'this_year';
		}
		if($preset !== '' && $preset !== 'custom'){
			$today = date('Y-m-d');
			switch($preset){
				case 'today':      $from_date = $today; $to_date = $today; break;
				case '7days':      $from_date = date('Y-m-d', strtotime('-6 days')); $to_date = $today; break;
				case 'this_month': $from_date = date('Y-m-01'); $to_date = date('Y-m-t'); break;
				case 'last_month': $from_date = date('Y-m-01', strtotime('first day of last month')); $to_date = date('Y-m-t', strtotime('last day of last month')); break;
				case 'this_year':  $from_date = date('Y-01-01'); $to_date = $today; break;
				case 'all':        $from_date = ''; $to_date = ''; break;
			}
		}

		$filters = array(
			'segment_id'    => $segment_id,
			'account_id'    => $account_id,
			'payment_type'  => $payment_type,
			'channel_group' => $channel_group,
		);

		$report = $this->reports->get_overall_owner_report($from_date, $to_date, $filters);
		$data['preset']        = $preset ?: 'custom';
		$data['from_date']     = $from_date;
		$data['to_date']       = $to_date;
		$data['segment_id']    = $segment_id;
		$data['account_id']    = $account_id;
		$data['payment_type']  = $payment_type;
		$data['channel_group'] = $channel_group;
		$data['report']        = $report;

		$export_mode = $this->input->get('export');
		if($export_mode === 'csv'){
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename="owner_overall_report_' . date('Y-m-d') . '.csv"');
			$out = fopen('php://output', 'w');
			fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
			fputcsv($out, ['Segment', 'Invoices', 'Qty Sold', 'Gross Sales', 'Sales Return', 'Net Sales', 'Collected (Paid)', 'Cash', 'Bank/MFS', 'Commission', 'Invoice Due', 'Purchases', 'Pur. Return', 'Net Purchases', 'Gross Profit', 'Stock Qty', 'Stock Value (Cost)']);
			foreach($report['segments'] as $seg){
				fputcsv($out, [
					$seg['segment_name'], $seg['invoice_count'], number_format($seg['total_qty'],2,'.',''),
					number_format($seg['total_sales'],2,'.',''), number_format($seg['return_sales'],2,'.',''),
					number_format($seg['net_sales'],2,'.',''), number_format($seg['total_paid'],2,'.',''),
					number_format($seg['cash_paid'],2,'.',''), number_format($seg['bank_paid'],2,'.',''),
					number_format($seg['total_commission'],2,'.',''), number_format($seg['total_due'],2,'.',''),
					number_format($seg['purchase_total'],2,'.',''), number_format($seg['return_purchases'],2,'.',''),
					number_format($seg['net_purchases'],2,'.',''), number_format($seg['gross_profit'],2,'.',''),
					number_format($seg['stock_qty'],2,'.',''), number_format($seg['stock_cost_val'],2,'.','')
				]);
			}
			fclose($out);
			exit;
		} elseif($export_mode === 'channels'){
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename="owner_channel_cashflow_' . date('Y-m-d') . '.csv"');
			$out = fopen('php://output', 'w');
			fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
			fputcsv($out, ['Account / Channel', 'Category', 'Transactions', 'Sales In', 'Purchase Return In', 'Total In', 'Purchase Out', 'Sales Refund Out', 'Expense Out', 'Total Out', 'Net Period Flow', 'Live Balance']);
			foreach($report['account_flow'] as $af){
				$net = $af['total_in'] - $af['total_out'];
				fputcsv($out, [
					$af['account_name'], strtoupper($af['channel_group']), $af['tx_count'],
					number_format($af['sales_in'],2,'.',''), number_format($af['pur_ret_in'],2,'.',''),
					number_format($af['total_in'],2,'.',''), number_format($af['pur_out'],2,'.',''),
					number_format($af['sales_ret_out'],2,'.',''), number_format($af['expense_out'],2,'.',''),
					number_format($af['total_out'],2,'.',''), number_format($net,2,'.',''),
					($af['live_balance'] !== null ? number_format($af['live_balance'],2,'.','') : '')
				]);
			}
			fclose($out);
			exit;
		}

		$this->load->view('report-overall-owner', $data);
	}

	// Segment-Wise Monthly Executive Sheet (Matching Owner Printed Sheet)
	public function owner_sheet(){
		if(!$this->permissions('owner_monthly_sheet') && !is_admin()){
			$this->show_access_denied_page(); exit;
		}
		$data = $this->data;
		$segment_id = (int)$this->input->get('segment_id');
		if($segment_id <= 0){ $segment_id = 1; }
		$segment_name = get_product_segment_name($segment_id);
		if(empty($segment_name)){ $segment_name = 'Segment #'.$segment_id; }

		$month = trim((string)$this->input->get('month'));
		$from_date = trim((string)$this->input->get('from_date'));
		$to_date   = trim((string)$this->input->get('to_date'));

		if(!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)){
			$from_date = $month . '-01';
			$to_date   = date('Y-m-t', strtotime($from_date));
		} elseif(empty($from_date) || empty($to_date)){
			$month = date('Y-m');
			$from_date = $month . '-01';
			$to_date   = date('Y-m-t', strtotime($from_date));
		}

		$sheet = $this->reports->get_owner_segment_sheet($segment_id, $from_date, $to_date);
		$data['page_title']   = $segment_name . ' - Owner Monthly Sheet';
		$data['segment_id']   = $segment_id;
		$data['segment_name'] = $segment_name;
		$data['all_segments'] = get_product_segments();
		$data['month']        = $month;
		$data['from_date']    = $from_date;
		$data['to_date']      = $to_date;
		$data['sheet']        = $sheet;

		if($this->input->get('export') === 'excel'){
			header('Content-Type: application/vnd.ms-excel; charset=utf-8');
			header('Content-Disposition: attachment; filename="owner_sheet_' . strtolower(preg_replace('/\s+/', '_', $segment_name)) . '_' . $from_date . '.xls"');
			echo "\xEF\xBB\xBF";
			echo $this->load->view('report-owner-sheet-export', $data, TRUE);
			exit;
		}

		$this->load->view('report-owner-sheet', $data);
	}


}

