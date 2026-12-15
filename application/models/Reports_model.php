<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports_model extends CI_Model {

	public function _get_segment_id(){
		$seg = $this->input->post('segment_id');
		if(empty($seg)){ $seg = $this->input->get('segment_id'); }
		if(empty($seg) && !empty($_SERVER['HTTP_REFERER'])){
			$q = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
			if(!empty($q)){
				parse_str($q, $ref_params);
				if(!empty($ref_params['segment_id'])){ $seg = $ref_params['segment_id']; }
			}
		}
		return (!empty($seg) && is_numeric($seg) && (int)$seg > 0) ? (int)$seg : 0;
	}

	public function show_supplier_items_report(){
		extract($_POST);
		$seg_id = $this->_get_segment_id();

		if(!empty($store_id)){
			$this->db->where("store_id",$store_id);
		}
		if($seg_id > 0){
			$this->db->where("segment_id", $seg_id);
		}
		if($item_id!=''){
			$this->db->where("id=$item_id");
		}
		$q1 = $this->db->select("*")->from("db_items");
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_grand_total=0;
			$tot_paid_amount=0;
			$tot_due_amount=0;
			foreach ($q1->result() as $res1) {
				

				$this->db->select("a.unit_total_cost,b.store_id,b.warehouse_id, b.id,a.item_id,b.supplier_id,b.purchase_code,b.purchase_date");
				$this->db->from("db_purchaseitems a");
				$this->db->where("a.item_id",$res1->id);
				$this->db->from("db_purchase b");
				$this->db->where("a.purchase_id=b.id");
				

				if($supplier_id!=''){
					$this->db->where("b.supplier_id=$supplier_id");
				}
				if(!empty($store_id)){
					$this->db->where("b.store_id",$store_id);
				}
				$this->db->order_by("a.id","desc");
				//$this->db->limit(1);

				$q2=$this->db->get();
				if($q2->num_rows()>0){
					foreach ($q2->result() as $res2){
						$supplier_name = $this->db->select("supplier_name")->from("db_suppliers")->where("id",$res2->supplier_id)->get()->row()->supplier_name;
						
						$q3 = $this->db->select("*")->from("db_items")->where("id",$res2->item_id)->get()->row();
						$item_code = $q3->item_code;
						$item_name = $q3->item_name;

						echo "<tr>";
						echo "<td>".++$i."</td>";
						
						if(store_module() && is_admin()){
							echo "<td>".get_store_name($res2->store_id)."</td>";	
						}
						if(warehouse_module() && warehouse_count()>0){
							echo "<td>".get_warehouse_name($res2->warehouse_id)."</td>";	
						}
						echo "<td><a title='View Invoice' href='".base_url("purchase/invoice/$res2->id")."'>".$res2->purchase_code."</a></td>";
						echo "<td>".show_date($res2->purchase_date)."</td>";
						echo "<td>".$supplier_name."</td>";
						echo "<td>".$item_code."</td>";
						echo "<td>".$item_name."</td>";
						echo "<td class='text-right'>".store_number_format($res2->unit_total_cost)."</td>";
						echo "</tr>";

					}
				}


			}

		}
		else{
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan=8>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}

	public function show_sales_report(){
		extract($_POST);

		$from_date = !empty($from_date) ? system_fromatted_date($from_date) : '';
		$to_date   = !empty($to_date) ? system_fromatted_date($to_date) : '';
		$view_all  = isset($view_all) ? $view_all : 'no';
		$customer_id = isset($customer_id) ? trim((string)$customer_id) : '';
		$created_by  = isset($created_by) ? trim((string)$created_by) : '';
		$item_id = isset($item_id) ? (int)$item_id : 0;
		$payment_status = isset($payment_status) ? trim((string)$payment_status) : '';
		$item_search = isset($item_search) ? trim((string)$item_search) : '';
		$show_account_receivable = isset($show_account_receivable) ? (int)$show_account_receivable : 0;
		$response_type = isset($response_type) ? $response_type : 'html';

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id", (int)$warehouse_id);
		}

		$this->db->select("a.id,a.warehouse_id,a.sales_code,a.sales_date,b.customer_name,b.customer_code,a.grand_total,a.paid_amount,a.payment_status,a.store_id,a.created_by");

		if($customer_id !== ''){
			$this->db->where("a.customer_id", (int)$customer_id);
		}
		if($item_id > 0){
			$this->db->where("EXISTS (SELECT 1 FROM db_salesitems si_f WHERE si_f.sales_id = a.id AND si_f.item_id = {$item_id})");
		}
		if($view_all == "no" && !empty($from_date) && !empty($to_date)){
			$this->db->where("a.sales_date >=", $from_date);
			$this->db->where("a.sales_date <=", $to_date);
		}
		$this->db->from("db_sales as a");
		$this->db->join("db_customers as b", "b.id = a.customer_id", "inner");
		$this->db->where("a.sales_status", "Final");

		if($created_by !== ''){
			$esc_user = $this->db->escape_str($created_by);
			$this->db->where("upper(a.created_by) = upper('{$esc_user}')");
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id", (int)$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}
		if($show_account_receivable == 1){
			$this->db->where("a.grand_total != a.paid_amount");
		}
		if($payment_status !== ''){
			$this->db->where("a.payment_status", $payment_status);
		}
		if($item_search !== ''){
			$like_esc = $this->db->escape_like_str($item_search);
			$this->db->where("(a.sales_code LIKE '%{$like_esc}%' OR COALESCE(a.reference_no,'') LIKE '%{$like_esc}%' OR b.customer_name LIKE '%{$like_esc}%' OR EXISTS (SELECT 1 FROM db_salesitems si JOIN db_items i ON i.id = si.item_id WHERE si.sales_id = a.id AND (i.item_name LIKE '%{$like_esc}%' OR i.item_code LIKE '%{$like_esc}%')))");
		}
		$this->db->order_by("a.sales_date DESC, a.id DESC");

		$q1 = $this->db->get();
		$rows = $q1->result();
		$total_rows_count = count($rows);
		$render_limit = 500;
		$is_sliced = ($total_rows_count > $render_limit);
		$render_rows = $is_sliced ? array_slice($rows, 0, $render_limit) : $rows;
		$render_ids = array_map(function($r){ return (int)$r->id; }, $render_rows);
		$items_map = $this->_build_purchase_items_map('db_salesitems', 'sales_id', 'sales_qty', $render_ids);

		$tot_grand_total = 0.0;
		$tot_paid_amount = 0.0;
		$tot_due_amount  = 0.0;
		$tot_qty_all     = 0.0;
		foreach($rows as $r_all){
			$tot_grand_total += (float)$r_all->grand_total;
			$tot_paid_amount += (float)$r_all->paid_amount;
			$tot_due_amount  += max(0.0, (float)$r_all->grand_total - (float)$r_all->paid_amount);
		}
		if($is_sliced){
			$all_ids = array_map(function($r){ return (int)$r->id; }, $rows);
			foreach(array_chunk($all_ids, 2000) as $id_chunk){
				$id_csv = implode(',', $id_chunk);
				$q_qty = $this->db->query("SELECT COALESCE(SUM(sales_qty), 0) AS q FROM db_salesitems WHERE sales_id IN ({$id_csv})")->row();
				$tot_qty_all += (float)$q_qty->q;
			}
		} else {
			foreach($render_rows as $r_sub){
				$sid_sub = (int)$r_sub->id;
				if(isset($items_map[$sid_sub])){ $tot_qty_all += $items_map[$sid_sub]['qty']; }
			}
		}

		$tbody = '';
		$full_colspan = 12;
		if(store_module() && is_admin()){ $full_colspan++; }
		if(warehouse_module() && warehouse_count()>0){ $full_colspan++; }

		if(!empty($render_rows)){
			if($is_sliced){
				$tbody .= "<tr class='info'><td colspan='{$full_colspan}' class='text-center'><b><i class='fa fa-info-circle'></i> Showing latest {$render_limit} of " . number_format($total_rows_count) . " invoices for fast loading. KPI cards &amp; Totals above/below include all " . number_format($total_rows_count) . " matching invoices. Use filters to narrow older dates.</b></td></tr>";
			}
			$i = 0;
			foreach($render_rows as $res1){
				$sid = (int)$res1->id;
				$info = isset($items_map[$sid]) ? $items_map[$sid] : array('qty' => 0.0, 'labels' => array());
				$due_val = max(0.0, (float)$res1->grand_total - (float)$res1->paid_amount);

				$tbody .= "<tr>";
				$tbody .= "<td>" . (++$i) . "</td>";
				if(store_module() && is_admin()){
					$tbody .= "<td>" . htmlspecialchars(get_store_name($res1->store_id)) . "</td>";
				}
				if(warehouse_module() && warehouse_count()>0){
					$tbody .= "<td>" . htmlspecialchars(get_warehouse_name($res1->warehouse_id)) . "</td>";
				}
				if(isset($store_id) && $store_id == get_current_store_id()){
					$tbody .= "<td><a title='View Invoice' href='" . base_url("sales/invoice/$sid") . "' target='_blank'>" . htmlspecialchars($res1->sales_code) . "</a></td>";
				} else {
					$tbody .= "<td>" . htmlspecialchars($res1->sales_code) . "</td>";
				}
				$tbody .= "<td>" . show_date($res1->sales_date) . "</td>";
				$tbody .= "<td>" . htmlspecialchars($res1->customer_code) . "</td>";
				$tbody .= "<td>" . htmlspecialchars($res1->customer_name) . "</td>";
				$tbody .= "<td style='max-width:280px;white-space:normal;font-size:12px;'>" . (!empty($info['labels']) ? implode("<br>", $info['labels']) : '<span class="text-muted">-</span>') . "</td>";
				$tbody .= "<td class='text-center'><b>" . rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.') . "</b></td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->grand_total) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->paid_amount) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($due_val) . "</td>";
				$tbody .= "<td class='text-center'>" . $this->_format_payment_badge($res1->payment_status) . "</td>";
				$tbody .= "<td>" . htmlspecialchars($res1->created_by) . "</td>";
				$tbody .= "</tr>";
			}
			$total_columns_count = 6;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tot_lbl = $is_sliced ? "Total (All " . number_format($total_rows_count) . " Invoices) :" : "Total :";
			$tbody .= "<tr class='bg-gray'>
				<td class='text-right text-bold' colspan='{$total_columns_count}'><b>{$tot_lbl}</b></td>
				<td class='text-center text-bold'><b>" . rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.') . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_grand_total) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_paid_amount) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_due_amount) . "</b></td>
				<td></td>
				<td></td>
			</tr>";
		} else {
			$tbody .= "<tr><td class='text-center text-danger' colspan='{$full_colspan}'>No Records Found</td></tr>";
		}

		if($response_type === 'json'){
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'kpi' => array(
					'invoice_count' => count($rows),
					'total_qty'     => rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.'),
					'total_amount'  => store_number_format($tot_grand_total),
					'total_paid'    => store_number_format($tot_paid_amount),
					'total_due'     => store_number_format($tot_due_amount),
				),
				'tbody' => $tbody,
			));
			exit;
		}
		echo $tbody;
		exit;
	}

	public function show_sales_return_report(){
		extract($_POST);

		$from_date = !empty($from_date) ? system_fromatted_date($from_date) : '';
		$to_date   = !empty($to_date) ? system_fromatted_date($to_date) : '';
		$view_all  = isset($view_all) ? $view_all : 'no';
		$customer_id = isset($customer_id) ? trim((string)$customer_id) : '';
		$item_id = isset($item_id) ? (int)$item_id : 0;
		$payment_status = isset($payment_status) ? trim((string)$payment_status) : '';
		$item_search = isset($item_search) ? trim((string)$item_search) : '';
		$response_type = isset($response_type) ? $response_type : 'html';

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id", (int)$warehouse_id);
		}

		$this->db->select("a.id,a.sales_id,a.warehouse_id,a.return_code,a.return_date,b.customer_name,b.customer_code,a.grand_total,a.paid_amount,a.payment_status,a.store_id");
		$this->db->select("CASE WHEN c.sales_code IS NULL THEN '' ELSE c.sales_code END AS sales_code");

		if($customer_id !== ''){
			$this->db->where("a.customer_id", (int)$customer_id);
		}
		if($item_id > 0){
			$this->db->where("EXISTS (SELECT 1 FROM db_salesitemsreturn sri_f WHERE sri_f.return_id = a.id AND sri_f.item_id = {$item_id})");
		}
		if($view_all == "no" && !empty($from_date) && !empty($to_date)){
			$this->db->where("a.return_date >=", $from_date);
			$this->db->where("a.return_date <=", $to_date);
		}
		$this->db->from("db_salesreturn as a");
		$this->db->join("db_customers as b", "b.id = a.customer_id", "inner");
		$this->db->join("db_sales as c", "c.id = a.sales_id", "left");

		if(!empty($store_id)){
			$this->db->where("a.store_id", (int)$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("(c.segment_id = $seg_id OR EXISTS (SELECT 1 FROM db_salesitemsreturn sri JOIN db_items seg_i ON seg_i.id = sri.item_id WHERE sri.return_id = a.id AND COALESCE(seg_i.segment_id, 3) = $seg_id))");
		}
		if($payment_status !== ''){
			$this->db->where("a.payment_status", $payment_status);
		}
		if($item_search !== ''){
			$like_esc = $this->db->escape_like_str($item_search);
			$this->db->where("(a.return_code LIKE '%{$like_esc}%' OR COALESCE(c.sales_code,'') LIKE '%{$like_esc}%' OR COALESCE(a.reference_no,'') LIKE '%{$like_esc}%' OR b.customer_name LIKE '%{$like_esc}%' OR EXISTS (SELECT 1 FROM db_salesitemsreturn sri JOIN db_items i ON i.id = sri.item_id WHERE sri.return_id = a.id AND (i.item_name LIKE '%{$like_esc}%' OR i.item_code LIKE '%{$like_esc}%')))");
		}
		$this->db->order_by("a.return_date DESC, a.id DESC");

		$q1 = $this->db->get();
		$rows = $q1->result();
		$ids = array_map(function($r){ return (int)$r->id; }, $rows);
		$items_map = $this->_build_purchase_items_map('db_salesitemsreturn', 'return_id', 'return_qty', $ids);

		$tot_grand_total = 0.0;
		$tot_paid_amount = 0.0;
		$tot_due_amount  = 0.0;
		$tot_qty_all     = 0.0;
		$tbody = '';

		if(!empty($rows)){
			$i = 0;
			foreach($rows as $res1){
				$rid = (int)$res1->id;
				$sid = (int)$res1->sales_id;
				$info = isset($items_map[$rid]) ? $items_map[$rid] : array('qty' => 0.0, 'labels' => array());
				$due_val = max(0.0, (float)$res1->grand_total - (float)$res1->paid_amount);

				$tbody .= "<tr>";
				$tbody .= "<td>" . (++$i) . "</td>";
				if(store_module() && is_admin()){
					$tbody .= "<td>" . htmlspecialchars(get_store_name($res1->store_id)) . "</td>";
				}
				if(warehouse_module() && warehouse_count()>0){
					$tbody .= "<td>" . htmlspecialchars(get_warehouse_name($res1->warehouse_id)) . "</td>";
				}
				if(isset($store_id) && $store_id == get_current_store_id()){
					$tbody .= "<td><a title='View Return Invoice' href='" . base_url("sales_return/invoice/$rid") . "' target='_blank'>" . htmlspecialchars($res1->return_code) . "</a></td>";
				} else {
					$tbody .= "<td>" . htmlspecialchars($res1->return_code) . "</td>";
				}
				$tbody .= "<td>" . show_date($res1->return_date) . "</td>";
				if(!empty($res1->sales_code) && $sid > 0){
					$tbody .= "<td><a title='Return Raised Against this Invoice' href='" . base_url("sales/invoice/$sid") . "' target='_blank'>" . htmlspecialchars($res1->sales_code) . "</a></td>";
				} else {
					$tbody .= "<td>-NA-</td>";
				}
				$tbody .= "<td>" . htmlspecialchars($res1->customer_name) . "</td>";
				$tbody .= "<td style='max-width:280px;white-space:normal;font-size:12px;'>" . (!empty($info['labels']) ? implode("<br>", $info['labels']) : '<span class="text-muted">-</span>') . "</td>";
				$tbody .= "<td class='text-center'><b>" . rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.') . "</b></td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->grand_total) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->paid_amount) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($due_val) . "</td>";
				$tbody .= "<td class='text-center'>" . $this->_format_payment_badge($res1->payment_status) . "</td>";
				$tbody .= "</tr>";

				$tot_qty_all     += $info['qty'];
				$tot_grand_total += (float)$res1->grand_total;
				$tot_paid_amount += (float)$res1->paid_amount;
				$tot_due_amount  += $due_val;
			}
			$total_columns_count = 6;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr class='bg-gray'>
				<td class='text-right text-bold' colspan='{$total_columns_count}'><b>Total :</b></td>
				<td class='text-center text-bold'><b>" . rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.') . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_grand_total) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_paid_amount) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_due_amount) . "</b></td>
				<td></td>
			</tr>";
		} else {
			$total_columns_count = 11;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr><td class='text-center text-danger' colspan='{$total_columns_count}'>No Records Found</td></tr>";
		}

		if($response_type === 'json'){
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'kpi' => array(
					'invoice_count' => count($rows),
					'total_qty'     => rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.'),
					'total_amount'  => store_number_format($tot_grand_total),
					'total_paid'    => store_number_format($tot_paid_amount),
					'total_due'     => store_number_format($tot_due_amount),
				),
				'tbody' => $tbody,
			));
			exit;
		}
		echo $tbody;
		exit;
	}

	/**
	 * Fetch batched line-item summaries for Purchase or Purchase Return reports.
	 */
	private function _build_purchase_items_map($items_table, $fk_col, $qty_col, $ids){
		$map = array();
		if(empty($ids)){ return $map; }
		$clean_ids = array_values(array_unique(array_map('intval', $ids)));
		foreach(array_chunk($clean_ids, 1500) as $chunk){
			$id_list = implode(',', $chunk);
			$rows = $this->db->query("
				SELECT pi.{$fk_col} AS parent_id, i.item_name, i.item_code,
				       COALESCE(pi.{$qty_col}, 0) AS qty,
				       COALESCE(pi.total_cost, 0) AS total_cost
				FROM {$items_table} pi
				JOIN db_items i ON i.id = pi.item_id
				WHERE pi.{$fk_col} IN ({$id_list})
				ORDER BY pi.id ASC
			")->result();
			foreach($rows as $r){
				$pid = (int)$r->parent_id;
				if(!isset($map[$pid])){
					$map[$pid] = array('qty' => 0.0, 'labels' => array());
				}
				$q = (float)$r->qty;
				$map[$pid]['qty'] += $q;
				$q_str = rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
				$map[$pid]['labels'][] = htmlspecialchars($r->item_name) . " &times; <b>{$q_str}</b> <small class='text-muted'>(" . store_number_format($r->total_cost) . ")</small>";
			}
		}
		return $map;
	}

	private function _format_payment_badge($status){
		$st = ucfirst(strtolower(trim((string)$status)));
		if($st === 'Paid'){ return "<span class='label label-success'>Paid</span>"; }
		if($st === 'Partial'){ return "<span class='label label-warning'>Partial</span>"; }
		if($st === 'Unpaid'){ return "<span class='label label-danger'>Unpaid</span>"; }
		return "<span class='label label-default'>" . htmlspecialchars($st) . "</span>";
	}

	public function show_purchase_report(){
		extract($_POST);

		$from_date = !empty($from_date) ? system_fromatted_date($from_date) : '';
		$to_date   = !empty($to_date) ? system_fromatted_date($to_date) : '';
		$view_all  = isset($view_all) ? $view_all : 'no';
		$supplier_id = isset($supplier_id) ? trim((string)$supplier_id) : '';
		$item_id = isset($item_id) ? (int)$item_id : 0;
		$payment_status = isset($payment_status) ? trim((string)$payment_status) : '';
		$item_search = isset($item_search) ? trim((string)$item_search) : '';
		$show_account_payble = isset($show_account_payble) ? (int)$show_account_payble : 0;
		$response_type = isset($response_type) ? $response_type : 'html';

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id", (int)$warehouse_id);
		}

		$this->db->select("a.id,a.warehouse_id,a.purchase_code,a.purchase_date,b.supplier_name,b.supplier_code,a.grand_total,a.paid_amount,a.payment_status,a.store_id");

		if($supplier_id !== ''){
			$this->db->where("a.supplier_id", (int)$supplier_id);
		}
		if($item_id > 0){
			$this->db->where("EXISTS (SELECT 1 FROM db_purchaseitems pi_f WHERE pi_f.purchase_id = a.id AND pi_f.item_id = {$item_id})");
		}
		if($view_all == "no" && !empty($from_date) && !empty($to_date)){
			$this->db->where("a.purchase_date >=", $from_date);
			$this->db->where("a.purchase_date <=", $to_date);
		}
		$this->db->from("db_purchase as a");
		$this->db->join("db_suppliers as b", "b.id = a.supplier_id", "inner");
		$this->db->where("a.purchase_status", "Received");

		if(!empty($store_id)){
			$this->db->where("a.store_id", (int)$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}
		if($show_account_payble == 1){
			$this->db->where("a.grand_total != a.paid_amount");
		}
		if($payment_status !== ''){
			$this->db->where("a.payment_status", $payment_status);
		}
		if($item_search !== ''){
			$like_esc = $this->db->escape_like_str($item_search);
			$this->db->where("(a.purchase_code LIKE '%{$like_esc}%' OR COALESCE(a.reference_no,'') LIKE '%{$like_esc}%' OR b.supplier_name LIKE '%{$like_esc}%' OR EXISTS (SELECT 1 FROM db_purchaseitems pi JOIN db_items i ON i.id = pi.item_id WHERE pi.purchase_id = a.id AND (i.item_name LIKE '%{$like_esc}%' OR i.item_code LIKE '%{$like_esc}%')))");
		}
		$this->db->order_by("a.purchase_date DESC, a.id DESC");

		$q1 = $this->db->get();
		$rows = $q1->result();
		$ids = array_map(function($r){ return (int)$r->id; }, $rows);
		$items_map = $this->_build_purchase_items_map('db_purchaseitems', 'purchase_id', 'purchase_qty', $ids);

		$tot_grand_total = 0.0;
		$tot_paid_amount = 0.0;
		$tot_due_amount  = 0.0;
		$tot_qty_all     = 0.0;
		$tbody = '';

		if(!empty($rows)){
			$i = 0;
			foreach($rows as $res1){
				$pid = (int)$res1->id;
				$info = isset($items_map[$pid]) ? $items_map[$pid] : array('qty' => 0.0, 'labels' => array());
				$due_val = max(0.0, (float)$res1->grand_total - (float)$res1->paid_amount);

				$tbody .= "<tr>";
				$tbody .= "<td>" . (++$i) . "</td>";
				if(store_module() && is_admin()){
					$tbody .= "<td>" . htmlspecialchars(get_store_name($res1->store_id)) . "</td>";
				}
				if(warehouse_module() && warehouse_count()>0){
					$tbody .= "<td>" . htmlspecialchars(get_warehouse_name($res1->warehouse_id)) . "</td>";
				}
				if(isset($store_id) && $store_id == get_current_store_id()){
					$tbody .= "<td><a title='View Invoice' href='" . base_url("purchase/invoice/$pid") . "' target='_blank'>" . htmlspecialchars($res1->purchase_code) . "</a></td>";
				} else {
					$tbody .= "<td>" . htmlspecialchars($res1->purchase_code) . "</td>";
				}
				$tbody .= "<td>" . show_date($res1->purchase_date) . "</td>";
				$tbody .= "<td>" . htmlspecialchars($res1->supplier_code) . "</td>";
				$tbody .= "<td>" . htmlspecialchars($res1->supplier_name) . "</td>";
				$tbody .= "<td style='max-width:280px;white-space:normal;font-size:12px;'>" . (!empty($info['labels']) ? implode("<br>", $info['labels']) : '<span class="text-muted">-</span>') . "</td>";
				$tbody .= "<td class='text-center'><b>" . rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.') . "</b></td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->grand_total) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->paid_amount) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($due_val) . "</td>";
				$tbody .= "<td class='text-center'>" . $this->_format_payment_badge($res1->payment_status) . "</td>";
				$tbody .= "</tr>";

				$tot_qty_all     += $info['qty'];
				$tot_grand_total += (float)$res1->grand_total;
				$tot_paid_amount += (float)$res1->paid_amount;
				$tot_due_amount  += $due_val;
			}
			$total_columns_count = 6;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr class='bg-gray'>
				<td class='text-right text-bold' colspan='{$total_columns_count}'><b>Total :</b></td>
				<td class='text-center text-bold'><b>" . rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.') . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_grand_total) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_paid_amount) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_due_amount) . "</b></td>
				<td></td>
			</tr>";
		} else {
			$total_columns_count = 11;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr><td class='text-center text-danger' colspan='{$total_columns_count}'>No Records Found</td></tr>";
		}

		if($response_type === 'json'){
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'kpi' => array(
					'invoice_count' => count($rows),
					'total_qty'     => rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.'),
					'total_amount'  => store_number_format($tot_grand_total),
					'total_paid'    => store_number_format($tot_paid_amount),
					'total_due'     => store_number_format($tot_due_amount),
				),
				'tbody' => $tbody,
			));
			exit;
		}
		echo $tbody;
		exit;
	}

	public function show_purchase_return_report(){
		extract($_POST);

		$from_date = !empty($from_date) ? system_fromatted_date($from_date) : '';
		$to_date   = !empty($to_date) ? system_fromatted_date($to_date) : '';
		$view_all  = isset($view_all) ? $view_all : 'no';
		$supplier_id = isset($supplier_id) ? trim((string)$supplier_id) : '';
		$item_id = isset($item_id) ? (int)$item_id : 0;
		$payment_status = isset($payment_status) ? trim((string)$payment_status) : '';
		$item_search = isset($item_search) ? trim((string)$item_search) : '';
		$response_type = isset($response_type) ? $response_type : 'html';

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id", (int)$warehouse_id);
		}

		$this->db->select("a.id,a.purchase_id,a.warehouse_id,a.return_code,a.return_date,b.supplier_name,a.grand_total,a.paid_amount,a.payment_status,a.store_id");
		$this->db->select("CASE WHEN c.purchase_code IS NULL THEN '' ELSE c.purchase_code END AS purchase_code");

		if($supplier_id !== ''){
			$this->db->where("a.supplier_id", (int)$supplier_id);
		}
		if($item_id > 0){
			$this->db->where("EXISTS (SELECT 1 FROM db_purchaseitemsreturn pri_f WHERE pri_f.return_id = a.id AND pri_f.item_id = {$item_id})");
		}
		if($view_all == "no" && !empty($from_date) && !empty($to_date)){
			$this->db->where("a.return_date >=", $from_date);
			$this->db->where("a.return_date <=", $to_date);
		}
		$this->db->from("db_purchasereturn as a");
		$this->db->join("db_suppliers as b", "b.id = a.supplier_id", "inner");
		$this->db->join("db_purchase as c", "c.id = a.purchase_id", "left");

		if(!empty($store_id)){
			$this->db->where("a.store_id", (int)$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("(c.segment_id = $seg_id OR EXISTS (SELECT 1 FROM db_purchaseitemsreturn pri JOIN db_items seg_i ON seg_i.id = pri.item_id WHERE pri.return_id = a.id AND COALESCE(seg_i.segment_id, 3) = $seg_id))");
		}
		if($payment_status !== ''){
			$this->db->where("a.payment_status", $payment_status);
		}
		if($item_search !== ''){
			$like_esc = $this->db->escape_like_str($item_search);
			$this->db->where("(a.return_code LIKE '%{$like_esc}%' OR COALESCE(c.purchase_code,'') LIKE '%{$like_esc}%' OR COALESCE(a.reference_no,'') LIKE '%{$like_esc}%' OR b.supplier_name LIKE '%{$like_esc}%' OR EXISTS (SELECT 1 FROM db_purchaseitemsreturn pri JOIN db_items i ON i.id = pri.item_id WHERE pri.return_id = a.id AND (i.item_name LIKE '%{$like_esc}%' OR i.item_code LIKE '%{$like_esc}%')))");
		}
		$this->db->order_by("a.return_date DESC, a.id DESC");

		$q1 = $this->db->get();
		$rows = $q1->result();
		$ids = array_map(function($r){ return (int)$r->id; }, $rows);
		$items_map = $this->_build_purchase_items_map('db_purchaseitemsreturn', 'return_id', 'return_qty', $ids);

		$tot_grand_total = 0.0;
		$tot_paid_amount = 0.0;
		$tot_due_amount  = 0.0;
		$tot_qty_all     = 0.0;
		$tbody = '';

		if(!empty($rows)){
			$i = 0;
			foreach($rows as $res1){
				$rid = (int)$res1->id;
				$pid = (int)$res1->purchase_id;
				$info = isset($items_map[$rid]) ? $items_map[$rid] : array('qty' => 0.0, 'labels' => array());
				$due_val = max(0.0, (float)$res1->grand_total - (float)$res1->paid_amount);

				$tbody .= "<tr>";
				$tbody .= "<td>" . (++$i) . "</td>";
				if(store_module() && is_admin()){
					$tbody .= "<td>" . htmlspecialchars(get_store_name($res1->store_id)) . "</td>";
				}
				if(warehouse_module() && warehouse_count()>0){
					$tbody .= "<td>" . htmlspecialchars(get_warehouse_name($res1->warehouse_id)) . "</td>";
				}
				if(isset($store_id) && $store_id == get_current_store_id()){
					$tbody .= "<td><a title='View Return Invoice' href='" . base_url("purchase_return/invoice/$rid") . "' target='_blank'>" . htmlspecialchars($res1->return_code) . "</a></td>";
				} else {
					$tbody .= "<td>" . htmlspecialchars($res1->return_code) . "</td>";
				}
				$tbody .= "<td>" . show_date($res1->return_date) . "</td>";
				if(!empty($res1->purchase_code) && $pid > 0){
					$tbody .= "<td><a title='Return Raised Against this Purchase' href='" . base_url("purchase/invoice/$pid") . "' target='_blank'>" . htmlspecialchars($res1->purchase_code) . "</a></td>";
				} else {
					$tbody .= "<td>-NA-</td>";
				}
				$tbody .= "<td>" . htmlspecialchars($res1->supplier_name) . "</td>";
				$tbody .= "<td style='max-width:280px;white-space:normal;font-size:12px;'>" . (!empty($info['labels']) ? implode("<br>", $info['labels']) : '<span class="text-muted">-</span>') . "</td>";
				$tbody .= "<td class='text-center'><b>" . rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.') . "</b></td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->grand_total) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($res1->paid_amount) . "</td>";
				$tbody .= "<td class='text-right'>" . store_number_format($due_val) . "</td>";
				$tbody .= "<td class='text-center'>" . $this->_format_payment_badge($res1->payment_status) . "</td>";
				$tbody .= "</tr>";

				$tot_qty_all     += $info['qty'];
				$tot_grand_total += (float)$res1->grand_total;
				$tot_paid_amount += (float)$res1->paid_amount;
				$tot_due_amount  += $due_val;
			}
			$total_columns_count = 6;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr class='bg-gray'>
				<td class='text-right text-bold' colspan='{$total_columns_count}'><b>Total :</b></td>
				<td class='text-center text-bold'><b>" . rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.') . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_grand_total) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_paid_amount) . "</b></td>
				<td class='text-right text-bold'><b>" . store_number_format($tot_due_amount) . "</b></td>
				<td></td>
			</tr>";
		} else {
			$total_columns_count = 11;
			if(store_module() && is_admin()){ $total_columns_count++; }
			if(warehouse_module() && warehouse_count()>0){ $total_columns_count++; }
			$tbody .= "<tr><td class='text-center text-danger' colspan='{$total_columns_count}'>No Records Found</td></tr>";
		}

		if($response_type === 'json'){
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array(
				'kpi' => array(
					'invoice_count' => count($rows),
					'total_qty'     => rtrim(rtrim(number_format($tot_qty_all, 2, '.', ''), '0'), '.'),
					'total_amount'  => store_number_format($tot_grand_total),
					'total_paid'    => store_number_format($tot_paid_amount),
					'total_due'     => store_number_format($tot_due_amount),
				),
				'tbody' => $tbody,
			));
			exit;
		}
		echo $tbody;
		exit;
	}
	
	public function show_expense_report(){
		extract($_POST);
		/*$from_date=date("Y-m-d",strtotime($from_date));
		$to_date=date("Y-m-d",strtotime($to_date));*/

		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		/*$q1=$this->db->query("SELECT a.*,b.category_name from db_expense as a,db_expense_category as b where b.id=a.category_id and a.expense_date>='$from_date' and expense_date<='$to_date'");*/
		
		$this->db->select("a.*,b.category_name");
	    
		if($category_id!=''){
			$this->db->where("a.category_id=$category_id");
		}
		if($view_all=="no"){
			$this->db->where("(a.expense_date>='$from_date' and a.expense_date<='$to_date')");
		}
		$this->db->where("b.`id`= a.`category_id`");
		$this->db->from("db_expense as a");
		$this->db->from("db_expense_category as b");
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		//echo $this->db->get_compiled_select();
		
		$q1=$this->db->get();
		
		if($q1->num_rows()>0){
			$i=0;
			$tot_expense_amt=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				echo "<td>".$res1->expense_code."</td>";
				echo "<td>".show_date($res1->expense_date)."</td>";
				echo "<td>".$res1->category_name."</td>";
				echo "<td>".$res1->reference_no."</td>";
				echo "<td>".$res1->expense_for."</td>";
				echo "<td class='text-right'>".store_number_format($res1->expense_amt)."</td>";
				echo "<td>".$res1->note."</td>";
				echo "<td>".ucfirst($res1->created_by)."</td>";
				echo "</tr>";
				$tot_expense_amt+=$res1->expense_amt;
			}
			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total Expense :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_expense_amt)."</td>
					  <td colspan='2'></td>
				  </tr>";
		}
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}
	public function show_stock_report(){
		extract($_POST);
		

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		if(!is_admin()){
			$this->db->where("a.store_id",get_current_store_id());
		}
		$this->db->select("a.sales_price,a.item_code,a.price,a.purchase_price,a.item_name,a.tax_type,a.store_id,a.id as item_id,a.item_group,
			d.category_name,
			c.brand_name,
			");
		$this->db->select("b.tax_name");
		$this->db->from("db_items as a");

		$this->db->from("db_tax as b");
		$this->db->where("b.id=a.tax_id");
		$this->db->where("a.service_bit=0");
		$this->db->join("db_brands as c","c.id=a.brand_id","left");
		$this->db->join("db_category as d","d.id=a.category_id","left");

		if(!empty($brand_id)){
			$this->db->where("a.brand_id",$brand_id);
		}
		if(!empty($category_id)){
			$this->db->where("a.category_id",$category_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}

		//echo $this->db->get_compiled_select();exit;
		$q1=$this->db->get();
		$str='';


		if($q1->num_rows()>0){
			$i=0;
			$tot_stock = 0;
			$tot_value = 0;
			$tot_stock_value_by_purchase_price = 0;
			foreach ($q1->result() as $res1) {

				if($res1->item_group=='Variants'){continue;}

					$available_qty_wh = total_available_qty_items_of_warehouse($warehouse_id,$res1->store_id,$res1->item_id);

					

					$value = $available_qty_wh * $res1->sales_price;

					$stock_value_by_purchase_price = $available_qty_wh * $res1->price;

					/*if($available_qty_wh>0){*/
						$tax_type = ($res1->tax_type=='Inclusive') ? 'Inc.' : 'Exc.';
						$str .= "<tr>";
						$str .= "<td>".++$i."</td>";
						if(store_module() && is_admin()){
							$str .= "<td>".get_store_name($res1->store_id)."</td>";	
						}
						$str .= "<td>".$res1->item_code."</td>";
						$str .= "<td>".$res1->item_name."</td>";
						$str .= "<td>".$res1->brand_name."</td>";
						$str .= "<td>".$res1->category_name."</td>";
						$str .= "<td class='text-right'>".store_number_format($res1->purchase_price)."</td>";
						$str .= "<td>".$res1->tax_name."[".$tax_type."]</td>";
						$str .= "<td class='text-right'>".store_number_format($res1->price)."</td>";
						$str .= "<td class='text-right'>".store_number_format($res1->sales_price)."</td>";
						$str .= "<td>".format_qty($available_qty_wh)."</td>";
						$str .= "<td class='text-right'>".store_number_format($value)."</td>";
						$str .= "<td class='text-right'>".store_number_format($stock_value_by_purchase_price)."</td>";
						$str .= "</tr>";
						$tot_stock +=$available_qty_wh;
						$tot_value +=$value;
						$tot_stock_value_by_purchase_price += $stock_value_by_purchase_price;

					/*}*/

			}
			$total_columns_count=9;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			$str .= "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_stock)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_value)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_stock_value_by_purchase_price)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=12;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			$str .= "<tr>";
			$str .= "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			$str .= "</tr>";
		}
		
		return $str;
		
	    exit;
	}
	public function brand_wise_stock(){
		extract($_POST);

		if(!empty($store_id)){
			$this->db->where("b.store_id",$store_id);
		}
		if(!is_admin()){
			$this->db->where("b.store_id",get_current_store_id());
		}
		$this->db->from("db_brands as b");
		$this->db->select("b.id,b.brand_name,b.store_id");
		if(!empty($brand_id)){
			$this->db->where("b.id",$brand_id);
		}


		//echo $this->db->get_compiled_select();exit();
		$q1=$this->db->get();
		$str1='';
		if($q1->num_rows()>0){
			$i=0;
			$tot_stock=0;
			foreach ($q1->result() as $res1) {
					$available_qty=0;
					$brand_id=$res1->id;
					$store_id=$res1->store_id;

					$str='';
					if(empty($store_id)){
					     $str =" and store_id= $store_id ";
					}
					if(!empty($warehouse_id)){
				         $str =" and warehouse_id= $warehouse_id ";
				    }
					$seg_id = $this->_get_segment_id();
					$seg_cond = ($seg_id > 0) ? " AND segment_id = $seg_id " : "";
					$q3 = "select COALESCE(sum(available_qty),0) as available_qty from 
							db_warehouseitems where 
							item_id in (select id from db_items where brand_id=$brand_id $seg_cond)
							$str
							";

					$q3=$this->db->query($q3);

					$available_qty = $q3->row()->available_qty;
					$str1 .= "<tr>";
					$str1 .= "<td>".++$i."</td>";
					if(store_module() && is_admin()){
						$str1 .= "<td>".get_store_name($res1->store_id)."</td>";	
					}
					$str1 .= "<td>".$res1->brand_name."</td>";
					$str1 .= "<td>".format_qty($available_qty)."</td>";
					$str1 .= "</tr>";
					$tot_stock+=$available_qty;
			}
			$total_columns_count=2;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			$str1 .= "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_stock)."</td>
				  </tr>";

		}
		else{
			$total_columns_count=3;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			$str1 .= "<tr>";
			$str1 .= "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			$str1 .= "</tr>";
		}
		
		return $str1;
	    exit;
	}
	public function show_item_sales_report(){
		extract($_POST);

		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id",$warehouse_id);
		}
		
		$this->db->select("a.id,a.sales_code,a.sales_date,b.customer_name,b.customer_code,a.grand_total,a.paid_amount,a.store_id,c.unit_total_cost,c.total_cost,e.category_name");
		$this->db->select("c.sales_qty,d.item_name");
	    
	    
		$this->db->from("db_sales as a");
		//$this->db->where("a.`id`= c.`sales_id`");
		$this->db->where("a.`sales_status`= 'Final'");
		
		if($view_all=="no"){
			$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$this->db->order_by("a.`sales_date`,a.sales_code",'desc');

		$str = "" ; 
		if($item_id!=''){
			$str = " and c.item_id=$item_id"; 
		}
		$this->db->join("db_salesitems as c","c.sales_id = a.id $str","left");

		//$this->db->join("db_category as e","e.`id`= d.category_id","left");
		$this->db->join("db_items as d","d.`id`= c.`item_id`","left");
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("d.segment_id", $seg_id);
		}

		$str = "" ; 
		if($category_id!=''){
			$str = " and e.id=$category_id"; 
		}

		$this->db->join("db_category as e","e.`id`= d.`category_id` $str","right");
		$this->db->join("db_customers as b","b.`id`= a.`customer_id`","left");

		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_total_cost=0;
			$tot_sales_qty=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				if($store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}

				
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".$res1->category_name."</td>";
				echo "<td>".format_qty($res1->sales_qty)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->unit_total_cost)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->total_cost)."</td>";
				echo "</tr>";
				$tot_sales_qty+=$res1->sales_qty;
				$tot_total_cost+=$res1->total_cost;
			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}

			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_sales_qty)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_total_cost)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}
	public function show_purchase_payments_report(){
		extract($_POST);
		$supplier_id = $this->input->post('supplier_id');
		/*$from_date=date("Y-m-d",strtotime($from_date));
		$to_date=date("Y-m-d",strtotime($to_date));*/

		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);
		
		$this->db->select("c.id,c.purchase_code,a.payment_date,b.supplier_name,b.supplier_code,a.payment_type,a.payment_note,a.payment,a.store_id");
	    
		if($supplier_id!=''){
			$this->db->where("c.supplier_id=$supplier_id");
		}
		$this->db->where("b.id=c.`supplier_id`");
		$this->db->where("(a.payment_date>='$from_date' and a.payment_date<='$to_date')");
		
		$this->db->where("c.id=a.purchase_id");

		$this->db->from("db_purchasepayments as a");
		$this->db->from("db_suppliers as b");
		$this->db->from("db_purchase as c");
		$this->db->where("c.`purchase_status`= 'Received'");
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("c.segment_id", $seg_id);
		}
		//$this->db->group_by("c.purchase_code");
		
		//echo $this->db->get_compiled_select();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_payment=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				if($res1->store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("purchase/invoice/$res1->id")."'>".$res1->purchase_code."</a></td>";
				}
				else{
				echo "<td>".$res1->purchase_code."</td>";	
				}

				
				echo "<td>".show_date($res1->payment_date)."</td>";
				echo "<td>".$res1->supplier_code."</td>";
				echo "<td>".$res1->supplier_name."</td>";
				echo "<td>".$res1->payment_type."</td>";
				echo "<td>".$res1->payment_note."</td>";
				echo "<td class='text-right'>".store_number_format(($res1->payment))."</td>";
				echo "</tr>";
				$tot_payment+=$res1->payment;
			}
			$total_columns_count=7;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_payment)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}
	public function show_sales_payments_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);
		
		
		$this->db->select("c.id,c.sales_code,a.payment_date,b.customer_name,b.customer_code,a.payment_type,a.payment_note,a.payment,c.store_id,c.created_by");
		
	    $this->db->from("db_sales as c");
	    $this->db->where("c.id=a.sales_id and c.`sales_status`= 'Final'");
	    

	    if($customer_id!=''){
			$this->db->where("c.customer_id",$customer_id);
		}
		if(!empty($created_by)){
			$this->db->where("upper(c.created_by)=upper('$created_by')");
		}
		if(!empty($store_id)){
			$this->db->where("c.store_id",$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("c.segment_id", $seg_id);
		}

		$str = '';
		if(!empty($payment_type)){
			$str .= " and a.payment_type = '$payment_type'";
		}

		$str .=(" and (a.payment_date>='$from_date' and a.payment_date<='$to_date')");

	    $this->db->join("db_salespayments as a","a.sales_id = c.id $str","left");

		$this->db->join("db_customers as b","b.id=c.`customer_id`","left");
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_payment=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				if($res1->store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}
				
				echo "<td>".show_date($res1->payment_date)."</td>";
				echo "<td>".$res1->customer_code."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->payment_type."</td>";
				echo "<td>".$res1->payment_note."</td>";
				echo "<td class='text-right'>".store_number_format(($res1->payment))."</td>";
				echo "<td>".$res1->created_by."</td>";
				echo "</tr>";
				$tot_payment+=$res1->payment;
			}
			$total_columns_count=7;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_payment)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}



	public function show_sales_return_payments_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);
		
		
		$this->db->select("c.id,c.return_code,a.payment_date,b.customer_name,b.customer_code,a.payment_type,a.payment_note,a.payment,c.store_id,c.created_by");
		
	    $this->db->from("db_salesreturn as c");
	    $this->db->where("c.id=a.return_id");
	    

	    if($customer_id!=''){
			$this->db->where("c.customer_id",$customer_id);
		}
		if(!empty($created_by)){
			$this->db->where("upper(c.created_by)=upper('$created_by')");
		}
		if(!empty($store_id)){
			$this->db->where("c.store_id",$store_id);
		}

		$str = '';
		if(!empty($payment_type)){
			$str .= " and a.payment_type = '$payment_type'";
		}

		$str .=(" and (a.payment_date>='$from_date' and a.payment_date<='$to_date')");

	    $this->db->join("db_salespaymentsreturn as a","a.return_id = c.id $str","left");

		$this->db->join("db_customers as b","b.id=c.`customer_id`","left");
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_payment=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				if($res1->store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("sales_return/invoice/$res1->id")."'>".$res1->return_code."</a></td>";
				}
				else{
				echo "<td>".$res1->return_code."</td>";	
				}
				
				echo "<td>".show_date($res1->payment_date)."</td>";
				echo "<td>".$res1->customer_code."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->payment_type."</td>";
				echo "<td>".$res1->payment_note."</td>";
				echo "<td class='text-right'>".store_number_format(($res1->payment))."</td>";
				echo "<td>".$res1->created_by."</td>";
				echo "</tr>";
				$tot_payment+=$res1->payment;
			}
			$total_columns_count=7;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_payment)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}


	/*Expired Items Report*/
	public function show_expired_items_report(){
		extract($_POST);

		
		//$to_date=date("Y-m-d",strtotime($to_date));
		$to_date = system_fromatted_date($to_date);

		$this->db->select("id,item_code,item_name,expire_date,stock,lot_number,store_id");
	    
		if($item_id!=''){
			
			$this->db->where("id=$item_id");
		}
		if($view_all=="no"){
			$this->db->where("(expire_date<='$to_date')");
		}
		$this->db->from("db_items");
		if(!empty($store_id)){
			$this->db->where("store_id",$store_id);
		}
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			foreach ($q1->result() as $res1) {
				if(get_total_qty_of_warehouse_item($res1->id,$warehouse_id,$res1->store_id) > 0 && !empty($warehouse_id)){
					echo "<tr>";
					echo "<td>".++$i."</td>";
					if(store_module() && is_admin()){
						echo "<td>".get_store_name($res1->store_id)."</td>";	
					}
					echo "<td>".$res1->item_code."</td>";
					echo "<td>".$res1->item_name."</td>";
					echo "<td>".$res1->lot_number."</td>";
					echo "<td>".show_date($res1->expire_date)."</td>";
					echo "<td>".format_qty(get_total_qty_of_warehouse_item($res1->id,$warehouse_id,$res1->store_id))."</td>";

				}
				else{
					echo "<tr>";
					echo "<td>".++$i."</td>";
					if(store_module() && is_admin()){
						echo "<td>".get_store_name($res1->store_id)."</td>";	
					}
					echo "<td>".$res1->item_code."</td>";
					echo "<td>".$res1->item_name."</td>";
					echo "<td>".$res1->lot_number."</td>";
					echo "<td>".show_date($res1->expire_date)."</td>";
					echo "<td>".format_qty($res1->stock)."</td>";
				}

			}
		}
		else{
			$total_columns_count=6;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}

	function _create_query($store_id='',$table_name,$table_column,$from_date,$to_date){
		$ids = array();

		if($table_name=='db_purchase'){
			$this->db->where("purchase_status='Received'");
		}
		else if($table_name=='db_sales'){
			$this->db->where("sales_status='Final'");
		}

		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			if($table_name=='db_sales' || $table_name=='db_purchase'){
				$this->db->where("segment_id", $seg_id);
			}
			else if($table_name=='db_salesreturn'){
				$this->db->where("EXISTS (SELECT 1 FROM db_salesitemsreturn sri JOIN db_items seg_i ON seg_i.id = sri.item_id WHERE sri.return_id = db_salesreturn.id AND seg_i.segment_id = $seg_id)");
			}
			else if($table_name=='db_purchasereturn'){
				$this->db->where("EXISTS (SELECT 1 FROM db_purchaseitemsreturn pri JOIN db_items seg_i ON seg_i.id = pri.item_id WHERE pri.return_id = db_purchasereturn.id AND seg_i.segment_id = $seg_id)");
			}
		}

		$this->db->where("(".$table_column.">='$from_date' and ".$table_column."<='$to_date')");

		if(is_admin()){
			if(!empty($store_id)){
				$this->db->where("store_id",$store_id);
			}
		}else{
			$this->db->where("store_id",get_current_store_id());
		}

		$this->db->select("id");
		$this->db->from($table_name);
		$query = $this->db->get();
		if($query->num_rows()>0){
			foreach ($query->result() as $res) {
				$ids[] = $res->id;
	    	}	
		}
		return (count($ids)>0) ? implode (", ", $ids) : 'null';
	}
	function _get_db_sales_ids($store_id='',$from_date,$to_date){

		return $this->_create_query($store_id,'db_sales','sales_date',$from_date,$to_date);

	}
	function _get_db_sales_return_ids($store_id='',$from_date,$to_date){

		return $this->_create_query($store_id,'db_salesreturn','return_date',$from_date,$to_date);

	}
	function _get_db_purchase_ids($store_id='',$from_date,$to_date){

		return $this->_create_query($store_id,'db_purchase','purchase_date',$from_date,$to_date);

	}
	function _get_db_purchase_return_ids($store_id='',$from_date,$to_date){

		return $this->_create_query($store_id,'db_purchasereturn','return_date',$from_date,$to_date);

	}
	function _get_db_expense_ids($store_id='',$from_date,$to_date){
		
		return $this->_create_query($store_id,'db_expense','expense_date',$from_date,$to_date);

	}

	public function get_profit_loss_report(){

			$store_id=$this->input->post('store_id');
			$from_date=$this->input->post('from_date');
			$to_date=$this->input->post('to_date');
			$from_date = system_fromatted_date($from_date);
			$to_date = system_fromatted_date($to_date);

			$sales_ids = $this->_get_db_sales_ids($store_id,$from_date,$to_date);
			$sales_return_ids = $this->_get_db_sales_return_ids($store_id,$from_date,$to_date);
			$purchase_ids = $this->_get_db_purchase_ids($store_id,$from_date,$to_date);
			$purchase_return_ids = $this->_get_db_purchase_return_ids($store_id,$from_date,$to_date);
			$expense_ids = $this->_get_db_expense_ids($store_id,$from_date,$to_date);

			
			
			$info=array();

			//Get opening Balance
			if(store_module() && is_admin()){if(!empty($store_id)){ 
						$this->db->where("a.store_id",$store_id);}
					}else{ 
						$this->db->where("a.store_id",get_current_store_id());	
				}
			$this->db->select("SUM(b.adjustment_qty * a.purchase_price) AS  opening_stock_price");
			$this->db->from("db_items AS a , db_stockadjustmentitems AS b");
			$this->db->where("a.id=b.item_id");
			$seg_id = $this->_get_segment_id();
			if($seg_id > 0){
				$this->db->where("a.segment_id", $seg_id);
			}
			$query = $this->db->get()->row();
            $opening_stock_price=$query->opening_stock_price;
            $info['opening_stock_price']=(store_number_format($opening_stock_price));
            


            //total purchase amt
			$this->db->select("COALESCE(SUM(a.tax_amt),0) AS tax_amt");
			$this->db->select("COALESCE(SUM(a.discount_amt),0) AS discount_amt");
			$this->db->from("db_purchaseitems as a");
			$this->db->where("a.purchase_id in (".$purchase_ids.")");
			$query = $this->db->get()->row();
            $purchase_discount_amt=$query->discount_amt;
            $purchase_tax_amt=$query->tax_amt;
            $info['purchase_tax_amt']=(store_number_format($purchase_tax_amt));
            

            //total purchase amt
			$this->db->select("COALESCE(SUM(grand_total),0) AS pur_total");
			$this->db->select("COALESCE(SUM(other_charges_amt),0) AS other_charges_amt");
			$this->db->select("COALESCE(SUM(tot_discount_to_all_amt),0) AS tot_discount_to_all_amt");
			$this->db->select("COALESCE(SUM(paid_amount),0) AS paid_amount");
			$this->db->from("db_purchase");
			$this->db->where("id in (".$purchase_ids.")");

			$query = $this->db->get()->row();

            $pur_total=$query->pur_total;
            $pur_total-=$purchase_tax_amt;
            $info['pur_total']=(store_number_format($pur_total));

            //Other Charge of Purchase entry
            $pur_other_charges_amt=$query->other_charges_amt;
            $info['pur_other_charges_amt']=(store_number_format($pur_other_charges_amt));

            //Disount purchase entry
			$purchase_discount_amt+=$query->tot_discount_to_all_amt;
            $info['purchase_discount_amt']=(store_number_format($purchase_discount_amt));

            //purchase Paid Amount
            $purchase_paid_amount=$query->paid_amount;
            $info['purchase_paid_amount']=(store_number_format($purchase_paid_amount));
            
            //total purchase due
            $purchase_due_total=$pur_total - $query->paid_amount;
            $info['purchase_due_total']=(store_number_format($purchase_due_total));





            /***********Purchase Return**********/
            //return tax amt
			$this->db->select("COALESCE(SUM(tax_amt),0) AS tax_amt");
			$this->db->select("COALESCE(SUM(discount_amt),0) AS discount_amt");
			$this->db->where("return_id in (".$purchase_return_ids.")");
			$this->db->from("db_purchaseitemsreturn");
			$query = $this->db->get()->row();
			
			//Disount purchase return entry
            $purchase_return_discount_amt=$query->discount_amt;

            $purchase_return_tax_amt=$query->tax_amt;
            $info['purchase_return_tax_amt']=(store_number_format($purchase_return_tax_amt));
            
            //total purchase return amt
			$this->db->select("COALESCE(SUM(grand_total),0) AS pur_total");
			$this->db->select("COALESCE(SUM(other_charges_amt),0) AS other_charges_amt");
			$this->db->select("COALESCE(SUM(tot_discount_to_all_amt),0) AS tot_discount_to_all_amt");
			$this->db->select("COALESCE(SUM(paid_amount),0) AS paid_amount");
			$this->db->where("id in (".$purchase_return_ids.")");
			$this->db->from("db_purchasereturn");
			$query = $this->db->get()->row();
			
            $pur_return_total=$query->pur_total;
            $pur_return_total-=$purchase_return_tax_amt;
            $info['pur_return_total']=(store_number_format($pur_return_total));

            //Due
            $purchase_return_due_total=$pur_return_total - $query->paid_amount;
            $info['purchase_return_due_total']=(store_number_format($purchase_return_due_total));

            //Other Charge of Purchase return entry
            $pur_return_other_charges_amt=$query->other_charges_amt;
            $info['pur_return_other_charges_amt']=(store_number_format($pur_return_other_charges_amt));
            
            //Disount purchase return entry
            $purchase_return_discount_amt+=$query->tot_discount_to_all_amt;
            $info['purchase_return_discount_amt']=(store_number_format($purchase_return_discount_amt));

            //Purchase Return Paid Amount
            $purchase_return_paid_amount=$query->paid_amount;
            $info['purchase_return_paid_amount']=(store_number_format($purchase_return_paid_amount));
            
            
            /***********Sales Entry**********/
			$this->db->select("COALESCE(SUM(tax_amt),0) AS tax_amt");
			$this->db->select("COALESCE(SUM(discount_amt),0) AS discount_amt");
			$this->db->where("sales_id in (".$sales_ids.")");
			$this->db->from("db_salesitems");
			$query = $this->db->get()->row();
			
            
			//total sales amt
            $sales_tax_amt=$query->tax_amt;
            $info['sales_tax_amt']=(store_number_format($sales_tax_amt));
            
            
            
            //Disount sales entry
            $sales_discount_amt=$query->discount_amt;
            

            //Coupon Disount sales entry
			$this->db->select("COALESCE(SUM(b.coupon_amt),0) AS coupon_amt");
			$this->db->select("COALESCE(SUM(other_charges_amt),0) AS other_charges_amt");
			$this->db->select("COALESCE(SUM(tot_discount_to_all_amt),0) AS tot_discount_to_all_amt");
			$this->db->select("COALESCE(sum(grand_total),0) AS tot_sal_grand_total");
			$this->db->select("COALESCE(SUM(paid_amount),0) AS paid_amount");
			$this->db->from("db_sales as b");
			$this->db->where("id in (".$sales_ids.")");
			$this->db->where("b.sales_status='Final'");
			$query = $this->db->get()->row();

            $coupon_discount_amt=$query->coupon_amt;
            $info['coupon_discount_amt']=(store_number_format($coupon_discount_amt));

            //Other Charge of Sales entry
            $sal_other_charges_amt=$query->other_charges_amt;
            $info['sal_other_charges_amt']=(store_number_format($sal_other_charges_amt));

            //Discount Amount
            $sales_discount_amt+=$query->tot_discount_to_all_amt;
            $info['sales_discount_amt']=(store_number_format($sales_discount_amt));
            
            
            //Total SAles amount
            $sal_total=$query->tot_sal_grand_total;
            $tot_sal_total=($sal_total-$sales_tax_amt+$coupon_discount_amt);
            $info['sal_total']=(store_number_format($tot_sal_total));

            //Due
            $sales_due_total=$sal_total - $query->paid_amount;
            $info['sales_due_total']=(store_number_format($sales_due_total));
        
            //sales Paid Amount
            $sales_paid_amount=$query->paid_amount;
            $info['sales_paid_amount']=(store_number_format($sales_paid_amount));
            


            /***********Sales Return**********/
			$this->db->select("COALESCE(SUM(tax_amt),0) AS tax_amt");
			$this->db->select("COALESCE(SUM(discount_amt),0) AS discount_amt");
			$this->db->from("db_salesitemsreturn");
			$this->db->where("return_id in (".$sales_return_ids.")");
			$query = $this->db->get()->row();

			//Disount sales return entry
            $sales_return_discount_amt=$query->discount_amt;

			//total sales return amt
            $sales_return_tax_amt=$query->tax_amt;
            $info['sales_return_tax_amt']=(store_number_format($sales_return_tax_amt));
            
            
			$this->db->select("COALESCE(SUM(grand_total),0) AS sal_total");
			$this->db->select("COALESCE(SUM(other_charges_amt),0) AS other_charges_amt");
			$this->db->select("COALESCE(SUM(coupon_amt),0) AS coupon_amt");
			$this->db->select("COALESCE(SUM(tot_discount_to_all_amt),0) AS tot_discount_to_all_amt");
			$this->db->select("COALESCE(SUM(paid_amount),0) AS paid_amount");
			$this->db->where("id in (".$sales_return_ids.")");
			$this->db->from("db_salesreturn");
			$query = $this->db->get()->row();
			

			//total sales return amt
            $sal_return_total=$query->sal_total;
            $sal_return_total-=$sales_return_tax_amt;
            $info['sal_return_total']=(store_number_format($sal_return_total));

            //Due
            $sales_return_due_total=$sal_return_total - $query->paid_amount;
            $info['sales_return_due_total']=(store_number_format($sales_return_due_total));

            //Other Charge of Sales return entry
            $sal_return_other_charges_amt=$query->other_charges_amt;
            $info['sal_return_other_charges_amt']=(store_number_format($sal_return_other_charges_amt));
            
            //Coupon Disount sales entry
            $coupon_discount_amt=$query->coupon_amt;
            $info['return_coupon_discount_amt']=(store_number_format($coupon_discount_amt));

            //Discount 
            $sales_return_discount_amt+=$query->tot_discount_to_all_amt;
            $info['sales_return_discount_amt']=(store_number_format($sales_return_discount_amt));
            
            //sales Return Paid Amount;
            $sales_return_paid_amount=$query->paid_amount;
            $info['sales_return_paid_amount']=(store_number_format($sales_return_paid_amount));
            
            
            /***********Sales Return**********/
			$this->db->select("COALESCE(SUM(expense_amt),0) AS exp_total");
			$this->db->where("id in (".$expense_ids.")");
			$this->db->from("db_expense");
			$query = $this->db->get()->row();

			//expense total
            $exp_total=$query->exp_total;
            $info['exp_total']=(store_number_format($exp_total));;
                        
           	//GROSS PROFIT & NET PROFIT
            $sales_details = $this->get_sales_item_sum($sales_ids);
            $sal_item_pur_price = $sales_details['purchase_price'];
            $sal_cost = $sales_details['sales_price'];
            $sal_tax_amt = $sales_details['tax_amt'];
            $net_sales = $sal_cost-$sal_item_pur_price;//ACTUAL SALES VALUE


            $return_details = $this->get_sales_return_item_sum($sales_return_ids);
            $ret_item_pur_price = $return_details['purchase_price'];
            $ret_cost = $return_details['return_price'];
            $ret_tax_amt = $return_details['tax_amt'];
            $net_return = $ret_cost - $ret_item_pur_price;//ACTUAL RETURN VALUE
            

            //TO FIND GROSS PROFIT = (SALES PRICE - PURCHASE PRICE OF ITEM) - (SALES RETURN - PURCHASE PRICE OF ITEM)
            /**
             * Gorss prfit = Sales - Purchase price
             * To find gross prfit we are also want deduct return sales records
            */
            $gross_profit = $net_sales - $net_return;

            $info['net_sales']=(store_number_format($sal_cost));
            $info['sales_return_total']=(store_number_format($ret_cost));
            $info['gross_profit']=(store_number_format($gross_profit));

            
            //Tax
            //Sales & Retuern tax, because we are calculating sum
            $tot_tax = $sal_tax_amt - $ret_tax_amt;
            //Now you got valid tax

            //To find net profit now need to deduct valid tax from gross profit
            //also deduct expenses
            $net_profit = ($gross_profit - $tot_tax) - $exp_total;
            $info['tot_net_profit']=(store_number_format($net_profit));

            //Find purchase price of the sales item
            

            return $info;
	}


	public function get_sales_item_sum($sales_ids){
		$this->db->select("a.sales_qty,a.purchase_price,a.total_cost,a.tax_amt,a.tax_type");
		$this->db->select("b.tax");
		$this->db->from('db_salesitems a');
		$this->db->where("a.sales_id in (".$sales_ids.")");

		$this->db->join('db_tax b','b.id=a.tax_id','left');
		

		$Q1 = $this->db->get();
		$sum_pur_price = 0;
		$sum_sal_price = 0;
		$sum_tax_amt = 0;
		if($Q1->num_rows()>0){
			foreach ($Q1->result() as $res1){

				$sales_tax_amt = $res1->tax_amt;
				$sales_qty = $res1->sales_qty;

				$purchase_price = ($res1->tax_type == 'Exclusive') ? $res1->purchase_price : original_cost($res1->purchase_price,$res1->tax,'Inclusive');

				

				$sales_price = $res1->total_cost;

				$tot_pur_price = $sales_qty * $purchase_price;

				$sum_pur_price+=$tot_pur_price;
				$sum_sal_price+=$sales_price;
				$sum_tax_amt+=$sales_tax_amt;
			}
		}

		return array(
					'purchase_price' => $sum_pur_price,
					'sales_price' => $sum_sal_price,
					'tax_amt' => $sum_tax_amt,
				);
	}
	public function get_sales_return_item_sum($sales_return_ids){
		$this->db->select("a.return_qty,a.purchase_price,a.total_cost,a.tax_amt,a.tax_type");
		$this->db->select("b.tax");
		
		$this->db->from('db_salesitemsreturn a');
		$this->db->where("a.return_id in (".$sales_return_ids.")");

		$this->db->join('db_tax b','b.id=a.tax_id','left');

		$Q1 = $this->db->get();
		$sum_pur_price = 0;
		$sum_return_price = 0;
		$sum_tax_amt = 0;
		if($Q1->num_rows()>0){
			foreach ($Q1->result() as $res1){
				$return_qty = $res1->return_qty;

				$purchase_price = ($res1->tax_type == 'Exclusive') ? $res1->purchase_price : original_cost($res1->purchase_price,$res1->tax,'Inclusive');


				$return_price = $res1->total_cost;
				$tax_amt = $res1->tax_amt;

				$tot_pur_price = $return_qty * $purchase_price;

				$sum_pur_price+=$tot_pur_price;
				$sum_return_price+=$return_price;
				$sum_tax_amt+=$tax_amt;
			}
		}

		return array(
					'purchase_price' => $sum_pur_price,
					'return_price' => $sum_return_price,
					'tax_amt' => $sum_tax_amt,
				);
	}
	
	
	public function get_profit_by_item(){
		
		extract($_POST);
	
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		
		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("c.warehouse_id",$warehouse_id);
		}
		if(store_module() && is_admin()){
			if(!empty($store_id)){ $this->db->where("c.store_id",$store_id);}
			}else{ $this->db->where("c.store_id",get_current_store_id());	
		}
		$this->db->select("a.service_bit, b.tax_amt,b.item_id,a.item_name,COALESCE(sum(b.sales_qty),0) as sales_qty,a.purchase_price,
						COALESCE(SUM(total_cost),0) as total_cost");
		$this->db->from("db_items as a, db_salesitems as b, db_sales as c");
		$this->db->where("c.id=b.sales_id and a.id=b.item_id and c.sales_status='Final'");
		$this->db->where("( c.sales_date>='".$from_date."' and  c.sales_date<='".$to_date."')");
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}
		$this->db->group_by("item_id");
		//echo $this->db->get_compiled_select();exit();
        $q1=$this->db->get();
		
		if($q1->num_rows()>0){
			$i=0;
			$tot_purchase_price=0;
			$tot_sales_cost=0;
			$gross_profit=0;
			$tot_purchase_return_price=0;
			$tot_sales_return_price=0;
			$tot_sales_qty=0;
			$tot_purchase_return_qty=0;
			$tot_sales_return_qty=0;
			$grand_profit=0;
			$tot_net_profit=0;
			foreach ($q1->result() as $res1) {
				/*Purchase Return Quantity*/
				$purchase_return_qty=$this->db->query("
						SELECT COALESCE(sum(return_qty),0) as return_qty
						FROM db_purchaseitemsreturn
						WHERE 
						item_id =".$res1->item_id)->row()->return_qty;

				/*Sales Return Quantity*/
				$q3=$this->db->query("
						SELECT COALESCE(sum(total_cost),0) as total_cost,COALESCE(sum(return_qty),0) as return_qty
						FROM db_salesitemsreturn
						WHERE 
						item_id =".$res1->item_id);
				$sales_return_total_cost=$q3->row()->total_cost;
				$sales_return_qty=$q3->row()->return_qty;
				
				$qty = $res1->sales_qty-$sales_return_qty;
				//$purchase_price =  $res1->purchase_price * $qty;
				$purchase_price = ($res1->service_bit==0) ? $res1->purchase_price * $qty : 0;

				$total_cost = ($res1->total_cost - $sales_return_total_cost);
				//$purchase_return_price = $res1->purchase_price*$purchase_return_qty;
				$profit = $total_cost - $purchase_price;

				$tax_amt = $res1->tax_amt/$res1->sales_qty;

			    $net_profit =$profit-($tax_amt*$qty);

				echo "<tr>";
				echo "<td>".++$i."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".format_qty($qty)."</td>";
				echo "<td style='text-align:right;'>".store_number_format($total_cost)."</td>";
				echo "<td style='text-align:right;'>".(store_number_format($purchase_price))."</td>";
				/*echo "<td style=''>".$purchase_return_qty."</td>";
				echo "<td style='text-align:right;'>".(store_number_format($purchase_return_price))."</td>";*/
				/*echo "<td style=''>".$sales_return_qty."</td>";
				echo "<td style='text-align:right;'>".($sales_return_total_cost)."</td>";*/
				echo "<td style='text-align:right;'>".(store_number_format($profit))."</td>";
				//echo "<td style='text-align:right;'>".(store_number_format($net_profit))."</td>";
				echo "</tr>";
				$tot_purchase_price+=$purchase_price;
				//$tot_purchase_return_price+=$purchase_return_price;
				$tot_sales_cost+=$total_cost;
				//$tot_sales_return_cost+=$sales_return_total_cost;
				//$gross_profit+=(($profit + $purchase_return_price)-$sales_return_total_cost);
				$tot_sales_qty+=($res1->sales_qty-$sales_return_qty);
				$tot_purchase_return_qty+=$purchase_return_qty;
				$tot_sales_return_qty+=$sales_return_qty;
				$gross_profit+=$profit;
				$tot_net_profit+=$net_profit;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='2'><b>Total :</b></td>
					  <td class='text-bold'>".format_qty($tot_sales_qty)."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_sales_cost))."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_purchase_price))."</td>
					  
					  <td class='text-right text-bold'>".(store_number_format($gross_profit))."</td>
				  </tr>";
				  /*<td class='text-bold'>".$tot_purchase_return_qty."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_purchase_return_price))."</td>
					  <td class='text-bold'>".$tot_sales_return_qty."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_sales_return_cost))."</td>
					  */
		}
		else{
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan=7>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}
	public function get_profit_by_invoice(){
		
		extract($_POST);
		/*$from_date=date("Y-m-d",strtotime($from_date));
		$to_date=date("Y-m-d",strtotime($to_date));*/

		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);
		

		
		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id",$warehouse_id);
		}
		if(store_module() && is_admin()){
			if(!empty($store_id)){ $this->db->where("a.store_id",$store_id);}
			}else{ $this->db->where("a.store_id",get_current_store_id());	
		}
		$this->db->select("a.coupon_amt,a.id,a.sales_date,a.sales_code,b.customer_name");
		$this->db->from("db_sales as a,db_customers as b");
		$this->db->where("a.sales_status='Final' and b.id=a.customer_id");
		$this->db->where("( a.sales_date>='".$from_date."' and a.sales_date<='".$to_date."')");
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}

		$q1=$this->db->get();

		if($q1->num_rows()>0){
			$i=0;
			$tot_purchase_price=0;
			$tot_sales_cost=0;
			$tot_profit=0;
			$net_profit=0;
			$tot_net_profit=0;

			foreach ($q1->result() as $res1) {
				$q2=$this->db->query("SELECT b.sales_qty,COALESCE(SUM(a.purchase_price*sales_qty),0) AS purchase_price, COALESCE(SUM(total_cost),0) AS total_cost FROM db_items AS a, db_salesitems AS b, db_sales AS c WHERE c.id=b.sales_id AND a.id=b.item_id and c.sales_status='Final'
					AND b.sales_id=".$res1->id);

				$q3=$this->db->query("SELECT COALESCE(SUM(a.purchase_price*return_qty),0) AS purchase_price, COALESCE(SUM(total_cost),0) AS total_cost FROM db_items AS a, db_salesitemsreturn AS b, db_salesreturn AS c WHERE c.id=b.return_id AND a.id=b.item_id and c.return_status!='Final'
					AND b.sales_id=".$res1->id);
				$purchase_return_price=$q3->row()->purchase_price;



				//Total price item_purchase_price * qty
				$purchase_price = ($q2->row()->purchase_price-$purchase_return_price);
				//Total price item_sales_price * qty
				$sales_price = ($q2->row()->total_cost-$q3->row()->total_cost);

				$coupon_amt = $res1->coupon_amt;
				$profit = $sales_price - $purchase_price;
				
				/*$sales_tax_amt =$this->db->query("select COALESCE(SUM(tax_amt),0) AS tax_amt from db_salesitems where sales_id=".$res1->id)->row()->tax_amt;
				
				$sales_return_tax_amt =$this->db->query("select COALESCE(SUM(tax_amt),0) AS tax_amt from db_salesitemsreturn where sales_id=".$res1->id)->row()->tax_amt;

				$net_profit = $profit + ($sales_tax_amt-$sales_return_tax_amt);*/
				echo "<tr>";
				echo "<td>".++$i."</td>";
				echo "<td>".$res1->sales_code."</td>";
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td style='text-align:right;'>".store_number_format($sales_price)."</td>";
				echo "<td style='text-align:right;'>".store_number_format($purchase_price)."</td>";
				echo "<td style='text-align:right;'>".store_number_format($profit)."</td>";
				//echo "<td style='text-align:right;'>".(store_number_format($net_profit))."</td>";
				echo "</tr>";
				$tot_purchase_price+=$purchase_price;
				$tot_sales_cost+=$sales_price;
				$tot_profit+=$profit;
				$tot_net_profit+=$net_profit;
			}
			echo "<tr>
					  <td class='text-right text-bold' colspan='4'><b>Total :</b></td>
					  <td class='text-right text-bold'>".(store_number_format($tot_sales_cost))."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_purchase_price))."</td>
					  <td class='text-right text-bold'>".(store_number_format($tot_profit))."</td>
					  
				  </tr>";
		}
		else{
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan=7>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}

	public function show_seller_points_report(){
		extract($_POST);

		/*$from_date=date("Y-m-d",strtotime($from_date));
		$to_date=date("Y-m-d",strtotime($to_date));*/
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id",$warehouse_id);
		}
		
		$this->db->select("a.created_by,c.seller_points, a.id,a.sales_code,a.sales_date,b.customer_name,b.customer_code,a.grand_total,a.paid_amount,a.store_id");
		$this->db->select("c.sales_qty,d.item_name");
	    
	    
		if($view_all=="no"){
			$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		}
//		$this->db->group_by("c.`item_id`");
		$this->db->order_by("a.`sales_date`,a.sales_code",'desc');
		$this->db->from("db_sales as a");
		$this->db->where("a.`id`= c.`sales_id`");
		$this->db->where("a.`sales_status`= 'Final'");
		$this->db->from("db_items as d");
		$this->db->where("d.`id`= c.`item_id`");
		$this->db->from("db_customers as b");
		$this->db->where("b.`id`= a.`customer_id`");
		$this->db->from("db_salesitems as c");
		if(!empty($created_by)){
			$this->db->where("upper(a.created_by)=upper('$created_by')");
		}
		if($item_id!=''){
			$this->db->where("c.item_id=$item_id");
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_seller_points=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				if($store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}

				
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".format_qty($res1->sales_qty)."</td>";
				echo "<td>".ucfirst($res1->created_by)."</td>";
				echo "<td>".$res1->seller_points."</td>";
				echo "</tr>";
				$tot_seller_points+=$res1->seller_points;
			}

			$total_columns_count=6;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}

			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".number_format($tot_seller_points,2)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=7;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//report end

	public function show_sales_tax_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}

		$this->db->select("a.warehouse_id,a.store_id,");
		$this->db->select("a.id,a.sales_code,a.sales_date,b.customer_name,a.grand_total,b.tax_number");
		$this->db->select("a.tot_discount_to_all_amt");
		$this->db->select("a.round_off");
		
		/*if($customer_id!=''){	
			$this->db->where("a.customer_id=$customer_id");
		}*/
		
		$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		
		$this->db->from("db_sales as a");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}
		
		$this->db->from("db_customers as b");
		$this->db->where("b.`id`= a.`customer_id`");
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_grand_total=0;
			foreach ($q1->result() as $res1) {

				/*Find Tax Amount*/
				$q2 = $this->db->select("COALESCE(sum(tax_amt),0) as tax_amt")
								->select("COALESCE(sum(price_per_unit),0) as price_per_unit")
								->select("COALESCE(sum(discount_amt),0) as discount_amt")
								->where("sales_id",$res1->id)->get("db_salesitems")->row();
				$tax_amt = $q2->tax_amt;
				$discount_amt = $q2->discount_amt;
				$price_per_unit = $q2->price_per_unit;

				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}

				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->tax_number."</td>";
				echo "<td class='text-right'>".store_number_format($price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($discount_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($tax_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->grand_total)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$price_per_unit;
				$tot_discount_amt+=$discount_amt;
				$tot_tax_amt+=$tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_grand_total+=$res1->grand_total;

			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_tax_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_grand_total)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=10;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end

	public function show_purchase_tax_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}

		$this->db->select("a.warehouse_id,a.store_id,");
		$this->db->select("a.id,a.purchase_code,a.purchase_date,b.supplier_name,a.grand_total,b.tax_number");
		$this->db->select("a.tot_discount_to_all_amt");
		$this->db->select("a.round_off");
		
		/*if($supplier_id!=''){	
			$this->db->where("a.supplier_id=$supplier_id");
		}*/
		
		$this->db->where("(a.purchase_date>='$from_date' and a.purchase_date<='$to_date')");
		
		$this->db->from("db_purchase as a");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		
		$this->db->from("db_suppliers as b");
		$this->db->where("b.`id`= a.`supplier_id`");
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_grand_total=0;
			foreach ($q1->result() as $res1) {

				/*Find Tax Amount*/
				$q2 = $this->db->select("COALESCE(sum(tax_amt),0) as tax_amt")
								->select("COALESCE(sum(price_per_unit),0) as price_per_unit")
								->select("COALESCE(sum(discount_amt),0) as discount_amt")
								->where("purchase_id",$res1->id)->get("db_purchaseitems")->row();
				$tax_amt = $q2->tax_amt;
				$discount_amt = $q2->discount_amt;
				$price_per_unit = $q2->price_per_unit;

				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("purchase/invoice/$res1->id")."'>".$res1->purchase_code."</a></td>";
				}
				else{
				echo "<td>".$res1->purchase_code."</td>";	
				}

				echo "<td>".show_date($res1->purchase_date)."</td>";
				echo "<td>".$res1->supplier_name."</td>";
				echo "<td>".$res1->tax_number."</td>";
				echo "<td class='text-right'>".store_number_format($price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($discount_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($tax_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->grand_total)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$price_per_unit;
				$tot_discount_amt+=$discount_amt;
				$tot_tax_amt+=$tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_grand_total+=$res1->grand_total;

			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_tax_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_grand_total)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=10;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end

	public function show_gstr_1_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}

		$this->db->select("a.warehouse_id,a.store_id,a.return_bit");
		$this->db->select("a.id,a.sales_code,a.sales_date,b.customer_name,a.grand_total,b.gstin,a.customer_id,b.state_id,a.coupon_amt");
		$this->db->select("a.tot_discount_to_all_amt");
		$this->db->select("a.round_off");
		
		
		$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		
		$this->db->from("db_sales as a");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		
		$this->db->join("db_customers as b","b.`id`= a.`customer_id`","left");
		
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_grand_total=0;

			$tot_cgst_amt=0;
			$tot_sgst_amt=0;
			$tot_igst_amt=0;

			foreach ($q1->result() as $res1) {
				$coupon_amt = $res1->coupon_amt;

				/*Find Tax Amount*/
				$q2 = $this->db->select("COALESCE(sum(tax_amt),0) as tax_amt,tax_id")
								->select("COALESCE(sum(price_per_unit),0) as price_per_unit")
								->select("COALESCE(sum(discount_amt),0) as discount_amt")
								->where("sales_id",$res1->id)->get("db_salesitems")->row();
				$tax_amt = $q2->tax_amt;
				$discount_amt = $q2->discount_amt;
				$discount_amt += $coupon_amt;
				$price_per_unit = $q2->price_per_unit;


				/*Find Customer State*/
				$customer_state='';
				if(!empty($res1->state_id)){
					$customer_state=$this->db->query("select state from db_states where id='".$res1->state_id."'")->row()->state;
				}

				/*Set GST type*/
				$sgst_amt =$cgst_amt=$igst_amt = 0;

				$total_before_tax = $res1->grand_total - $discount_amt - $tax_amt;

				$total_after_tax = $total_before_tax + $tax_amt;

				

				if(empty($customer_state) || (strtoupper($customer_state) == strtoupper(get_store_details($res1->store_id)->state))){
				    $sgst_amt = $cgst_amt = $tax_amt / 2;
				}else{
				    $sgst_amt = $cgst_amt = 0;
				    $igst_amt = $tax_amt;
				}


				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				$return_label = ($res1->return_bit==1) ? '<br><span class="text-danger">(Returned)</span>' : '';
				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a>".$return_label."</td>";
				}
				else{
				echo "<td>".$res1->sales_code.$return_label."</td>";	
				}

				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->gstin."</td>";
				echo "<td class='text-right'>".store_number_format($price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($discount_amt)."</td>";
				echo "<td class='text-right'>".get_tax_details($q2->tax_id)->tax_name."</td>";
				echo "<td class='text-right'>".store_number_format($cgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($sgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_amt)."</td>";

				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->grand_total)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$price_per_unit;
				$tot_discount_amt+=$discount_amt;
				$tot_tax_amt+=$tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_grand_total+=$res1->grand_total;

				$tot_cgst_amt+=$cgst_amt;
				$tot_sgst_amt+=$sgst_amt;
				$tot_igst_amt+=$igst_amt;


			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_cgst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_sgst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_igst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_grand_total)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=13;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end
	
	public function show_gstr_2_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}

		$this->db->select("a.warehouse_id,a.store_id,");
		$this->db->select("a.id,a.purchase_code,a.purchase_date,b.supplier_name,a.grand_total,b.tax_number,a.supplier_id,b.state_id");
		$this->db->select("a.tot_discount_to_all_amt");
		$this->db->select("a.round_off");
		
		
		$this->db->where("(a.purchase_date>='$from_date' and a.purchase_date<='$to_date')");
		
		$this->db->from("db_purchase as a");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		
		$this->db->from("db_suppliers as b");
		$this->db->where("b.`id`= a.`supplier_id`");
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_grand_total=0;

			$tot_cgst_amt=0;
			$tot_sgst_amt=0;
			$tot_igst_amt=0;

			foreach ($q1->result() as $res1) {

				/*Find Tax Amount*/
				$q2 = $this->db->select("COALESCE(sum(tax_amt),0) as tax_amt,tax_id")
								->select("COALESCE(sum(price_per_unit),0) as price_per_unit")
								->select("COALESCE(sum(discount_amt),0) as discount_amt")
								->where("purchase_id",$res1->id)->get("db_purchaseitems")->row();
				$tax_amt = $q2->tax_amt;
				$discount_amt = $q2->discount_amt;
				$price_per_unit = $q2->price_per_unit;


				/*Find supplier State*/
				$supplier_state='';
				if(!empty($res1->state_id)){
					$supplier_state=$this->db->query("select state from db_states where id='".$res1->state_id."'")->row()->state;
				}

				/*Set GST type*/
				$sgst_amt =$cgst_amt=$igst_amt = 0;

				$total_before_tax = $res1->grand_total - $discount_amt - $tax_amt;

				$total_after_tax = $total_before_tax + $tax_amt;

				
				
				if(empty($supplier_state) || (strtoupper($supplier_state) == strtoupper(get_store_details($res1->store_id)->state))){
				    $sgst_amt = $cgst_amt = $tax_amt / 2;
				}else{
				    $sgst_amt = $cgst_amt = 0;
				    $igst_amt = $tax_amt;
				}


				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("purchase/invoice/$res1->id")."'>".$res1->purchase_code."</a></td>";
				}
				else{
				echo "<td>".$res1->purchase_code."</td>";	
				}

				echo "<td>".show_date($res1->purchase_date)."</td>";
				echo "<td>".$res1->supplier_name."</td>";
				echo "<td>".$res1->tax_number."</td>";
				echo "<td class='text-right'>".store_number_format($price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($discount_amt)."</td>";
				echo "<td class='text-right'>".get_tax_details($q2->tax_id)->tax_name."</td>";
				echo "<td class='text-right'>".store_number_format($cgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($sgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_amt)."</td>";

				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->grand_total)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$price_per_unit;
				$tot_discount_amt+=$discount_amt;
				$tot_tax_amt+=$tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_grand_total+=$res1->grand_total;

				$tot_cgst_amt+=$cgst_amt;
				$tot_sgst_amt+=$sgst_amt;
				$tot_igst_amt+=$igst_amt;


			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_cgst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_sgst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_igst_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_grand_total)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=13;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end


	public function show_customer_orders(){
		extract($_POST);

		
		$within_date = (!empty($within_date)) ? system_fromatted_date($within_date) : '';
	
		$this->db->select("*");
		$this->db->from("db_customers");
	    if(!empty($store_id)){
			$this->db->where("store_id",$store_id);
		}
		if($customer_id!=''){
			$this->db->where("id=$customer_id");
		}
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();

		//print_r($q1);exit;
		if($q1->num_rows()>0){

			$i=0;
			foreach ($q1->result() as $res1) {

				$this->db->select("sales_date,sales_code,id")
						->from("db_sales")
						->where("customer_id",$res1->id);
				if(!empty($within_date)){
					$this->db->where("sales_date<='$within_date'");
				}
				$this->db->order_by("sales_date",'asc');
						/*echo "<br> ".$this->db->get_compiled_select();
						continue;*/
						
						$q2 = $this->db->get();

						//echo "<br> ".$q2->num_rows();
						//continue;
				if($q2->num_rows()>0){
					
						//$res2 = $q2->row();

						foreach($q2->result() as $res2){
							$date_difference = date_difference($res2->sales_date,date("Y-m-d"));

							echo "<tr>";
							echo "<td>".++$i."</td>";
							if(store_module() && is_admin()){
								echo "<td>".get_store_name($res1->store_id)."</td>";	
							}
							echo "<td>".$res1->customer_name."</td>";
							echo "<td>".show_date($res2->sales_date)."</td>";
							
							if($store_id==get_current_store_id()){
							echo "<td><a title='View Invoice' href='".base_url("sales/invoice/$res2->id")."'>".$res2->sales_code."</a></td>";
							}
							else{
							echo "<td>".$res2->sales_code."</td>";	
							}
							echo "<td>".$date_difference."</td>";
							echo "</tr>";
						}
						
				}
				

			}

		}
		else{
			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}

	public function show_delivery_sheet(){
		extract($_POST);

		/*$from_date=date("Y-m-d",strtotime($from_date));
		$to_date=date("Y-m-d",strtotime($to_date));*/
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		$this->db->select("a.id,a.sales_code,a.sales_date,b.customer_name,a.grand_total,a.paid_amount,a.store_id,a.created_time");
	    
		if($customer_id!=''){
			
			$this->db->where("a.customer_id=$customer_id");
		}
		
		$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		
		$this->db->where("b.`id`= a.`customer_id`");
		$this->db->from("db_sales as a");
		$this->db->where("a.`sales_status`= 'Final'");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("a.segment_id", $seg_id);
		}
		
		$this->db->from("db_customers as b");
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_grand_total=0;
			$tot_paid_amount=0;
			$due_amount=0;
			$tot_due_amount=0;
			$tot_sales_qty=0;
			$tot_return_qty=0;
			foreach ($q1->result() as $res1) {

				$tot_grand_total+=$res1->grand_total;
				$tot_paid_amount+=$res1->paid_amount;
				

				//Find the Sales items of the item
				$q3 = $this->db->select("coalesce(sum(sales_qty),0) as sales_qty")
								->where("sales_id",$res1->id)
								->get("db_salesitems")->row();
				$sales_qty = $q3->sales_qty;

				$q4 = $this->db->select("coalesce(sum(grand_total),0) as grand_total")
								->select("coalesce(sum(paid_amount),0) as paid_amount")
								->where("sales_id",$res1->id)
								->get("db_salesreturn")->row();

				//Find the return of the item
				$q2 = $this->db->select("coalesce(sum(return_qty),0) as return_qty")
								->where("sales_id",$res1->id)
								->get("db_salesitemsreturn")->row();

				$return_qty = $q2->return_qty;

				$return_tot = $q4->grand_total;

				$invoices_tot = $res1->grand_total - $return_tot;

				$due_amount=($res1->grand_total-$res1->paid_amount);
				$due_amount-=($q4->paid_amount);
				$tot_due_amount+=$due_amount;


				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->created_time."</td>";

				if($store_id==get_current_store_id()){
				echo "<td><a title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}
				
				echo "<td>".$res1->customer_name."</td>";
				echo "<td class='text-left'>".format_qty($sales_qty)."</td>";
				echo "<td class='text-left'>".format_qty($return_qty)."</td>";
				echo "<td class='text-right'>".store_number_format($invoices_tot)."</td>";
				echo "<td class='text-right'>".store_number_format($due_amount)."</td>";
				
				echo "</tr>";

				$tot_return_qty+=$return_qty;
				$tot_sales_qty+=$sales_qty;
				

			}

			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_sales_qty)."</td>
					  <td class='text-left text-bold'>".format_qty($tot_return_qty)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_grand_total)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_due_amount)."</td>
					  
				  </tr>";
		}
		else{
			$total_columns_count=9;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}


	public function show_load_sheet(){
		extract($_POST);

		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		
		$this->db->select("a.id,a.sales_code,a.sales_date,b.customer_name,b.customer_code,a.grand_total,a.paid_amount,a.store_id");
		$this->db->select("sum(c.sales_qty) as sales_qty");
		$this->db->select("d.item_name,d.brand_id");
	    
	    
			$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		$this->db->order_by("a.`sales_date`,a.sales_code",'desc');
		$this->db->from("db_sales as a");
		$this->db->where("a.`id`= c.`sales_id`");
		$this->db->where("a.`sales_status`= 'Final'");
		$this->db->from("db_items as d");
		$this->db->where("d.`id`= c.`item_id`");
		$this->db->from("db_customers as b");
		$this->db->where("b.`id`= a.`customer_id`");
		$this->db->from("db_salesitems as c");
		$this->db->group_by("c.item_id");
		
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			
			$tot_qty=0;
			foreach ($q1->result() as $res1) {

				$brand_name = (!empty($res1->brand_id)) ? get_brand_details($res1->brand_id)->brand_name : '';

				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
							
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$brand_name."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".format_qty($res1->sales_qty)."</td>";
				echo "</tr>";

				$tot_qty+=$res1->sales_qty;

			}

			$total_columns_count=4;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
		

			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_qty)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=5;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}
	public function show_sales_gst_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		/*if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}*/

		if(!empty($customer_id)){
			$this->db->where("a.customer_id",$customer_id);
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}

		$this->db->select("
							a.store_id,
							a.id,
							a.sales_code,
							a.sales_date,
							a.customer_id,
							a.round_off,
							a.coupon_amt,

							b.state_id,
							b.gstin,
							b.customer_name,

							c.item_id,
							c.sales_qty,
							c.price_per_unit,
							c.tax_type,
							c.tax_id,
							c.tax_amt,
							c.discount_type,
							c.discount_input,
							c.discount_amt,
							c.unit_total_cost,
							c.total_cost,

							d.item_name,
							d.hsn,

							t.tax_name,
							t.tax,

							s.state,
						");
		
		
		$this->db->from("db_sales as a");
		$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");
		//Customer - Join
		$this->db->join("db_customers as b","b.`id`= a.`customer_id`","left");
		//Sales Items - Join
		$this->db->join("db_salesitems as c","c.`sales_id`= a.id","left");
		//Item Details - Join
		$this->db->join("db_items as d","d.`id`= c.item_id","left");
		//Tax - Join
		$this->db->join("db_tax as t","t.`id`= c.tax_id","left");
		//Store - Join
		$this->db->join("db_store as s","s.`id`= a.store_id","left");

		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_total_cost=0;
			$tot_sales_qty=0;
			$tot_taxable=0;

			$tot_cgst_amt = $tot_sgst_amt = $tot_igst_amt = 0;

			foreach ($q1->result() as $res1) {
				//Coupon amount
				$coupon_amt = $res1->coupon_amt;
				//Taxable
				$taxable = $res1->price_per_unit-$res1->tax_amt;

				//Customer State
				/*Find Customer State*/
				$customer_state='';
				if(!empty($res1->state_id)){
					$customer_state=$this->db->query("select state from db_states where id='".$res1->state_id."'")->row()->state;
				}

				//validate GST Type
				$gst_type = (strtoupper($customer_state)==strtoupper($res1->state)) ? "GST" : "IGST";

				//Set GST type
				//if($gst_type=='GST'){//Within state
				if(empty($customer_state) || (strtoupper($customer_state) == strtoupper(get_store_details($res1->store_id)->state))){
					$gst_tax_per = ($res1->tax/2);
				    $cgst_amt = ($res1->tax_amt / 2);
				    $sgst_amt = $cgst_amt;
				    $igst_amt =0;
				    $igst_tax_per = 0;
				}else{//IGST
					$igst_tax_per = $res1->tax;
				    $igst_amt = $res1->tax_amt;
				    $cgst_amt = 0;
				    $sgst_amt = 0;
				    $gst_tax_per=0;
				}


				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("sales/invoice/$res1->id")."'>".$res1->sales_code."</a></td>";
				}
				else{
				echo "<td>".$res1->sales_code."</td>";	
				}

				echo "<td>".$res1->customer_name."</td>";
				echo "<td>".$res1->gstin."</td>";
				echo "<td>".show_date($res1->sales_date)."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".format_qty($res1->sales_qty)."</td>";
				echo "<td>".$res1->hsn."</td>";
				echo "<td class='text-right'>".store_number_format($res1->price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->discount_amt+$coupon_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($taxable)."</td>";
				echo "<td class='text-right'>".$res1->tax_name."</td>";
				echo "<td class='text-right'>".store_number_format($gst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($cgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($gst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($sgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_amt)."</td>";

				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->total_cost)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$res1->price_per_unit;
				$tot_discount_amt+=$res1->discount_amt+$coupon_amt;
				$tot_tax_amt+=$res1->tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_total_cost+=$res1->total_cost;
				$tot_sales_qty+=$res1->sales_qty;
				$tot_taxable+=$taxable;

				$tot_cgst_amt+=$cgst_amt;
				$tot_sgst_amt+=$sgst_amt;
				$tot_igst_amt+=$igst_amt;


			}

			$total_columns_count=6;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-right text-bold'>".format_qty($tot_sales_qty)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_taxable)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_cgst_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_sgst_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_igst_amt)."</td>

					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_total_cost)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=20;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end

	public function show_purchase_gst_report(){
		extract($_POST);
		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);


		/*if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
				$this->db->where("a.warehouse_id",$warehouse_id);
		}*/

		if(!empty($supplier_id)){
			$this->db->where("a.supplier_id",$supplier_id);
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}

		$this->db->select("
							a.store_id,
							a.id,
							a.purchase_code,
							a.purchase_date,
							a.supplier_id,
							a.round_off,

							b.state_id,
							b.gstin,
							b.supplier_name,

							c.item_id,
							c.purchase_qty,
							c.price_per_unit,
							c.tax_type,
							c.tax_id,
							c.tax_amt,
							c.discount_type,
							c.discount_input,
							c.discount_amt,
							c.unit_total_cost,
							c.total_cost,

							d.item_name,
							d.hsn,

							t.tax_name,
							t.tax,

							s.state,
						");
		
		
		$this->db->from("db_purchase as a");
		$this->db->where("(a.purchase_date>='$from_date' and a.purchase_date<='$to_date')");
		//supplier - Join
		$this->db->join("db_suppliers as b","b.`id`= a.`supplier_id`","left");
		//purchase Items - Join
		$this->db->join("db_purchaseitems as c","c.`purchase_id`= a.id","left");
		//Item Details - Join
		$this->db->join("db_items as d","d.`id`= c.item_id","left");
		//Tax - Join
		$this->db->join("db_tax as t","t.`id`= c.tax_id","left");
		//Store - Join
		$this->db->join("db_store as s","s.`id`= a.store_id","left");

		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			$tot_price_per_unit=0;
			$tot_discount_amt=0;
			$tot_tax_amt=0;
			$tot_round_off=0;
			$tot_total_cost=0;
			$tot_purchase_qty=0;
			$tot_taxable=0;

			$tot_cgst_amt = $tot_sgst_amt = $tot_igst_amt = 0;

			foreach ($q1->result() as $res1) {

				//Taxable
				$taxable = $res1->price_per_unit-$res1->tax_amt;

				//validate GST Type
				$supplier_state='';
				if(!empty($res1->state_id)){
					$supplier_state=$this->db->query("select state from db_states where id='".$res1->state_id."'")->row()->state;
				}

				//$gst_type = (strtoupper($supplier_state)==strtoupper($res1->state)) ? "GST" : "IGST";

				//Set GST type
				//if($gst_type=='GST'){//Within state

				if(empty($supplier_state) || (strtoupper($supplier_state) == strtoupper(get_store_details($res1->store_id)->state))){
					$gst_tax_per = ($res1->tax/2);
				    $cgst_amt = ($res1->tax_amt / 2);
				    $sgst_amt = $cgst_amt;
				    $igst_amt =0;
				    $igst_tax_per =0;
				}else{//IGST
					$igst_tax_per = $res1->tax;
				    $igst_amt = $res1->tax_amt;
				    $cgst_amt = 0;
				    $sgst_amt = 0;
				    $gst_tax_per = 0;
				}


				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}

				if($res1->store_id==get_current_store_id()){
				echo "<td><a data-toggle='tooltip' target='_blank' title='View Invoice' href='".base_url("purchase/invoice/$res1->id")."'>".$res1->purchase_code."</a></td>";
				}
				else{
				echo "<td>".$res1->purchase_code."</td>";	
				}

				echo "<td>".$res1->supplier_name."</td>";
				echo "<td>".$res1->gstin."</td>";
				echo "<td>".show_date($res1->purchase_date)."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".format_qty($res1->purchase_qty)."</td>";
				echo "<td>".$res1->hsn."</td>";
				echo "<td class='text-right'>".store_number_format($res1->price_per_unit)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->discount_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($taxable)."</td>";
				echo "<td class='text-right'>".$res1->tax_name."</td>";
				echo "<td class='text-right'>".store_number_format($gst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($cgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($gst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($sgst_amt)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_tax_per)."</td>";
				echo "<td class='text-right'>".store_number_format($igst_amt)."</td>";

				echo "<td class='text-right'>".store_number_format($res1->round_off)."</td>";
				echo "<td class='text-right'>".store_number_format($res1->total_cost)."</td>";
				echo "</tr>";
				$tot_price_per_unit+=$res1->price_per_unit;
				$tot_discount_amt+=$res1->discount_amt;
				$tot_tax_amt+=$res1->tax_amt;
				$tot_round_off+=$res1->round_off;
				$tot_total_cost+=$res1->total_cost;
				$tot_purchase_qty+=$res1->purchase_qty;
				$tot_taxable+=$taxable;

				$tot_cgst_amt+=$cgst_amt;
				$tot_sgst_amt+=$sgst_amt;
				$tot_igst_amt+=$igst_amt;


			}

			$total_columns_count=6;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_purchase_qty)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_price_per_unit)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_discount_amt)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_taxable)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_cgst_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_sgst_amt)."</td>
					  <td class='text-right text-bold'></td>
					  <td class='text-right text-bold'>".store_number_format($tot_igst_amt)."</td>
					  
					  <td class='text-right text-bold'>".store_number_format($tot_round_off)."</td>
					  <td class='text-right text-bold'>".store_number_format($tot_total_cost)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=20;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}//end


	public function show_return_items_report(){
		extract($_POST);
		

		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		
		$this->db->select("a.id,a.return_date,a.return_code,b.customer_name,a.store_id,a.return_status");
		$this->db->from("db_salesreturn a");
		$this->db->where("(a.return_date>='$from_date' and a.return_date<='$to_date')");
		if(!empty($warehouse_id)){
			$this->db->where("a.warehouse_id",$warehouse_id);
		}
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$this->db->join("db_customers b","b.`id`= a.`customer_id`",'left');
		$this->db->order_by("a.`return_date`,a.return_code",'desc');
		//echo $this->db->get_compiled_select();exit();
		$q1 = $this->db->get();
		if($q1->num_rows()>0){
			$tot_total_cost=0;
			
			foreach ($q1->result() as $res1) {
				$sales_id = $res1->id;

				$this->db->select(" c.total_cost,
									c.return_qty,
									d.item_name,
								");
				//Join
				$this->db->from("db_salesitemsreturn c");
				$this->db->where("c.return_id",$sales_id);
				if($item_id!=''){
					$this->db->where("c.item_id=$item_id");
				}
				$this->db->join("db_items d","d.`id`= c.`item_id`","left");
				$seg_id = $this->_get_segment_id();
				if($seg_id > 0){
					$this->db->where("d.segment_id", $seg_id);
				}
				//echo $this->db->get_compiled_select();exit();
				$q2=$this->db->get();

					if($q2->num_rows()>0){
					$i=0;
					
					
					foreach ($q2->result() as $res2) {
							echo "<tr>";
							echo "<td>".++$i."</td>";
							if(store_module() && is_admin()){
								echo "<td>".get_store_name($res1->store_id)."</td>";	
							}
							if($store_id==get_current_store_id()){
							echo "<td><a title='View Invoice' href='".base_url("sales_return/invoice/$res1->id")."'>".$res1->return_code."</a></td>";
							}
							else{
							echo "<td>".$res1->return_code."</td>";	
							}

							
							echo "<td>".show_date($res1->return_date)."</td>";
							echo "<td>".$res1->return_status."</td>";
							echo "<td>".$res1->customer_name."</td>";
							echo "<td>".$res2->item_name."</td>";
							echo "<td>".format_qty($res2->return_qty)."</td>";
							echo "<td class='text-right'>".store_number_format($res2->total_cost)."</td>";
							echo "</tr>";
							
							$tot_total_cost+=$res2->total_cost;

					}// foreach $res2
					//Print Total
					$total_columns_count=6;
					if(store_module() && is_admin()){
						$total_columns_count ++;
					}
					if(warehouse_module() && warehouse_count()>0){
						$total_columns_count ++;
					}

					
				}//num_rows $q2
				else{
					echo "No Records Found";
				}


			}//foreach $res1

			echo "<tr>
							  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
							  <td class='text-right text-bold'>".store_number_format($tot_total_cost)."</td>
							  
						  </tr>";

		}//num_rows
		else{
			$total_columns_count=8;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
	}

	public function sales_and_payments_report(){
		extract($_POST);

		$from_date = (!empty($from_date)) ? system_fromatted_date($from_date) : '';
		$to_date = (!empty($to_date)) ? system_fromatted_date($to_date) : '';

		$i=0;
              $tot_qty=0;
              $tot_sales_price=0;
              
              $tot_total_cost=0;
              $tot_payment=0;

		$seg_id = $this->_get_segment_id();
		$seg_sales_sql = ($seg_id > 0) ? " AND a.segment_id = $seg_id " : "";
		$seg_pay_sql   = ($seg_id > 0) ? " AND b.sales_id IN (SELECT id FROM db_sales WHERE segment_id = $seg_id) " : "";

              $str1= " SELECT 
	              					a.id as id,
	              					a.`sales_date` AS tr_date,
	              					'invoice' as tr_type,
	              					a.sales_code as tr_code,
	              					a.`created_time` AS created_time
              					FROM 
              						db_sales a";
  						$str1.=" WHERE 
						a.customer_id =".$customer_id . $seg_sales_sql ;
              		if(!empty($from_date) && !empty($to_date)){
              			$str1.="  and
									(sales_date>='".$from_date."' and sales_date<='".$to_date."') ";
              		}
              		$str1.=" UNION ";

              		$str1.= " SELECT 
									b.id as id, 
									b.`payment_date` AS tr_date,
									'payments' as tr_type,
									b.payment_code as tr_code,
									b.`created_time` AS created_time
								FROM 
									`db_salespayments` b";
									$str1.=" WHERE 
						b.customer_id =".$customer_id . $seg_pay_sql ;
              		if(!empty($from_date) && !empty($to_date)){
              			$str1.="  and
									(b.payment_date>='".$from_date."' and b.payment_date<='".$to_date."') ";
              		}

              		//$str1.=" ORDER BY `tr_date`,`id`,`created_time` ";
              		$str1.=" ORDER BY `tr_date`,`created_time` ";
              	//echo $str1;exit;
              $q1 = $this->db->query($str1);

        	$tot_qty = 0;
        	$tot_total_cost = 0;
        	$tot_payment=0;
        	$tot_bal=0;
        	if($q1->num_rows()>0){
        		foreach ($q1->result() as $res2){

        			$details = ($res2->tr_type ==	'invoice') ? 
        							get_sales_details($res2->id)
        							: get_sales_payment_details($res2->id);
        			
        			if($res2->tr_type=='invoice'){
        				$this->db->select("b.item_name");
	        			$this->db->from("db_salesitems a");
	        			$this->db->where("a.sales_id=",$res2->id);	
	        			$this->db->join("db_items b","b.id=a.item_id","left");
	        			//echo $this->db->get_compiled_select();
	        			$item_name = $this->db->get()->row()->item_name;	

        			}
        			else{
        				$item_name = '';
        			}
        			

        			if($res2->tr_type=='payments'){
        				if($details->payment==0){
        					continue;
        				}

        			}

        			
        			echo "<tr>";  
	                  echo "<td colspan='1' class='text-center'>".++$i."</td>";

	                  echo "<td colspan='1'>";
	                    echo show_date($res2->tr_date);
	                  echo "</td>";

	                  echo "<td colspan='1'>";
	                  $str2 = '';
	                  if($res2->tr_type!='invoice'){
	                  	$str2 = "<br><b>Bill Ref.No :<b>".get_sales_details($details->sales_id)->reference_no;
	                  }
	                    echo ($res2->tr_type=='invoice') ? $res2->tr_code : 'Receive'.$str2;
	                  echo "</td>";

	                  echo "<td colspan='1'>";
	                  	//echo $res2->tr_code;
	                  	//Show sales code for the payment
	                  	if($res2->tr_type=='payments'){
	                  		echo get_sales_details(get_sales_payment_details($res2->id)->sales_id)->sales_code;
	                  	}
		                  if(!empty(isset($details->reference_no))){
		                  	echo $details->reference_no."<br>";          
		                  }
	                  echo "</td>";

	                  echo "<td colspan='1'>";
	                  	//echo $res2->item_name;  
	                  	if($res2->tr_type=='payments')  {
	                  	  echo "Payment Type: ".$details->payment_type."<br>";
		                  if(!empty(trim($details->payment_note))){
			                  echo "<b>Note:</b><i>".nl2br($details->payment_note)."</i>";
		                  }	
	                  	}
	                  	else{
	                  		echo "<b>Item:</b><i>".$item_name."</i><br>";
	                  	}
	                  	
	                  echo "</td>";

	                  echo "<td colspan='1'>";
	                  	if($res2->tr_type=='invoice'){
	                  		$res3 = $this->db->query("select coalesce(sum(sales_qty),0) as tot_sales_qty from db_salesitems where sales_id=".$res2->id);
	                    	echo format_qty($res3->row()->tot_sales_qty) ;
	                  	}
	                  	else{
	                  		echo format_qty(0);
	                  	}
	                  echo "</td>";

	                  echo "<td class='text-right' colspan='1'>";
	                  	if($res2->tr_type=='invoice'){
	                  		echo store_number_format($details->grand_total);
	                  	}
	                  	else{
	                  		echo store_number_format(0);
	                  	}
	                    
	                  echo "</td>";

	                  echo "<td class='text-right' colspan='1'>";
	                    if($res2->tr_type=='payments'){
	                  		echo store_number_format($details->payment);
	                  	}
	                  	else{
	                  		echo store_number_format(0);
	                  	}
	                  echo "</td>";

	                  /*echo "<td  class='text-right' colspan='1'>";
	                    echo store_number_format(0);
	                  echo "</td>";*/

	                  echo "<td  class='text-right' colspan='1'>";
	                  		$tot_bal = ($res2->tr_type=='invoice') ? $details->grand_total+$tot_bal : $tot_bal-$details->payment ;
	                    echo store_number_format($tot_bal);
	                  echo "</td>";

	               
	                  echo "</tr>";
	                  if($res2->tr_type=='invoice'){
	                  	$tot_qty +=$res3->row()->tot_sales_qty;
	                  	$tot_total_cost +=$details->grand_total;
	                  }
	                  else{
	                  	$tot_payment +=$details->payment;
	                  }
                  	

        		}
        	}
        	else{
        		echo "<tr><td colspan='8'>No Records Found</td></tr>";
        	}

        	/*************************************/
        	//Total
              echo "<tr>";
              	echo "<td class='text-right' colspan='5'>";
              		echo "Total";
              	echo "</td>";
              	echo "<td>";
              		echo format_qty($tot_qty);
              	echo "</td>";
              	echo "<td class='text-right'>";
              		echo store_number_format($tot_total_cost);
              	echo "</td>";
              	echo "<td class='text-right'>";
              		echo store_number_format($tot_payment);
              	echo "</td>";
              	/*echo "<td class='text-right'>";
              		echo store_number_format($tot_total_cost-$tot_payment);
              	echo "</td>";*/
              	echo "<td class='text-right'>";
              		echo store_number_format($tot_bal);
              	echo "</td>";

              echo "</tr>";


	}

	public function show_stock_transfer_report(){
		extract($_POST);

		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		$item_id = isset($item_id) ? $item_id : "";

		$this->db->where("a.warehouse_from",$from_warehouse);
		$this->db->where("a.warehouse_to",$to_warehouse);
		
		$this->db->select("a.id,a.transfer_date,a.created_by,a.store_id,e.category_name,f.brand_name");
		$this->db->select("c.transfer_qty,d.item_name");
		$this->db->select("w1.warehouse_name as from_warehouse");
		$this->db->select("w2.warehouse_name as to_warehouse");
	    
	    
		$this->db->from("db_stocktransfer as a");
		
		
		$this->db->where("(a.transfer_date>='$from_date' and a.transfer_date<='$to_date')");
		
		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}
		$this->db->order_by("a.`transfer_date`",'desc');

		$str = "" ; 


		if($item_id!=''){
			$str = " and c.item_id=$item_id"; 
		}
		$this->db->join("db_stocktransferitems as c","c.stocktransfer_id = a.id $str","left");

		
		$this->db->join("db_items as d","d.`id`= c.`item_id`","left");
		$seg_id = $this->_get_segment_id();
		if($seg_id > 0){
			$this->db->where("d.segment_id", $seg_id);
		}

		$str = "" ; 
		if($category_id!=''){
			$str = " and e.id=$category_id"; 
		}

		$this->db->join("db_category as e","e.`id`= d.`category_id` $str","right");
			
		$str ="";

		if($brand_id!=''){
			$str = " and f.id=$brand_id"; 
		}

		$this->db->join("db_brands as f","f.`id`= d.`brand_id` $str","right");

		$this->db->join("db_warehouse as w1","w1.`id`= c.`warehouse_from`","right");
		$this->db->join("db_warehouse as w2","w2.`id`= c.`warehouse_to`","right");


		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			
			$tot_transfer_qty=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				
				echo "<td>".show_date($res1->transfer_date)."</td>";
				echo "<td>".$res1->from_warehouse."</td>";
				echo "<td>".$res1->to_warehouse."</td>";
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".$res1->category_name."</td>";
				echo "<td>".$res1->brand_name."</td>";
				echo "<td>".format_qty($res1->transfer_qty)."</td>";
				
				echo "</tr>";
				$tot_transfer_qty+=$res1->transfer_qty;
				
			}

			$total_columns_count=7;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			

			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_sales_qty)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=9;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}


	public function show_sales_summary_report(){
		extract($_POST);

		
		$from_date = system_fromatted_date($from_date);
		$to_date = system_fromatted_date($to_date);

		$item_id = isset($item_id) ? $item_id : "";
		$item_type = isset($item_type) ? $item_type : "";

		if(warehouse_module() && warehouse_count()>0 && !empty($warehouse_id)){
			$this->db->where("a.warehouse_id",$warehouse_id);
		}
		
		$this->db->select("a.id,a.store_id,e.category_name");
		$this->db->select("sum(c.sales_qty) as sales_qty,d.item_name");
	    
	    
		$this->db->from("db_sales as a");
		
		$this->db->where("a.`sales_status`= 'Final'");
		
		
		$this->db->where("(a.sales_date>='$from_date' and a.sales_date<='$to_date')");

		if(!empty($store_id)){
			$this->db->where("a.store_id",$store_id);
		}

		$this->db->group_by("c.`item_id`");

		$str = "" ; 
		if($item_id!=''){
			$str = " and c.item_id=$item_id"; 
		}
		$this->db->join("db_salesitems as c","c.sales_id = a.id $str","left");

		$this->db->join("db_items as d","d.`id`= c.`item_id`","left");

		if(!empty($item_type)){
			$this->db->where("service_bit", (($item_type=="Items") ? 0 : 1) );
		}

		$str = "" ; 
		if($category_id!=''){
			$str = " and e.id=$category_id"; 
		}

		$this->db->join("db_category as e","e.`id`= d.`category_id` $str","right");
		
		//echo $this->db->get_compiled_select();exit();
		
		$q1=$this->db->get();
		if($q1->num_rows()>0){
			$i=0;
			
			$tot_sales_qty=0;
			foreach ($q1->result() as $res1) {
				echo "<tr>";
				echo "<td>".++$i."</td>";
				if(store_module() && is_admin()){
					echo "<td>".get_store_name($res1->store_id)."</td>";	
				}
				
				echo "<td>".$res1->item_name."</td>";
				echo "<td>".$res1->category_name."</td>";
				echo "<td>".format_qty($res1->sales_qty)."</td>";
				
				echo "</tr>";
				$tot_sales_qty+=$res1->sales_qty;
				
			}

			$total_columns_count=2;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}

			echo "<tr>
					  <td class='text-right text-bold' colspan='$total_columns_count'><b>Total :</b></td>
					  <td class='text-left text-bold'>".format_qty($tot_sales_qty)."</td>
				  </tr>";
		}
		else{
			$total_columns_count=3;
			if(store_module() && is_admin()){
				$total_columns_count ++;
			}
			if(warehouse_module() && warehouse_count()>0){
				$total_columns_count ++;
			}
			echo "<tr>";
			echo "<td class='text-center text-danger' colspan='$total_columns_count'>No Records Found</td>";
			echo "</tr>";
		}
		
	    exit;
	}

	/**
	 * Fetch dropdown options for the Modern Profit & Loss Report filters.
	 */
	public function get_pl_filter_options($store_id = '') {
		if (empty($store_id)) {
			$store_id = get_current_store_id();
		}
		$store_id = (int)$store_id;

		$warehouses = $this->db
			->select('id, warehouse_name')
			->from('db_warehouse')
			->where('status', 1)
			->where('store_id', $store_id)
			->order_by('warehouse_name', 'ASC')
			->get()->result();

		$categories = $this->db
			->select('id, category_name')
			->from('db_category')
			->where('status', 1)
			->where('store_id', $store_id)
			->order_by('category_name', 'ASC')
			->get()->result();

		$brands = $this->db
			->select('id, brand_name')
			->from('db_brands')
			->where('status', 1)
			->where('store_id', $store_id)
			->order_by('brand_name', 'ASC')
			->get()->result();

		$customers = $this->db
			->select('id, customer_name, mobile')
			->from('db_customers')
			->where('status', 1)
			->where('store_id', $store_id)
			->order_by('customer_name', 'ASC')
			->get()->result();

		$users = $this->db
			->distinct()
			->select('created_by')
			->from('db_sales')
			->where('store_id', $store_id)
			->where("created_by IS NOT NULL AND created_by != ''", NULL, FALSE)
			->order_by('created_by', 'ASC')
			->get()->result();

		$payment_types = $this->db
			->distinct()
			->select('payment_type')
			->from('db_salespayments')
			->where('store_id', $store_id)
			->where("payment_type IS NOT NULL AND payment_type != ''", NULL, FALSE)
			->order_by('payment_type', 'ASC')
			->get()->result();

		return array(
			'warehouses'    => $warehouses,
			'categories'    => $categories,
			'brands'        => $brands,
			'customers'     => $customers,
			'users'         => $users,
			'payment_types' => $payment_types,
		);
	}

	/**
	 * Format currency matching the active store's currency symbol & placement.
	 * Decodes HTML entities (e.g. &#2547; -> ৳) so JSON/JS/Charts/Excel show the real symbol.
	 */
	private function _pl_format_currency($amount) {
		$val = (float)$amount;
		$is_neg = ($val < 0);
		$formatted = store_number_format(abs($val), true);
		$raw_currency = trim((string)$this->session->userdata('currency'));
		$currency = html_entity_decode($raw_currency, ENT_QUOTES, 'UTF-8');
		$placement = $this->session->userdata('currency_placement');
		$sign = $is_neg ? '-' : '';
		if ($currency === '') {
			return $sign . $formatted;
		}
		if ($placement === 'Left') {
			return $sign . $currency . ' ' . $formatted;
		}
		return $sign . $formatted . ' ' . $currency;
	}

	/**
	 * Modern multi-filter Profit & Loss analytics endpoint.
	 */
	public function get_modern_profit_loss() {
		$store_id       = $this->input->post('store_id');
		$from_date_raw  = trim((string)$this->input->post('from_date'));
		$to_date_raw    = trim((string)$this->input->post('to_date'));
		$all_time       = ($this->input->post('all_time') === '1');
		$warehouse_id   = (int)$this->input->post('warehouse_id');
		$category_id    = (int)$this->input->post('category_id');
		$brand_id       = (int)$this->input->post('brand_id');
		$customer_id    = (int)$this->input->post('customer_id');
		$created_by     = trim((string)$this->input->post('created_by'));
		$payment_status = trim((string)$this->input->post('payment_status'));
		$profit_filter  = trim((string)$this->input->post('profit_filter')); // '', 'profit', 'loss'
		$payment_type   = trim((string)$this->input->post('payment_type')); // 'CASH', 'BANK', 'CHEQUE', etc.

		if (store_module() && is_admin()) {
			$store_id = !empty($store_id) ? (int)$store_id : 0;
		} else {
			$store_id = (int)get_current_store_id();
		}

		$from_date = '';
		$to_date   = '';
		if (!$all_time && $from_date_raw !== '' && $to_date_raw !== '') {
			$from_date = system_fromatted_date($from_date_raw);
			$to_date   = system_fromatted_date($to_date_raw);
		}

		// SQL expression matching original_cost() for COGS (with fallback to db_items.purchase_price if 0)
		$unit_cogs_expr = "CASE WHEN si.tax_type = 'Exclusive' OR si.tax_type IS NULL OR si.tax_type = '' "
			. "THEN COALESCE(NULLIF(si.purchase_price, 0), i.purchase_price, 0) "
			. "ELSE COALESCE(NULLIF(si.purchase_price, 0), i.purchase_price, 0) * 100 / (100 + COALESCE(t.tax, 0)) END";

		$ret_unit_cogs_expr = "CASE WHEN sri.tax_type = 'Exclusive' OR sri.tax_type IS NULL OR sri.tax_type = '' "
			. "THEN COALESCE(NULLIF(sri.purchase_price, 0), i.purchase_price, 0) "
			. "ELSE COALESCE(NULLIF(sri.purchase_price, 0), i.purchase_price, 0) * 100 / (100 + COALESCE(t.tax, 0)) END";

		$has_item_filter = ($category_id > 0 || $brand_id > 0);
		$has_any_narrow_filter = ($warehouse_id > 0 || $category_id > 0 || $brand_id > 0 || $customer_id > 0 || $created_by !== '' || $payment_status !== '' || $profit_filter !== '' || $payment_type !== '');

		$seg_id = $this->_get_segment_id();
		// Build reusable WHERE clause + bindings for sales items queries
		$s_where = array("s.sales_status = 'Final'");
		$s_bind  = array();
		if ($seg_id > 0) {
			$s_where[] = "COALESCE(i.segment_id, s.segment_id) = ?";
			$s_bind[]  = $seg_id;
		}

		if ($store_id > 0) {
			$s_where[] = "s.store_id = ?";
			$s_bind[]  = $store_id;
		}
		if ($from_date !== '' && $to_date !== '') {
			$s_where[] = "s.sales_date >= ? AND s.sales_date <= ?";
			$s_bind[]  = $from_date;
			$s_bind[]  = $to_date;
		}
		if ($warehouse_id > 0) {
			$s_where[] = "s.warehouse_id = ?";
			$s_bind[]  = $warehouse_id;
		}
		if ($customer_id > 0) {
			$s_where[] = "s.customer_id = ?";
			$s_bind[]  = $customer_id;
		}
		if ($created_by !== '') {
			$s_where[] = "s.created_by = ?";
			$s_bind[]  = $created_by;
		}
		if ($payment_status !== '') {
			$s_where[] = "s.payment_status = ?";
			$s_bind[]  = $payment_status;
		}
		if ($payment_type !== '') {
			$s_where[] = "s.id IN (SELECT DISTINCT sales_id FROM db_salespayments WHERE payment_type = ?)";
			$s_bind[]  = $payment_type;
		}
		if ($category_id > 0) {
			$s_where[] = "i.category_id = ?";
			$s_bind[]  = $category_id;
		}
		if ($brand_id > 0) {
			$s_where[] = "i.brand_id = ?";
			$s_bind[]  = $brand_id;
		}
		if ($profit_filter === 'profit') {
			$s_where[] = "(si.total_cost - (si.sales_qty * ($unit_cogs_expr))) > 0";
		} elseif ($profit_filter === 'loss') {
			$s_where[] = "(si.total_cost - (si.sales_qty * ($unit_cogs_expr))) < 0";
		}
		$s_where_sql = implode(' AND ', $s_where);

		// 1. Sales Summary (from salesitems joined with sales & items)
		$sql_sales_sum = "
			SELECT
				COUNT(DISTINCT s.id) AS invoice_count,
				COALESCE(SUM(si.sales_qty), 0) AS total_qty,
				COALESCE(SUM(si.total_cost), 0) AS total_sales,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS total_cogs,
				COALESCE(SUM(si.tax_amt), 0) AS sales_tax_amt,
				COALESCE(SUM(si.discount_amt), 0) AS item_discount_amt,
				SUM(CASE WHEN COALESCE(NULLIF(si.purchase_price, 0), i.purchase_price, 0) = 0 THEN 1 ELSE 0 END) AS zero_cost_rows
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
		";
		$sales_sum = $this->db->query($sql_sales_sum, $s_bind)->row();

		// Invoice-level payment & discount summary (distinct matching invoices)
		$sql_inv_pay = "
			SELECT
				COALESCE(SUM(inv.grand_total), 0) AS grand_total,
				COALESCE(SUM(inv.paid_amount), 0) AS paid_amount,
				COALESCE(SUM(inv.grand_total - inv.paid_amount), 0) AS due_amount,
				COALESCE(SUM(inv.tot_discount_to_all_amt + COALESCE(inv.coupon_amt, 0)), 0) AS inv_discount_amt
			FROM (
				SELECT DISTINCT s.id, s.grand_total, s.paid_amount, s.tot_discount_to_all_amt, s.coupon_amt
				FROM db_sales s
				INNER JOIN db_salesitems si ON si.sales_id = s.id
				LEFT JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE $s_where_sql
			) inv
		";
		$inv_pay = $this->db->query($sql_inv_pay, $s_bind)->row();

		// 2. Sales Returns Summary (respecting same filters)
		$r_where = array("1=1");
		$r_bind  = array();
		if ($store_id > 0) {
			$r_where[] = "sr.store_id = ?";
			$r_bind[]  = $store_id;
		}
		if ($from_date !== '' && $to_date !== '') {
			$r_where[] = "sr.return_date >= ? AND sr.return_date <= ?";
			$r_bind[]  = $from_date;
			$r_bind[]  = $to_date;
		}
		if ($warehouse_id > 0) {
			$r_where[] = "sr.warehouse_id = ?";
			$r_bind[]  = $warehouse_id;
		}
		if ($customer_id > 0) {
			$r_where[] = "sr.customer_id = ?";
			$r_bind[]  = $customer_id;
		}
		if ($created_by !== '') {
			$r_where[] = "sr.created_by = ?";
			$r_bind[]  = $created_by;
		}
		if ($payment_status !== '') {
			$r_where[] = "sr.payment_status = ?";
			$r_bind[]  = $payment_status;
		}
		if ($category_id > 0) {
			$r_where[] = "i.category_id = ?";
			$r_bind[]  = $category_id;
		}
		if ($brand_id > 0) {
			$r_where[] = "i.brand_id = ?";
			$r_bind[]  = $brand_id;
		}
		if ($seg_id > 0) {
			$r_where[] = "i.segment_id = ?";
			$r_bind[]  = $seg_id;
		}
		$r_where_sql = implode(' AND ', $r_where);

		$sql_ret_sum = "
			SELECT
				COUNT(DISTINCT sr.id) AS return_count,
				COALESCE(SUM(sri.total_cost), 0) AS return_sales,
				COALESCE(SUM(sri.return_qty * ($ret_unit_cogs_expr)), 0) AS return_cogs,
				COALESCE(SUM(sri.tax_amt), 0) AS return_tax_amt
			FROM db_salesitemsreturn sri
			INNER JOIN db_salesreturn sr ON sr.id = sri.return_id
			LEFT JOIN db_items i ON i.id = sri.item_id
			LEFT JOIN db_tax t ON t.id = sri.tax_id
			WHERE $r_where_sql
		";
		$ret_sum = $this->db->query($sql_ret_sum, $r_bind)->row();

		// 3. Expenses Summary + Category Breakdown
		$e_where = array("1=1");
		$e_bind  = array();
		if ($store_id > 0) {
			$e_where[] = "e.store_id = ?";
			$e_bind[]  = $store_id;
		}
		if ($from_date !== '' && $to_date !== '') {
			$e_where[] = "e.expense_date >= ? AND e.expense_date <= ?";
			$e_bind[]  = $from_date;
			$e_bind[]  = $to_date;
		}
		if ($created_by !== '') {
			$e_where[] = "e.created_by = ?";
			$e_bind[]  = $created_by;
		}
		$e_where_sql = implode(' AND ', $e_where);

		$exp_sum = $this->db->query("
			SELECT COUNT(*) AS expense_count, COALESCE(SUM(e.expense_amt), 0) AS total_expense
			FROM db_expense e
			WHERE $e_where_sql
		", $e_bind)->row();

		$exp_cats = $this->db->query("
			SELECT COALESCE(ec.category_name, 'Uncategorized') AS category_name,
				   COUNT(e.id) AS cnt,
				   COALESCE(SUM(e.expense_amt), 0) AS amount
			FROM db_expense e
			LEFT JOIN db_expense_category ec ON ec.id = e.category_id
			WHERE $e_where_sql
			GROUP BY e.category_id, ec.category_name
			ORDER BY amount DESC
			LIMIT 8
		", $e_bind)->result();

		// 4. Purchase Summary (for KPI info boxes)
		$p_where = array("p.purchase_status = 'Received'");
		$p_bind  = array();
		if ($store_id > 0) {
			$p_where[] = "p.store_id = ?";
			$p_bind[]  = $store_id;
		}
		if ($from_date !== '' && $to_date !== '') {
			$p_where[] = "p.purchase_date >= ? AND p.purchase_date <= ?";
			$p_bind[]  = $from_date;
			$p_bind[]  = $to_date;
		}
		if ($warehouse_id > 0) {
			$p_where[] = "p.warehouse_id = ?";
			$p_bind[]  = $warehouse_id;
		}
		if ($seg_id > 0) {
			$p_where[] = "p.segment_id = ?";
			$p_bind[]  = $seg_id;
		}
		$p_where_sql = implode(' AND ', $p_where);

		$pur_sum = $this->db->query("
			SELECT
				COUNT(*) AS purchase_count,
				COALESCE(SUM(p.grand_total), 0) AS purchase_total,
				COALESCE(SUM(p.paid_amount), 0) AS purchase_paid,
				COALESCE(SUM(p.grand_total - p.paid_amount), 0) AS purchase_due
			FROM db_purchase p
			WHERE $p_where_sql
		", $p_bind)->row();

		// Core P&L Accounting Calculations (aligned with existing get_profit_loss_report)
		$total_sales        = (float)$sales_sum->total_sales;
		$total_cogs         = (float)$sales_sum->total_cogs;
		$sales_tax_amt      = (float)$sales_sum->sales_tax_amt;
		$net_sales_profit   = $total_sales - $total_cogs;

		$return_sales       = (float)$ret_sum->return_sales;
		$return_cogs        = (float)$ret_sum->return_cogs;
		$return_tax_amt     = (float)$ret_sum->return_tax_amt;
		$net_return_profit  = $return_sales - $return_cogs;

		$gross_profit       = $net_sales_profit - $net_return_profit;
		$net_tax            = $sales_tax_amt - $return_tax_amt;
		$total_expense      = (float)$exp_sum->total_expense;
		$net_profit         = ($gross_profit - $net_tax) - $total_expense;

		$net_revenue        = $total_sales - $return_sales;
		$gross_margin_pct   = ($net_revenue > 0) ? round(($gross_profit / $net_revenue) * 100, 2) : 0;
		$net_margin_pct     = ($net_revenue > 0) ? round(($net_profit / $net_revenue) * 100, 2) : 0;
		$total_discount     = (float)$sales_sum->item_discount_amt + (float)$inv_pay->inv_discount_amt;

		// 5. Trend Chart (Daily if range <= 35 days, Monthly otherwise)
		$use_daily = false;
		if ($from_date !== '' && $to_date !== '') {
			$days_diff = (strtotime($to_date) - strtotime($from_date)) / 86400;
			if ($days_diff <= 35) {
				$use_daily = true;
			}
		}

		if ($use_daily) {
			$grp_expr   = "DATE_FORMAT(s.sales_date, '%Y-%m-%d')";
			$lbl_expr   = "DATE_FORMAT(s.sales_date, '%d %b')";
			$e_grp_expr = "DATE_FORMAT(e.expense_date, '%Y-%m-%d')";
		} else {
			$grp_expr   = "DATE_FORMAT(s.sales_date, '%Y-%m')";
			$lbl_expr   = "DATE_FORMAT(s.sales_date, '%b %Y')";
			$e_grp_expr = "DATE_FORMAT(e.expense_date, '%Y-%m')";
		}

		$trend_sales_rows = $this->db->query("
			SELECT
				$grp_expr AS period_key,
				$lbl_expr AS period_label,
				COALESCE(SUM(si.total_cost), 0) AS sales,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY period_key, period_label
			ORDER BY period_key ASC
		", $s_bind)->result();

		$trend_exp_rows = $this->db->query("
			SELECT
				$e_grp_expr AS period_key,
				COALESCE(SUM(e.expense_amt), 0) AS expense
			FROM db_expense e
			WHERE $e_where_sql
			GROUP BY period_key
			ORDER BY period_key ASC
		", $e_bind)->result();

		$exp_map = array();
		foreach ($trend_exp_rows as $er) {
			$exp_map[$er->period_key] = round((float)$er->expense, 2);
		}

		$trend_labels  = array();
		$trend_sales   = array();
		$trend_cogs    = array();
		$trend_profit  = array();
		$trend_expense = array();

		foreach ($trend_sales_rows as $tr) {
			$s_v = round((float)$tr->sales, 2);
			$c_v = round((float)$tr->cogs, 2);
			$p_v = round($s_v - $c_v, 2);
			$e_v = isset($exp_map[$tr->period_key]) ? $exp_map[$tr->period_key] : 0;

			$trend_labels[]  = $tr->period_label;
			$trend_sales[]   = $s_v;
			$trend_cogs[]    = $c_v;
			$trend_profit[]  = $p_v;
			$trend_expense[] = $e_v;
		}

		// 6. Item-Wise Profit Breakdown (Top 500 by Sales Value)
		$by_item_rows = $this->db->query("
			SELECT
				si.item_id,
				COALESCE(i.item_code, '') AS item_code,
				COALESCE(i.item_name, 'Deleted Item') AS item_name,
				COALESCE(c.category_name, 'Uncategorized') AS category_name,
				COALESCE(b.brand_name, '-') AS brand_name,
				COALESCE(SUM(si.sales_qty), 0) AS sold_qty,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_category c ON c.id = i.category_id
			LEFT JOIN db_brands b ON b.id = i.brand_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY si.item_id, i.item_code, i.item_name, c.category_name, b.brand_name
			ORDER BY sales_total DESC
			LIMIT 500
		", $s_bind)->result();

		$by_item = array();
		foreach ($by_item_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$by_item[] = array(
				'item_code'     => $r->item_code,
				'item_name'     => $r->item_name,
				'category_name' => $r->category_name,
				'brand_name'    => $r->brand_name,
				'sold_qty'      => (float)$r->sold_qty,
				'sold_qty_fmt'  => format_qty($r->sold_qty),
				'sales_total'   => round($sal, 2),
				'sales_fmt'     => $this->_pl_format_currency($sal),
				'cogs'          => round($cog, 2),
				'cogs_fmt'      => $this->_pl_format_currency($cog),
				'gross_profit'  => round($gp, 2),
				'profit_fmt'    => $this->_pl_format_currency($gp),
				'margin_pct'    => $pct,
			);
		}

		// 7. Invoice-Wise Profit Breakdown (Latest 500 matching invoices)
		$by_invoice_rows = $this->db->query("
			SELECT
				s.id AS sales_id,
				s.sales_code,
				s.sales_date,
				COALESCE(cu.customer_name, 'Walk-in Customer') AS customer_name,
				COALESCE(NULLIF(s.created_by, ''), '-') AS created_by,
				COALESCE(NULLIF(s.payment_status, ''), 'Unpaid') AS payment_status,
				COALESCE(s.grand_total, 0) AS grand_total,
				COALESCE(s.paid_amount, 0) AS paid_amount,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs,
				COALESCE(SUM(si.discount_amt), 0) + COALESCE(s.tot_discount_to_all_amt, 0) AS discount_amt
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_customers cu ON cu.id = s.customer_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY s.id, s.sales_code, s.sales_date, cu.customer_name, s.created_by, s.payment_status, s.grand_total, s.paid_amount, s.tot_discount_to_all_amt
			ORDER BY s.sales_date DESC, s.id DESC
			LIMIT 500
		", $s_bind)->result();

		$by_invoice = array();
		foreach ($by_invoice_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$due = max(0, (float)$r->grand_total - (float)$r->paid_amount);
			$by_invoice[] = array(
				'sales_id'       => (int)$r->sales_id,
				'sales_code'     => $r->sales_code,
				'sales_date'     => show_date($r->sales_date),
				'customer_name'  => $r->customer_name,
				'created_by'     => $r->created_by,
				'payment_status' => $r->payment_status,
				'sales_total'    => round($sal, 2),
				'sales_fmt'      => $this->_pl_format_currency($sal),
				'cogs'           => round($cog, 2),
				'cogs_fmt'       => $this->_pl_format_currency($cog),
				'discount_amt'   => round((float)$r->discount_amt, 2),
				'discount_fmt'   => $this->_pl_format_currency($r->discount_amt),
				'gross_profit'   => round($gp, 2),
				'profit_fmt'     => $this->_pl_format_currency($gp),
				'margin_pct'     => $pct,
				'paid_fmt'       => $this->_pl_format_currency($r->paid_amount),
				'due_fmt'        => $this->_pl_format_currency($due),
			);
		}

		// 8. Category-Wise Breakdown
		$by_cat_rows = $this->db->query("
			SELECT
				COALESCE(c.category_name, 'Uncategorized') AS category_name,
				COUNT(DISTINCT si.item_id) AS item_count,
				COALESCE(SUM(si.sales_qty), 0) AS sold_qty,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_category c ON c.id = i.category_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY i.category_id, c.category_name
			ORDER BY sales_total DESC
		", $s_bind)->result();

		$by_category   = array();
		$cat_labels    = array();
		$cat_sales     = array();
		$cat_profits   = array();
		$cat_idx       = 0;
		foreach ($by_cat_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$by_category[] = array(
				'category_name' => $r->category_name,
				'item_count'    => (int)$r->item_count,
				'sold_qty'      => (float)$r->sold_qty,
				'sold_qty_fmt'  => format_qty($r->sold_qty),
				'sales_total'   => round($sal, 2),
				'sales_fmt'     => $this->_pl_format_currency($sal),
				'cogs'          => round($cog, 2),
				'cogs_fmt'      => $this->_pl_format_currency($cog),
				'gross_profit'  => round($gp, 2),
				'profit_fmt'    => $this->_pl_format_currency($gp),
				'margin_pct'    => $pct,
			);
			if ($cat_idx < 8 && $sal > 0) {
				$cat_labels[]  = $r->category_name;
				$cat_sales[]   = round($sal, 2);
				$cat_profits[] = round($gp, 2);
				$cat_idx++;
			}
		}

		// 9. Brand-Wise Breakdown
		$by_brand_rows = $this->db->query("
			SELECT
				COALESCE(b.brand_name, 'Unbranded') AS brand_name,
				COUNT(DISTINCT si.item_id) AS item_count,
				COALESCE(SUM(si.sales_qty), 0) AS sold_qty,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_brands b ON b.id = i.brand_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY i.brand_id, b.brand_name
			ORDER BY sales_total DESC
		", $s_bind)->result();

		$by_brand = array();
		foreach ($by_brand_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$by_brand[] = array(
				'brand_name'   => $r->brand_name,
				'item_count'   => (int)$r->item_count,
				'sold_qty'     => (float)$r->sold_qty,
				'sold_qty_fmt' => format_qty($r->sold_qty),
				'sales_total'  => round($sal, 2),
				'sales_fmt'    => $this->_pl_format_currency($sal),
				'cogs'         => round($cog, 2),
				'cogs_fmt'     => $this->_pl_format_currency($cog),
				'gross_profit' => round($gp, 2),
				'profit_fmt'   => $this->_pl_format_currency($gp),
				'margin_pct'   => $pct,
			);
		}

		// 10. Customer-Wise Breakdown (Top 300 by Sales) with Payment Method Split
		$by_cust_rows = $this->db->query("
			SELECT
				s.customer_id,
				COALESCE(cu.customer_name, 'Walk-in Customer') AS customer_name,
				COALESCE(cu.mobile, '-') AS mobile,
				COUNT(DISTINCT s.id) AS invoice_count,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_customers cu ON cu.id = s.customer_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY s.customer_id, cu.customer_name, cu.mobile
			ORDER BY sales_total DESC
			LIMIT 300
		", $s_bind)->result();

		// Customer payment method breakdown map (cash, bank, cheque, etc.)
		$cust_pay_map = array();
		$cust_pays = $this->db->query("
			SELECT
				s.customer_id,
				COALESCE(SUM(CASE WHEN UPPER(sp.payment_type) = 'CASH' THEN sp.payment ELSE 0 END), 0) AS cash_paid,
				COALESCE(SUM(CASE WHEN UPPER(sp.payment_type) = 'BANK' THEN sp.payment ELSE 0 END), 0) AS bank_paid,
				COALESCE(SUM(CASE WHEN UPPER(sp.payment_type) = 'CHEQUE' THEN sp.payment ELSE 0 END), 0) AS cheque_paid,
				COALESCE(SUM(sp.payment), 0) AS total_paid
			FROM db_salespayments sp
			INNER JOIN db_sales s ON s.id = sp.sales_id
			WHERE s.id IN (
				SELECT DISTINCT s.id
				FROM db_sales s
				INNER JOIN db_salesitems si ON si.sales_id = s.id
				LEFT JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE $s_where_sql
			)
			GROUP BY s.customer_id
		", $s_bind)->result();
		foreach ($cust_pays as $cp) {
			$cust_pay_map[$cp->customer_id] = $cp;
		}

		$by_customer = array();
		foreach ($by_cust_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$cid = $r->customer_id;
			$c_cash = isset($cust_pay_map[$cid]) ? (float)$cust_pay_map[$cid]->cash_paid : 0;
			$c_bank = isset($cust_pay_map[$cid]) ? (float)$cust_pay_map[$cid]->bank_paid : 0;
			$c_cheque = isset($cust_pay_map[$cid]) ? (float)$cust_pay_map[$cid]->cheque_paid : 0;
			$c_paid = isset($cust_pay_map[$cid]) ? (float)$cust_pay_map[$cid]->total_paid : 0;
			$c_due = max(0, $sal - $c_paid);

			$by_customer[] = array(
				'customer_id'   => (int)$r->customer_id,
				'customer_name' => $r->customer_name,
				'mobile'        => $r->mobile,
				'invoice_count' => (int)$r->invoice_count,
				'sales_total'   => round($sal, 2),
				'sales_fmt'     => $this->_pl_format_currency($sal),
				'cogs'          => round($cog, 2),
				'cogs_fmt'      => $this->_pl_format_currency($cog),
				'gross_profit'  => round($gp, 2),
				'profit_fmt'    => $this->_pl_format_currency($gp),
				'margin_pct'    => $pct,
				'cash_paid'     => round($c_cash, 2),
				'cash_paid_fmt' => $this->_pl_format_currency($c_cash),
				'bank_paid'     => round($c_bank, 2),
				'bank_paid_fmt' => $this->_pl_format_currency($c_bank),
				'cheque_paid'   => round($c_cheque, 2),
				'cheque_paid_fmt' => $this->_pl_format_currency($c_cheque),
				'paid_total'    => round($c_paid, 2),
				'paid_fmt'      => $this->_pl_format_currency($c_paid),
				'due_amount'    => round($c_due, 2),
				'due_fmt'       => $this->_pl_format_currency($c_due),
			);
		}

		// 11. Salesman / User-Wise Breakdown
		$by_user_rows = $this->db->query("
			SELECT
				COALESCE(NULLIF(s.created_by, ''), 'Unknown') AS username,
				COUNT(DISTINCT s.id) AS invoice_count,
				COALESCE(SUM(si.sales_qty), 0) AS sold_qty,
				COALESCE(SUM(si.total_cost), 0) AS sales_total,
				COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			LEFT JOIN db_tax t ON t.id = si.tax_id
			WHERE $s_where_sql
			GROUP BY username
			ORDER BY sales_total DESC
		", $s_bind)->result();

		$by_user = array();
		foreach ($by_user_rows as $r) {
			$sal = (float)$r->sales_total;
			$cog = (float)$r->cogs;
			$gp  = $sal - $cog;
			$pct = ($sal > 0) ? round(($gp / $sal) * 100, 2) : 0;
			$by_user[] = array(
				'username'      => $r->username,
				'invoice_count' => (int)$r->invoice_count,
				'sold_qty_fmt'  => format_qty($r->sold_qty),
				'sales_total'   => round($sal, 2),
				'sales_fmt'     => $this->_pl_format_currency($sal),
				'cogs'          => round($cog, 2),
				'cogs_fmt'      => $this->_pl_format_currency($cog),
				'gross_profit'  => round($gp, 2),
				'profit_fmt'    => $this->_pl_format_currency($gp),
				'margin_pct'    => $pct,
			);
		}

		$exp_chart_labels = array();
		$exp_chart_values = array();
		foreach ($exp_cats as $ec) {
			$exp_chart_labels[] = $ec->category_name;
			$exp_chart_values[] = round((float)$ec->amount, 2);
		}

		// 12. Trend Margin % & Best Performing Period
		$trend_margin_pct = array();
		$best_period = array('label' => '-', 'sales_fmt' => $this->_pl_format_currency(0), 'profit_fmt' => $this->_pl_format_currency(0), 'sales' => -1);
		for ($ti = 0; $ti < count($trend_labels); $ti++) {
			$ts = $trend_sales[$ti];
			$tp = $trend_profit[$ti];
			$trend_margin_pct[] = ($ts > 0) ? round(($tp / $ts) * 100, 2) : 0;
			if ($ts > $best_period['sales']) {
				$best_period = array(
					'label'      => $trend_labels[$ti],
					'sales'      => $ts,
					'sales_fmt'  => $this->_pl_format_currency($ts),
					'profit_fmt' => $this->_pl_format_currency($tp),
				);
			}
		}

		// 13. Payment Status Breakdown (for Cashflow / Collection Doughnut)
		$pay_rows = $this->db->query("
			SELECT
				COALESCE(NULLIF(inv.payment_status, ''), 'Unpaid') AS status_lbl,
				COUNT(*) AS inv_cnt,
				COALESCE(SUM(inv.grand_total), 0) AS total_amt
			FROM (
				SELECT DISTINCT s.id, s.payment_status, s.grand_total
				FROM db_sales s
				INNER JOIN db_salesitems si ON si.sales_id = s.id
				LEFT JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE $s_where_sql
			) inv
			GROUP BY status_lbl
			ORDER BY total_amt DESC
		", $s_bind)->result();

		$pay_labels  = array();
		$pay_amounts = array();
		$pay_counts  = array();
		foreach ($pay_rows as $pr) {
			$pay_labels[]  = $pr->status_lbl . ' (' . (int)$pr->inv_cnt . ')';
			$pay_amounts[] = round((float)$pr->total_amt, 2);
			$pay_counts[]  = (int)$pr->inv_cnt;
		}

		// 14. Smart Insights: Profitable vs Loss Invoices, Top 5 Winners, Top 5 Loss Items, Loss & Low-Margin Alerts
		$profitable_invoices = 0;
		$loss_invoices = 0;
		foreach ($by_invoice as $inv) {
			if ($inv['gross_profit'] >= 0) {
				$profitable_invoices++;
			} else {
				$loss_invoices++;
			}
		}

		$sorted_by_profit_desc = $by_item;
		usort($sorted_by_profit_desc, function($a, $b) {
			if ($a['gross_profit'] == $b['gross_profit']) return 0;
			return ($a['gross_profit'] < $b['gross_profit']) ? 1 : -1;
		});

		$top_profitable_items = array();
		foreach ($sorted_by_profit_desc as $it) {
			if ($it['gross_profit'] > 0 && count($top_profitable_items) < 5) {
				$top_profitable_items[] = $it;
			}
		}

		$sorted_by_profit_asc = $by_item;
		usort($sorted_by_profit_asc, function($a, $b) {
			if ($a['gross_profit'] == $b['gross_profit']) return 0;
			return ($a['gross_profit'] > $b['gross_profit']) ? 1 : -1;
		});

		$top_loss_items = array();
		$loss_alerts = array();
		$loss_items_count = 0;
		$low_margin_items_count = 0;
		$total_loss_leakage = 0;

		foreach ($sorted_by_profit_asc as $it) {
			if ($it['gross_profit'] < 0) {
				$loss_items_count++;
				$total_loss_leakage += abs($it['gross_profit']);
				if (count($top_loss_items) < 5) {
					$top_loss_items[] = $it;
				}
				$it['alert_type'] = 'Loss (Below Cost)';
				$it['alert_level'] = 'danger';
				$loss_alerts[] = $it;
			} elseif ($it['sales_total'] > 0 && $it['margin_pct'] < 5) {
				$low_margin_items_count++;
				$it['alert_type'] = 'Low Margin (< 5%)';
				$it['alert_level'] = 'warning';
				$loss_alerts[] = $it;
			}
		}

		$inv_cnt = (int)$sales_sum->invoice_count;
		$avg_order_value = ($inv_cnt > 0) ? ($total_sales / $inv_cnt) : 0;
		$avg_profit_per_inv = ($inv_cnt > 0) ? ($gross_profit / $inv_cnt) : 0;
		$inv_grand_total = (float)$inv_pay->grand_total;
		$collection_rate_pct = ($inv_grand_total > 0) ? min(100, round(((float)$inv_pay->paid_amount / $inv_grand_total) * 100, 1)) : 0;
		$cogs_ratio_pct = ($total_sales > 0) ? round(($total_cogs / $total_sales) * 100, 1) : 0;

		// Top performers
		$top_item = !empty($top_profitable_items) ? array(
			'name'       => $top_profitable_items[0]['item_name'],
			'profit_fmt' => $top_profitable_items[0]['profit_fmt'],
			'margin_pct' => $top_profitable_items[0]['margin_pct'],
		) : array('name' => '-', 'profit_fmt' => $this->_pl_format_currency(0), 'margin_pct' => 0);

		$top_customer = !empty($by_customer) ? array(
			'name'       => $by_customer[0]['customer_name'],
			'sales_fmt'  => $by_customer[0]['sales_fmt'],
			'profit_fmt' => $by_customer[0]['profit_fmt'],
		) : array('name' => '-', 'sales_fmt' => $this->_pl_format_currency(0), 'profit_fmt' => $this->_pl_format_currency(0));

		$top_salesman = !empty($by_user) ? array(
			'name'          => $by_user[0]['username'],
			'sales_fmt'     => $by_user[0]['sales_fmt'],
			'invoice_count' => $by_user[0]['invoice_count'],
		) : array('name' => '-', 'sales_fmt' => $this->_pl_format_currency(0), 'invoice_count' => 0);

		// 15. Previous Equivalent Period Comparison (when not All Time)
		$comparison = array(
			'enabled'                 => false,
			'prev_label'              => '',
			'sales_change_pct'        => null,
			'gross_profit_change_pct' => null,
			'expense_change_pct'      => null,
			'net_profit_change_pct'   => null,
		);

		if (!$all_time && $from_date !== '' && $to_date !== '') {
			$ts_from = strtotime($from_date);
			$ts_to   = strtotime($to_date);
			if ($ts_from && $ts_to && $ts_to >= $ts_from) {
				$span_days  = (int)round(($ts_to - $ts_from) / 86400) + 1;
				$prev_to    = date('Y-m-d', strtotime($from_date . ' -1 day'));
				$prev_from  = date('Y-m-d', strtotime($prev_to . ' -' . ($span_days - 1) . ' days'));

				$ps_where = array("s.sales_status = 'Final'", "s.sales_date >= ? AND s.sales_date <= ?");
				$ps_bind  = array($prev_from, $prev_to);
				if ($store_id > 0) { $ps_where[] = "s.store_id = ?"; $ps_bind[] = $store_id; }
				if ($warehouse_id > 0) { $ps_where[] = "s.warehouse_id = ?"; $ps_bind[] = $warehouse_id; }
				if ($customer_id > 0) { $ps_where[] = "s.customer_id = ?"; $ps_bind[] = $customer_id; }
				if ($created_by !== '') { $ps_where[] = "s.created_by = ?"; $ps_bind[] = $created_by; }
				if ($payment_status !== '') { $ps_where[] = "s.payment_status = ?"; $ps_bind[] = $payment_status; }
				if ($category_id > 0) { $ps_where[] = "i.category_id = ?"; $ps_bind[] = $category_id; }
				if ($brand_id > 0) { $ps_where[] = "i.brand_id = ?"; $ps_bind[] = $brand_id; }
				$ps_where_sql = implode(' AND ', $ps_where);

				$prev_sales = $this->db->query("
					SELECT
						COALESCE(SUM(si.total_cost), 0) AS total_sales,
						COALESCE(SUM(si.sales_qty * ($unit_cogs_expr)), 0) AS total_cogs,
						COALESCE(SUM(si.tax_amt), 0) AS sales_tax_amt
					FROM db_salesitems si
					INNER JOIN db_sales s ON s.id = si.sales_id
					LEFT JOIN db_items i ON i.id = si.item_id
					LEFT JOIN db_tax t ON t.id = si.tax_id
					WHERE $ps_where_sql
				", $ps_bind)->row();

				$pe_where = array("e.expense_date >= ? AND e.expense_date <= ?");
				$pe_bind  = array($prev_from, $prev_to);
				if ($store_id > 0) { $pe_where[] = "e.store_id = ?"; $pe_bind[] = $store_id; }
				if ($created_by !== '') { $pe_where[] = "e.created_by = ?"; $pe_bind[] = $created_by; }
				$prev_exp = $this->db->query("SELECT COALESCE(SUM(e.expense_amt), 0) AS total_expense FROM db_expense e WHERE " . implode(' AND ', $pe_where), $pe_bind)->row();

				$p_sal = (float)$prev_sales->total_sales;
				$p_gp  = $p_sal - (float)$prev_sales->total_cogs;
				$p_exp = (float)$prev_exp->total_expense;
				$p_np  = ($p_gp - (float)$prev_sales->sales_tax_amt) - $p_exp;

				$calc_delta = function($curr, $prev) {
					if (abs($prev) < 0.01) {
						return (abs($curr) < 0.01) ? 0 : null;
					}
					return round((($curr - $prev) / abs($prev)) * 100, 1);
				};

				$comparison = array(
					'enabled'                 => true,
					'prev_label'              => show_date($prev_from) . ' - ' . show_date($prev_to),
					'sales_change_pct'        => $calc_delta($total_sales, $p_sal),
					'gross_profit_change_pct' => $calc_delta($gross_profit, $p_gp),
					'expense_change_pct'      => $calc_delta($total_expense, $p_exp),
					'net_profit_change_pct'   => $calc_delta($net_profit, $p_np),
				);
			}
		}

		// 16. Payment Methods Breakdown Summary (CASH, BANK, CHEQUE, Due, etc.)
		$pm_sum_rows = $this->db->query("
			SELECT
				COALESCE(NULLIF(sp.payment_type, ''), 'Other') AS payment_type,
				COUNT(sp.id) AS payment_count,
				COALESCE(SUM(sp.payment), 0) AS total_amount
			FROM db_salespayments sp
			INNER JOIN db_sales s ON s.id = sp.sales_id
			WHERE s.id IN (
				SELECT DISTINCT s.id
				FROM db_sales s
				INNER JOIN db_salesitems si ON si.sales_id = s.id
				LEFT JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE $s_where_sql
			)
			GROUP BY payment_type
			ORDER BY total_amount DESC
		", $s_bind)->result();

		$payment_methods_summary = array();
		$pm_labels = array();
		$pm_values = array();
		$pm_counts = array();
		$total_pm_collected = 0;
		$pm_cash_total = 0;
		$pm_bank_total = 0;
		$pm_cheque_total = 0;
		$pm_other_total = 0;

		foreach ($pm_sum_rows as $pm) {
			$amt = (float)$pm->total_amount;
			$total_pm_collected += $amt;
			$pt_upper = strtoupper(trim($pm->payment_type));
			if ($pt_upper === 'CASH') {
				$pm_cash_total += $amt;
			} elseif ($pt_upper === 'BANK') {
				$pm_bank_total += $amt;
			} elseif ($pt_upper === 'CHEQUE') {
				$pm_cheque_total += $amt;
			} else {
				$pm_other_total += $amt;
			}

			$payment_methods_summary[] = array(
				'payment_type'  => $pm->payment_type,
				'payment_count' => (int)$pm->payment_count,
				'total_amount'  => round($amt, 2),
				'amount_fmt'    => $this->_pl_format_currency($amt),
			);
			$pm_labels[] = $pm->payment_type . ' (' . (int)$pm->payment_count . ')';
			$pm_values[] = round($amt, 2);
			$pm_counts[] = (int)$pm->payment_count;
		}

		// Detailed payment transactions (Latest 1,000 matching payments)
		$pay_hist_rows = $this->db->query("
			SELECT
				sp.id,
				COALESCE(sp.payment_code, '') AS payment_code,
				sp.payment_date,
				COALESCE(NULLIF(sp.payment_type, ''), 'Other') AS payment_type,
				COALESCE(sp.payment, 0) AS payment,
				COALESCE(sp.cheque_number, '') AS cheque_number,
				COALESCE(sp.payment_note, '') AS payment_note,
				COALESCE(NULLIF(sp.created_by, ''), '-') AS created_by,
				s.sales_code,
				s.id AS sales_id,
				COALESCE(cu.customer_name, 'Walk-in Customer') AS customer_name,
				COALESCE(cu.mobile, '-') AS mobile
			FROM db_salespayments sp
			INNER JOIN db_sales s ON s.id = sp.sales_id
			LEFT JOIN db_customers cu ON cu.id = s.customer_id
			WHERE s.id IN (
				SELECT DISTINCT s.id
				FROM db_sales s
				INNER JOIN db_salesitems si ON si.sales_id = s.id
				LEFT JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_tax t ON t.id = si.tax_id
				WHERE $s_where_sql
			)
			ORDER BY sp.payment_date DESC, sp.id DESC
			LIMIT 1000
		", $s_bind)->result();

		$payment_history = array();
		foreach ($pay_hist_rows as $pr) {
			$payment_history[] = array(
				'id'            => (int)$pr->id,
				'payment_code'  => $pr->payment_code,
				'payment_date'  => show_date($pr->payment_date),
				'payment_type'  => $pr->payment_type,
				'payment_amt'   => round((float)$pr->payment, 2),
				'payment_fmt'   => $this->_pl_format_currency($pr->payment),
				'cheque_number' => $pr->cheque_number,
				'payment_note'  => $pr->payment_note,
				'created_by'    => $pr->created_by,
				'sales_code'    => $pr->sales_code,
				'sales_id'      => (int)$pr->sales_id,
				'customer_name' => $pr->customer_name,
				'mobile'        => $pr->mobile,
			);
		}

		// Specific Customer Profile (when customer_id > 0)
		$customer_profile = null;
		if ($customer_id > 0) {
			$c_row = $this->db->query("SELECT * FROM db_customers WHERE id = ?", array($customer_id))->row();
			if ($c_row) {
				$customer_profile = array(
					'id'               => (int)$c_row->id,
					'customer_name'    => $c_row->customer_name,
					'customer_code'    => $c_row->customer_code,
					'mobile'           => !empty($c_row->mobile) ? $c_row->mobile : '-',
					'phone'            => !empty($c_row->phone) ? $c_row->phone : '-',
					'email'            => !empty($c_row->email) ? $c_row->email : '-',
					'city'             => !empty($c_row->city) ? $c_row->city : '-',
					'address'          => !empty($c_row->address) ? $c_row->address : '-',
					'global_due'       => round((float)$c_row->sales_due, 2),
					'global_due_fmt'   => $this->_pl_format_currency($c_row->sales_due),
					'opening_balance'  => round((float)$c_row->opening_balance, 2),
					'credit_limit_fmt' => ($c_row->credit_limit > 0) ? $this->_pl_format_currency($c_row->credit_limit) : 'No Limit',
				);
			}
		}

		return array(
			'summary' => array(
				'invoice_count'       => $inv_cnt,
				'total_qty'           => (float)$sales_sum->total_qty,
				'total_qty_fmt'       => format_qty($sales_sum->total_qty),
				'total_sales'         => round($total_sales, 2),
				'total_sales_fmt'     => $this->_pl_format_currency($total_sales),
				'total_cogs'          => round($total_cogs, 2),
				'total_cogs_fmt'      => $this->_pl_format_currency($total_cogs),
				'gross_profit'        => round($gross_profit, 2),
				'gross_profit_fmt'    => $this->_pl_format_currency($gross_profit),
				'gross_margin_pct'    => $gross_margin_pct,
				'total_expense'       => round($total_expense, 2),
				'total_expense_fmt'   => $this->_pl_format_currency($total_expense),
				'expense_count'       => (int)$exp_sum->expense_count,
				'net_profit'          => round($net_profit, 2),
				'net_profit_fmt'      => $this->_pl_format_currency($net_profit),
				'net_margin_pct'      => $net_margin_pct,
				'sales_return_count'  => (int)$ret_sum->return_count,
				'sales_return_total'  => round($return_sales, 2),
				'sales_return_fmt'    => $this->_pl_format_currency($return_sales),
				'sales_paid'          => round((float)$inv_pay->paid_amount, 2),
				'sales_paid_fmt'      => $this->_pl_format_currency($inv_pay->paid_amount),
				'sales_due'           => round((float)$inv_pay->due_amount, 2),
				'sales_due_fmt'       => $this->_pl_format_currency($inv_pay->due_amount),
				'purchase_count'      => (int)$pur_sum->purchase_count,
				'purchase_total'      => round((float)$pur_sum->purchase_total, 2),
				'purchase_total_fmt'  => $this->_pl_format_currency($pur_sum->purchase_total),
				'purchase_due'        => round((float)$pur_sum->purchase_due, 2),
				'purchase_due_fmt'    => $this->_pl_format_currency($pur_sum->purchase_due),
				'total_discount'      => round($total_discount, 2),
				'total_discount_fmt'  => $this->_pl_format_currency($total_discount),
				'net_tax'             => round($net_tax, 2),
				'net_tax_fmt'         => $this->_pl_format_currency($net_tax),
				'total_pm_collected'  => round($total_pm_collected, 2),
				'total_pm_collected_fmt' => $this->_pl_format_currency($total_pm_collected),
				'pm_cash_total'       => round($pm_cash_total, 2),
				'pm_cash_fmt'         => $this->_pl_format_currency($pm_cash_total),
				'pm_bank_total'       => round($pm_bank_total, 2),
				'pm_bank_fmt'         => $this->_pl_format_currency($pm_bank_total),
				'pm_cheque_total'     => round($pm_cheque_total, 2),
				'pm_cheque_fmt'       => $this->_pl_format_currency($pm_cheque_total),
				'pm_other_total'      => round($pm_other_total, 2),
				'pm_other_fmt'        => $this->_pl_format_currency($pm_other_total),
				'has_narrow_filter'   => $has_any_narrow_filter,
				'has_item_filter'     => $has_item_filter,
			),
			'comparison' => $comparison,
			'customer_profile' => $customer_profile,
			'payment_methods_summary' => $payment_methods_summary,
			'payment_history' => $payment_history,
			'pm_chart' => array(
				'labels' => $pm_labels,
				'values' => $pm_values,
				'counts' => $pm_counts,
			),
			'insights' => array(
				'avg_order_value_fmt'        => $this->_pl_format_currency($avg_order_value),
				'avg_profit_per_invoice_fmt' => $this->_pl_format_currency($avg_profit_per_inv),
				'collection_rate_pct'        => $collection_rate_pct,
				'cogs_ratio_pct'             => $cogs_ratio_pct,
				'profitable_invoices'        => $profitable_invoices,
				'loss_invoices'              => $loss_invoices,
				'loss_items_count'           => $loss_items_count,
				'low_margin_items_count'     => $low_margin_items_count,
				'zero_cost_rows'             => (int)$sales_sum->zero_cost_rows,
				'total_loss_leakage'         => round($total_loss_leakage, 2),
				'total_loss_leakage_fmt'     => $this->_pl_format_currency($total_loss_leakage),
				'top_item'                   => $top_item,
				'top_customer'               => $top_customer,
				'top_salesman'               => $top_salesman,
				'best_period'                => $best_period,
			),
			'trend' => array(
				'granularity' => $use_daily ? 'day' : 'month',
				'labels'      => $trend_labels,
				'sales'       => $trend_sales,
				'cogs'        => $trend_cogs,
				'profit'      => $trend_profit,
				'expense'     => $trend_expense,
				'margin_pct'  => $trend_margin_pct,
			),
			'category_chart' => array(
				'labels'  => $cat_labels,
				'sales'   => $cat_sales,
				'profits' => $cat_profits,
			),
			'payment_chart' => array(
				'labels'  => $pay_labels,
				'amounts' => $pay_amounts,
				'counts'  => $pay_counts,
			),
			'expense_chart' => array(
				'labels' => $exp_chart_labels,
				'values' => $exp_chart_values,
			),
			'top_profitable_items' => $top_profitable_items,
			'top_loss_items'       => $top_loss_items,
			'loss_alerts'          => $loss_alerts,
			'by_item'              => $by_item,
			'by_invoice'           => $by_invoice,
			'by_category'          => $by_category,
			'by_brand'             => $by_brand,
			'by_customer'          => $by_customer,
			'by_user'              => $by_user,
		);
	}

	/**
	 * Owner Overall Business Report (Cross-Segment Executive Summary + Channel & Return Analytics)
	 */
	public function get_overall_owner_report($from_date = '', $to_date = '', $filters = array()) {
		$store_id = (int)get_current_store_id();
		$has_dates = ($from_date !== '' && $to_date !== '');

		$f_segment_id    = !empty($filters['segment_id']) ? (int)$filters['segment_id'] : 0;
		$f_account_id    = !empty($filters['account_id']) ? (int)$filters['account_id'] : 0;
		$f_payment_type  = !empty($filters['payment_type']) ? strtoupper(trim((string)$filters['payment_type'])) : '';
		$f_channel_group = !empty($filters['channel_group']) ? strtolower(trim((string)$filters['channel_group'])) : '';

		$s_date_sql   = $has_dates ? " AND s.sales_date >= ? AND s.sales_date <= ?" : "";
		$p_date_sql   = $has_dates ? " AND p.purchase_date >= ? AND p.purchase_date <= ?" : "";
		$e_date_sql   = $has_dates ? " AND e.expense_date >= ? AND e.expense_date <= ?" : "";
		$sp_date_sql  = $has_dates ? " AND sp.payment_date >= ? AND sp.payment_date <= ?" : "";
		$sr_date_sql  = $has_dates ? " AND sr.return_date >= ? AND sr.return_date <= ?" : "";
		$pr_date_sql  = $has_dates ? " AND pr.return_date >= ? AND pr.return_date <= ?" : "";
		$spr_date_sql = $has_dates ? " AND spr.payment_date >= ? AND spr.payment_date <= ?" : "";
		$pp_date_sql  = $has_dates ? " AND pp.payment_date >= ? AND pp.payment_date <= ?" : "";
		$ppr_date_sql = $has_dates ? " AND ppr.payment_date >= ? AND ppr.payment_date <= ?" : "";
		$bind_dates   = $has_dates ? array($store_id, $from_date, $to_date) : array($store_id);

		// Helper to classify account name into Channel Category (cash | mfs | courier | bank)
		$classify_channel = function($acc_name, $pay_type = '') {
			$n = strtolower(trim((string)$acc_name));
			if (strpos($n, 'bkash') !== false || strpos($n, 'nagad') !== false || strpos($n, 'rocket') !== false || strpos($n, 'upay') !== false) {
				return 'mfs';
			}
			if (strpos($n, 'courier') !== false || strpos($n, 'paribahan') !== false || strpos($n, 'parcel') !== false || strpos($n, 'sundarban') !== false || strpos($n, 'janani') !== false || strpos($n, 'karatoa') !== false || strpos($n, 'shodagor') !== false || strpos($n, 'usb') !== false || strpos($n, 'ajr') !== false) {
				return 'courier';
			}
			if (strpos($n, 'bank') !== false || strpos($n, 'dbbl') !== false || strpos($n, 'brac') !== false || strpos($n, 'ncc') !== false || strpos($n, 'nrb') !== false || strpos($n, 'lanka') !== false) {
				return 'bank';
			}
			if ($n === 'cash' || ($n === '' && strtoupper(trim((string)$pay_type)) === 'CASH')) {
				return 'cash';
			}
			return ($n !== '') ? 'bank' : 'cash';
		};

		// Master Lists for Dropdown Filters
		$all_segments = $this->db->select("id, segment_name, icon")->from("db_product_segment")->where("status", 1)->order_by("order_level ASC, id ASC")->get()->result();
		$all_accounts_raw = $this->db->select("id, account_name, account_code, balance")->from("ac_accounts")->where("store_id", $store_id)->order_by("id ASC")->get()->result();
		$all_accounts = array();
		$acc_map = array();
		$acc_name_to_id = array();
		foreach ($all_accounts_raw as $ar) {
			$cat = $classify_channel($ar->account_name);
			$ar->channel_group = $cat;
			$all_accounts[] = $ar;
			$acc_map[(int)$ar->id] = $ar;
			$lname = strtolower(trim((string)$ar->account_name));
			if ($lname !== '' && !isset($acc_name_to_id[$lname])) {
				$acc_name_to_id[$lname] = (int)$ar->id;
			}
		}
		$all_pay_types_raw = $this->db->select("payment_type")->from("db_paymenttypes")->where("status", 1)->where("store_id", $store_id)->get()->result();
		$all_payment_types = array();
		foreach ($all_pay_types_raw as $pt) {
			$u = strtoupper(trim((string)$pt->payment_type));
			if ($u !== '' && $u !== 'DUE' && !in_array($u, $all_payment_types, true)) {
				$all_payment_types[] = $u;
			}
		}

		// Segment & Channel/Account SQL snippets
		$seg_s_sql   = ($f_segment_id > 0) ? " AND COALESCE(s.segment_id, 3) = " . $f_segment_id : "";
		$seg_p_sql   = ($f_segment_id > 0) ? " AND COALESCE(p.segment_id, 3) = " . $f_segment_id : "";
		$seg_i_sql   = ($f_segment_id > 0) ? " AND COALESCE(i.segment_id, 3) = " . $f_segment_id : "";

		$matching_acc_ids = array();
		if ($f_channel_group !== '') {
			foreach ($all_accounts as $aa) {
				if ($aa->channel_group === $f_channel_group) {
					$matching_acc_ids[] = (int)$aa->id;
				}
			}
		}

		$build_pay_filter = function($alias_acc, $alias_pt) use ($f_account_id, $f_payment_type, $f_channel_group, $matching_acc_ids, $acc_map) {
			$sql = "";
			if ($f_account_id > 0) {
				$target_name = isset($acc_map[$f_account_id]) ? strtolower(trim((string)$acc_map[$f_account_id]->account_name)) : '';
				if ($target_name === 'cash') {
					$sql .= " AND (COALESCE({$alias_acc}, 0) = " . (int)$f_account_id . " OR (COALESCE({$alias_acc}, 0) = 0 AND UPPER(COALESCE({$alias_pt}, 'CASH')) = 'CASH'))";
				} elseif ($target_name === 'bank') {
					$sql .= " AND (COALESCE({$alias_acc}, 0) = " . (int)$f_account_id . " OR (COALESCE({$alias_acc}, 0) = 0 AND UPPER(COALESCE({$alias_pt}, '')) IN ('BANK', 'CHEQUE')))";
				} else {
					$sql .= " AND COALESCE({$alias_acc}, 0) = " . (int)$f_account_id;
				}
			}
			if ($f_payment_type !== '') {
				$sql .= " AND UPPER(COALESCE({$alias_pt}, '')) = " . $this->db->escape($f_payment_type);
			}
			if ($f_channel_group !== '') {
				if (!empty($matching_acc_ids)) {
					$in_list = implode(',', $matching_acc_ids);
					if ($f_channel_group === 'cash') {
						$sql .= " AND (COALESCE({$alias_acc}, 0) IN ({$in_list}) OR (COALESCE({$alias_acc}, 0) = 0 AND UPPER(COALESCE({$alias_pt}, 'CASH')) = 'CASH'))";
					} else {
						$sql .= " AND COALESCE({$alias_acc}, 0) IN ({$in_list})";
					}
				} else {
					$sql .= " AND 1=0";
				}
			}
			return $sql;
		};

		$sp_extra_sql  = $build_pay_filter('sp.account_id', 'sp.payment_type');
		$spr_extra_sql = $build_pay_filter('spr.account_id', 'spr.payment_type');
		$pp_extra_sql  = $build_pay_filter('pp.account_id', 'pp.payment_type');
		$ppr_extra_sql = $build_pay_filter('ppr.account_id', 'ppr.payment_type');
		$e_extra_sql   = $build_pay_filter('e.account_id', 'e.payment_type');

		// 1. Segment-wise Sales & Commission
		$seg_sales_rows = $this->db->query("
			SELECT
				COALESCE(s.segment_id, 3) AS segment_id,
				COUNT(DISTINCT s.id) AS invoice_count,
				COALESCE(SUM(s.grand_total), 0) AS total_sales,
				COALESCE(SUM(s.paid_amount), 0) AS total_paid,
				COALESCE(SUM(GREATEST(s.grand_total - s.paid_amount, 0)), 0) AS total_due,
				COALESCE(SUM(COALESCE(s.commission_amt, 0)), 0) AS total_commission
			FROM db_sales s
			WHERE s.store_id = ? AND s.sales_status = 'Final' {$s_date_sql} {$seg_s_sql}
			GROUP BY COALESCE(s.segment_id, 3)
		", $bind_dates)->result();

		$seg_qty_cogs_rows = $this->db->query("
			SELECT
				COALESCE(s.segment_id, 3) AS segment_id,
				COALESCE(SUM(si.sales_qty), 0) AS total_qty,
				COALESCE(SUM(si.total_cost), 0) AS item_sales_total,
				COALESCE(SUM(si.sales_qty * COALESCE(NULLIF(si.purchase_price, 0), i.purchase_price, 0)), 0) AS total_cogs
			FROM db_salesitems si
			INNER JOIN db_sales s ON s.id = si.sales_id
			LEFT JOIN db_items i ON i.id = si.item_id
			WHERE s.store_id = ? AND s.sales_status = 'Final' {$s_date_sql} {$seg_s_sql}
			GROUP BY COALESCE(s.segment_id, 3)
		", $bind_dates)->result();

		$seg_pay_rows = $this->db->query("
			SELECT
				COALESCE(s.segment_id, 3) AS segment_id,
				COALESCE(SUM(CASE WHEN UPPER(sp.payment_type) = 'CASH' THEN sp.payment ELSE 0 END), 0) AS cash_paid,
				COALESCE(SUM(CASE WHEN UPPER(sp.payment_type) NOT IN ('CASH', 'DUE') THEN sp.payment ELSE 0 END), 0) AS bank_paid
			FROM db_salespayments sp
			LEFT JOIN db_sales s ON s.id = sp.sales_id
			WHERE sp.store_id = ? AND UPPER(COALESCE(sp.payment_type, '')) <> 'DUE'
			  AND (s.id IS NULL OR s.sales_status = 'Final')
			  {$sp_date_sql} {$seg_s_sql} {$sp_extra_sql}
			GROUP BY COALESCE(s.segment_id, 3)
		", $bind_dates)->result();

		$seg_pur_rows = $this->db->query("
			SELECT
				COALESCE(p.segment_id, 3) AS segment_id,
				COUNT(*) AS purchase_count,
				COALESCE(SUM(p.grand_total), 0) AS purchase_total,
				COALESCE(SUM(p.paid_amount), 0) AS purchase_paid
			FROM db_purchase p
			WHERE p.store_id = ? AND p.purchase_status = 'Received' {$p_date_sql} {$seg_p_sql}
			GROUP BY COALESCE(p.segment_id, 3)
		", $bind_dates)->result();

		$seg_ret_rows = $this->db->query("
			SELECT
				COALESCE(i.segment_id, 3) AS segment_id,
				COALESCE(SUM(sri.total_cost), 0) AS return_sales,
				COALESCE(SUM(sri.return_qty * COALESCE(NULLIF(sri.purchase_price, 0), i.purchase_price, 0)), 0) AS return_cogs
			FROM db_salesitemsreturn sri
			INNER JOIN db_salesreturn sr ON sr.id = sri.return_id
			LEFT JOIN db_items i ON i.id = sri.item_id
			WHERE sr.store_id = ? AND COALESCE(sr.return_status, 'Return') <> 'Cancel' {$sr_date_sql} {$seg_i_sql}
			GROUP BY COALESCE(i.segment_id, 3)
		", $bind_dates)->result();

		$seg_pur_ret_rows = $this->db->query("
			SELECT
				COALESCE(i.segment_id, 3) AS segment_id,
				COALESCE(SUM(pri.total_cost), 0) AS return_purchases
			FROM db_purchaseitemsreturn pri
			INNER JOIN db_purchasereturn pr ON pr.id = pri.return_id
			LEFT JOIN db_items i ON i.id = pri.item_id
			WHERE pr.store_id = ? AND COALESCE(pr.return_status, 'Return') <> 'Cancel' {$pr_date_sql} {$seg_i_sql}
			GROUP BY COALESCE(i.segment_id, 3)
		", $bind_dates)->result();

		$seg_stock_rows = $this->db->query("
			SELECT
				COALESCE(i.segment_id, 3) AS segment_id,
				COUNT(*) AS item_count,
				COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock ELSE 0 END), 0) AS stock_qty,
				COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock * COALESCE(NULLIF(i.purchase_price, 0), NULLIF(i.price, 0), 0) ELSE 0 END), 0) AS stock_cost_val,
				COALESCE(SUM(CASE WHEN i.stock > 0 THEN i.stock * COALESCE(NULLIF(i.mrp, 0), NULLIF(i.sales_price, 0), NULLIF(i.price, 0), 0) ELSE 0 END), 0) AS stock_mrp_val
			FROM db_items i
			WHERE i.store_id = ? AND i.status = 1 {$seg_i_sql}
			GROUP BY COALESCE(i.segment_id, 3)
		", array($store_id))->result();

		$map_by_seg = function($rows) {
			$out = array();
			foreach ($rows as $r) { $out[(int)$r->segment_id] = $r; }
			return $out;
		};
		$m_sales   = $map_by_seg($seg_sales_rows);
		$m_qty     = $map_by_seg($seg_qty_cogs_rows);
		$m_pay     = $map_by_seg($seg_pay_rows);
		$m_pur     = $map_by_seg($seg_pur_rows);
		$m_ret     = $map_by_seg($seg_ret_rows);
		$m_pur_ret = $map_by_seg($seg_pur_ret_rows);
		$m_stk     = $map_by_seg($seg_stock_rows);

		$segment_rows = array();
		$grand = array(
			'invoice_count' => 0, 'total_qty' => 0, 'total_sales' => 0, 'net_sales' => 0, 'total_paid' => 0,
			'total_due' => 0, 'cash_paid' => 0, 'bank_paid' => 0, 'total_commission' => 0,
			'purchase_count' => 0, 'purchase_total' => 0, 'return_purchases' => 0, 'net_purchases' => 0,
			'return_sales' => 0, 'total_cogs' => 0, 'return_cogs' => 0, 'net_cogs' => 0, 'gross_profit' => 0,
			'stock_qty' => 0, 'stock_cost_val' => 0, 'stock_mrp_val' => 0, 'item_count' => 0
		);

		foreach ($all_segments as $seg) {
			$sid = (int)$seg->id;
			if ($f_segment_id > 0 && $sid !== $f_segment_id) { continue; }
			$sr   = isset($m_sales[$sid])   ? $m_sales[$sid]   : null;
			$qr   = isset($m_qty[$sid])     ? $m_qty[$sid]     : null;
			$pr   = isset($m_pay[$sid])     ? $m_pay[$sid]     : null;
			$pur  = isset($m_pur[$sid])     ? $m_pur[$sid]     : null;
			$ret  = isset($m_ret[$sid])     ? $m_ret[$sid]     : null;
			$pret = isset($m_pur_ret[$sid]) ? $m_pur_ret[$sid] : null;
			$stk  = isset($m_stk[$sid])     ? $m_stk[$sid]     : null;

			$tot_sales   = $sr   ? (float)$sr->total_sales : 0;
			$item_sales  = $qr   ? (float)$qr->item_sales_total : 0;
			$cogs        = $qr   ? (float)$qr->total_cogs : 0;
			$ret_sales   = $ret  ? (float)$ret->return_sales : 0;
			$ret_cogs    = $ret  ? (float)$ret->return_cogs : 0;
			$pur_tot     = $pur  ? (float)$pur->purchase_total : 0;
			$pur_ret     = $pret ? (float)$pret->return_purchases : 0;
			$net_sales   = max(0, $tot_sales - $ret_sales);
			$net_cogs    = max(0, $cogs - $ret_cogs);
			$gp          = ($item_sales - $cogs) - ($ret_sales - $ret_cogs);

			$row = array(
				'id'               => $sid,
				'segment_name'     => $seg->segment_name,
				'icon'             => !empty($seg->icon) ? $seg->icon : 'fa-cubes',
				'invoice_count'    => $sr ? (int)$sr->invoice_count : 0,
				'total_qty'        => $qr ? (float)$qr->total_qty : 0,
				'total_sales'      => $tot_sales,
				'net_sales'        => $net_sales,
				'total_paid'       => $sr ? (float)$sr->total_paid : 0,
				'total_due'        => $sr ? (float)$sr->total_due : 0,
				'cash_paid'        => $pr ? (float)$pr->cash_paid : 0,
				'bank_paid'        => $pr ? (float)$pr->bank_paid : 0,
				'total_commission' => $sr ? (float)$sr->total_commission : 0,
				'purchase_count'   => $pur ? (int)$pur->purchase_count : 0,
				'purchase_total'   => $pur_tot,
				'return_purchases' => $pur_ret,
				'net_purchases'    => max(0, $pur_tot - $pur_ret),
				'return_sales'     => $ret_sales,
				'total_cogs'       => $cogs,
				'return_cogs'      => $ret_cogs,
				'net_cogs'         => $net_cogs,
				'gross_profit'     => $gp,
				'item_count'       => $stk ? (int)$stk->item_count : 0,
				'stock_qty'        => $stk ? (float)$stk->stock_qty : 0,
				'stock_cost_val'   => $stk ? (float)$stk->stock_cost_val : 0,
				'stock_mrp_val'    => $stk ? (float)$stk->stock_mrp_val : 0,
			);
			$segment_rows[] = $row;
			foreach ($grand as $gk => $gv) {
				if (isset($row[$gk])) {
					$grand[$gk] += $row[$gk];
				}
			}
		}

		// Store Expenses (filtered by date + optional payment/account channel)
		$exp_row = $this->db->query("
			SELECT COUNT(*) AS exp_count, COALESCE(SUM(e.expense_amt), 0) AS total_expense
			FROM db_expense e
			WHERE e.store_id = ? {$e_date_sql} {$e_extra_sql}
		", $bind_dates)->row();
		$total_expense = $exp_row ? (float)$exp_row->total_expense : 0;
		$expense_count = $exp_row ? (int)$exp_row->exp_count : 0;

		// Sales Return Totals & Detailed Records
		$sr_summary = $this->db->query("
			SELECT COUNT(*) AS sr_count,
			       COALESCE(SUM(sr.grand_total), 0) AS sr_total,
			       COALESCE(SUM(sr.paid_amount), 0) AS sr_refund_paid
			FROM db_salesreturn sr
			LEFT JOIN db_sales s ON s.id = sr.sales_id
			WHERE sr.store_id = ? AND COALESCE(sr.return_status, 'Return') <> 'Cancel' {$sr_date_sql} {$seg_s_sql}
		", $bind_dates)->row();

		$sales_returns_list = $this->db->query("
			SELECT sr.id, sr.return_code, sr.return_date, sr.sales_id, s.sales_code,
			       COALESCE(c.customer_name, 'Walk-in Customer') AS customer_name, c.mobile AS customer_mobile,
			       COALESCE(sr.grand_total, 0) AS grand_total, COALESCE(sr.paid_amount, 0) AS paid_amount,
			       sr.payment_status, COALESCE(sr.return_note, '') AS return_note,
			       COALESCE(ps.segment_name, '') AS segment_name,
			       COALESCE((SELECT GROUP_CONCAT(CONCAT(i2.item_name, ' (-', TRIM(TRAILING '.00' FROM TRIM(TRAILING '0' FROM sri2.return_qty)), CASE WHEN COALESCE(sri2.description,'')<>'' THEN CONCAT(': ', sri2.description) ELSE '' END, ')') SEPARATOR '; ')
			                 FROM db_salesitemsreturn sri2 LEFT JOIN db_items i2 ON i2.id = sri2.item_id WHERE sri2.return_id = sr.id), '') AS items_summary
			FROM db_salesreturn sr
			LEFT JOIN db_sales s ON s.id = sr.sales_id
			LEFT JOIN db_customers c ON c.id = sr.customer_id
			LEFT JOIN db_product_segment ps ON ps.id = s.segment_id
			WHERE sr.store_id = ? AND COALESCE(sr.return_status, 'Return') <> 'Cancel' {$sr_date_sql} {$seg_s_sql}
			ORDER BY sr.return_date DESC, sr.id DESC
			LIMIT 50
		", $bind_dates)->result();

		// Purchase Return Totals & Detailed Records
		$pr_summary = $this->db->query("
			SELECT COUNT(*) AS pr_count,
			       COALESCE(SUM(pr.grand_total), 0) AS pr_total,
			       COALESCE(SUM(pr.paid_amount), 0) AS pr_refund_received
			FROM db_purchasereturn pr
			LEFT JOIN db_purchase p ON p.id = pr.purchase_id
			WHERE pr.store_id = ? AND COALESCE(pr.return_status, 'Return') <> 'Cancel' {$pr_date_sql} {$seg_p_sql}
		", $bind_dates)->row();

		$purchase_returns_list = $this->db->query("
			SELECT pr.id, pr.return_code, pr.return_date, pr.purchase_id, p.purchase_code,
			       COALESCE(sup.supplier_name, 'Supplier') AS supplier_name, sup.mobile AS supplier_mobile,
			       COALESCE(pr.grand_total, 0) AS grand_total, COALESCE(pr.paid_amount, 0) AS paid_amount,
			       pr.payment_status, COALESCE(pr.return_note, '') AS return_note,
			       COALESCE((SELECT GROUP_CONCAT(CONCAT(i2.item_name, ' (-', TRIM(TRAILING '.00' FROM TRIM(TRAILING '0' FROM pri2.return_qty)), ')') SEPARATOR '; ')
			                 FROM db_purchaseitemsreturn pri2 LEFT JOIN db_items i2 ON i2.id = pri2.item_id WHERE pri2.return_id = pr.id), '') AS items_summary
			FROM db_purchasereturn pr
			LEFT JOIN db_purchase p ON p.id = pr.purchase_id
			LEFT JOIN db_suppliers sup ON sup.id = pr.supplier_id
			WHERE pr.store_id = ? AND COALESCE(pr.return_status, 'Return') <> 'Cancel' {$pr_date_sql} {$seg_p_sql}
			ORDER BY pr.return_date DESC, pr.id DESC
			LIMIT 50
		", $bind_dates)->result();

		// 2. Specific Account & Channel Cashflow Matrix (Inflow vs Outflow across all 5 tables)
		$sp_in_rows = $this->db->query("
			SELECT COALESCE(sp.account_id, 0) AS account_id,
			       COALESCE(NULLIF(a.account_name, ''), CASE WHEN UPPER(sp.payment_type)='CASH' THEN 'Cash' ELSE sp.payment_type END, 'Cash') AS acc_name,
			       UPPER(COALESCE(sp.payment_type, 'CASH')) AS pay_type,
			       COUNT(*) AS tx_cnt, COALESCE(SUM(sp.payment), 0) AS amt
			FROM db_salespayments sp
			LEFT JOIN ac_accounts a ON a.id = sp.account_id
			LEFT JOIN db_sales s ON s.id = sp.sales_id
			WHERE sp.store_id = ? AND UPPER(COALESCE(sp.payment_type, '')) <> 'DUE'
			  AND (s.id IS NULL OR s.sales_status = 'Final')
			  {$sp_date_sql} {$seg_s_sql} {$sp_extra_sql}
			GROUP BY COALESCE(sp.account_id, 0), acc_name, pay_type
		", $bind_dates)->result();

		$ppr_in_rows = $this->db->query("
			SELECT COALESCE(ppr.account_id, 0) AS account_id,
			       COALESCE(NULLIF(a.account_name, ''), CASE WHEN UPPER(ppr.payment_type)='CASH' THEN 'Cash' ELSE ppr.payment_type END, 'Cash') AS acc_name,
			       UPPER(COALESCE(ppr.payment_type, 'CASH')) AS pay_type,
			       COUNT(*) AS tx_cnt, COALESCE(SUM(ppr.payment), 0) AS amt
			FROM db_purchasepaymentsreturn ppr
			LEFT JOIN ac_accounts a ON a.id = ppr.account_id
			LEFT JOIN db_purchasereturn pr ON pr.id = ppr.return_id
			LEFT JOIN db_purchase p ON p.id = ppr.purchase_id
			WHERE ppr.store_id = ? AND (pr.id IS NULL OR COALESCE(pr.return_status, 'Return') <> 'Cancel') {$ppr_date_sql} {$seg_p_sql} {$ppr_extra_sql}
			GROUP BY COALESCE(ppr.account_id, 0), acc_name, pay_type
		", $bind_dates)->result();

		$pp_out_rows = $this->db->query("
			SELECT COALESCE(pp.account_id, 0) AS account_id,
			       COALESCE(NULLIF(a.account_name, ''), CASE WHEN UPPER(pp.payment_type)='CASH' THEN 'Cash' ELSE pp.payment_type END, 'Cash') AS acc_name,
			       UPPER(COALESCE(pp.payment_type, 'CASH')) AS pay_type,
			       COUNT(*) AS tx_cnt, COALESCE(SUM(pp.payment), 0) AS amt
			FROM db_purchasepayments pp
			LEFT JOIN ac_accounts a ON a.id = pp.account_id
			LEFT JOIN db_purchase p ON p.id = pp.purchase_id
			WHERE pp.store_id = ? {$pp_date_sql} {$seg_p_sql} {$pp_extra_sql}
			GROUP BY COALESCE(pp.account_id, 0), acc_name, pay_type
		", $bind_dates)->result();

		$spr_out_rows = $this->db->query("
			SELECT COALESCE(spr.account_id, 0) AS account_id,
			       COALESCE(NULLIF(a.account_name, ''), CASE WHEN UPPER(spr.payment_type)='CASH' THEN 'Cash' ELSE spr.payment_type END, 'Cash') AS acc_name,
			       UPPER(COALESCE(spr.payment_type, 'CASH')) AS pay_type,
			       COUNT(*) AS tx_cnt, COALESCE(SUM(spr.payment), 0) AS amt
			FROM db_salespaymentsreturn spr
			LEFT JOIN ac_accounts a ON a.id = spr.account_id
			LEFT JOIN db_salesreturn sr ON sr.id = spr.return_id
			LEFT JOIN db_sales s ON s.id = spr.sales_id
			WHERE spr.store_id = ? AND (sr.id IS NULL OR COALESCE(sr.return_status, 'Return') <> 'Cancel') {$spr_date_sql} {$seg_s_sql} {$spr_extra_sql}
			GROUP BY COALESCE(spr.account_id, 0), acc_name, pay_type
		", $bind_dates)->result();

		$exp_out_rows = ($f_segment_id > 0) ? array() : $this->db->query("
			SELECT COALESCE(e.account_id, 0) AS account_id,
			       COALESCE(NULLIF(a.account_name, ''), CASE WHEN UPPER(e.payment_type)='CASH' THEN 'Cash' ELSE e.payment_type END, 'Cash') AS acc_name,
			       UPPER(COALESCE(e.payment_type, 'CASH')) AS pay_type,
			       COUNT(*) AS tx_cnt, COALESCE(SUM(e.expense_amt), 0) AS amt
			FROM db_expense e
			LEFT JOIN ac_accounts a ON a.id = e.account_id
			WHERE e.store_id = ? {$e_date_sql} {$e_extra_sql}
			GROUP BY COALESCE(e.account_id, 0), acc_name, pay_type
		", $bind_dates)->result();

		$account_flow = array();
		$channel_totals = array(
			'cash'    => array('label' => 'Cash Counter', 'inflow' => 0.0, 'outflow' => 0.0, 'tx' => 0),
			'mfs'     => array('label' => 'Mobile Banking (Bkash / Nagad / Rocket)', 'inflow' => 0.0, 'outflow' => 0.0, 'tx' => 0),
			'bank'    => array('label' => 'Bank Accounts', 'inflow' => 0.0, 'outflow' => 0.0, 'tx' => 0),
			'courier' => array('label' => 'Courier Collections', 'inflow' => 0.0, 'outflow' => 0.0, 'tx' => 0),
		);

		$merge_flow = function($rows, $flow_key) use (&$account_flow, &$channel_totals, $classify_channel, $acc_map, $acc_name_to_id) {
			foreach ($rows as $r) {
				$aid  = (int)$r->account_id;
				$name = trim((string)$r->acc_name);
				if ($name === '') { $name = 'Cash'; }
				if ($aid === 0) {
					$lname = strtolower($name);
					if (isset($acc_name_to_id[$lname])) {
						$aid = $acc_name_to_id[$lname];
						$name = $acc_map[$aid]->account_name;
					} elseif (strtoupper((string)$r->pay_type) === 'CHEQUE' && isset($acc_name_to_id['bank'])) {
						$aid = $acc_name_to_id['bank'];
						$name = $acc_map[$aid]->account_name;
					}
				}
				$key  = ($aid > 0) ? ('id_' . $aid) : ('name_' . strtolower($name));
				$cat  = $classify_channel($name, $r->pay_type);

				if (!isset($account_flow[$key])) {
					$live_bal = ($aid > 0 && isset($acc_map[$aid])) ? (float)$acc_map[$aid]->balance : null;
					$account_flow[$key] = array(
						'account_id'    => $aid,
						'account_name'  => $name,
						'channel_group' => $cat,
						'sales_in'      => 0.0,
						'pur_ret_in'    => 0.0,
						'pur_out'       => 0.0,
						'sales_ret_out' => 0.0,
						'expense_out'   => 0.0,
						'total_in'      => 0.0,
						'total_out'     => 0.0,
						'tx_count'      => 0,
						'types_used'    => array(),
						'live_balance'  => $live_bal,
					);
				}
				$amt = (float)$r->amt;
				$cnt = (int)$r->tx_cnt;
				$pt  = strtoupper(trim((string)$r->pay_type));
				$account_flow[$key][$flow_key] += $amt;
				$account_flow[$key]['tx_count'] += $cnt;
				if ($pt !== '' && !isset($account_flow[$key]['types_used'][$pt])) {
					$account_flow[$key]['types_used'][$pt] = 0.0;
				}
				if ($pt !== '') {
					$account_flow[$key]['types_used'][$pt] += $amt;
				}

				if ($flow_key === 'sales_in' || $flow_key === 'pur_ret_in') {
					$account_flow[$key]['total_in'] += $amt;
					$channel_totals[$cat]['inflow'] += $amt;
				} else {
					$account_flow[$key]['total_out'] += $amt;
					$channel_totals[$cat]['outflow'] += $amt;
				}
				$channel_totals[$cat]['tx'] += $cnt;
			}
		};

		$merge_flow($sp_in_rows, 'sales_in');
		$merge_flow($ppr_in_rows, 'pur_ret_in');
		$merge_flow($pp_out_rows, 'pur_out');
		$merge_flow($spr_out_rows, 'sales_ret_out');
		$merge_flow($exp_out_rows, 'expense_out');

		$account_flow_list = array_values($account_flow);
		usort($account_flow_list, function($a, $b) {
			$magA = $a['total_in'] + $a['total_out'];
			$magB = $b['total_in'] + $b['total_out'];
			if ($magB == $magA) { return 0; }
			return ($magB > $magA) ? 1 : -1;
		});

		$cashflow_totals = array(
			'sales_in'      => 0.0,
			'pur_ret_in'    => 0.0,
			'total_in'      => 0.0,
			'pur_out'       => 0.0,
			'sales_ret_out' => 0.0,
			'expense_out'   => 0.0,
			'total_out'     => 0.0,
			'net_cashflow'  => 0.0,
		);
		foreach ($account_flow_list as $af) {
			$cashflow_totals['sales_in']      += $af['sales_in'];
			$cashflow_totals['pur_ret_in']    += $af['pur_ret_in'];
			$cashflow_totals['total_in']      += $af['total_in'];
			$cashflow_totals['pur_out']       += $af['pur_out'];
			$cashflow_totals['sales_ret_out'] += $af['sales_ret_out'];
			$cashflow_totals['expense_out']   += $af['expense_out'];
			$cashflow_totals['total_out']     += $af['total_out'];
		}
		$cashflow_totals['net_cashflow'] = $cashflow_totals['total_in'] - $cashflow_totals['total_out'];

		// 3. Detailed Filtered Payment & Refund Ledger (Latest 100 transactions across selected channel/type/period)
		$sp_tx = $this->db->query("
			SELECT sp.payment_date AS tx_date, sp.id AS tx_id, 'Sales Collection' AS tx_kind, 'in' AS dir,
			       COALESCE(s.sales_code, sp.payment_code, 'Old Due') AS ref_code, sp.sales_id AS ref_id,
			       COALESCE(c.customer_name, 'Customer') AS party_name,
			       COALESCE(NULLIF(a.account_name,''), sp.payment_type, 'Cash') AS acc_name,
			       UPPER(COALESCE(sp.payment_type, 'CASH')) AS pay_type,
			       sp.payment AS amount, COALESCE(sp.payment_note, '') AS note
			FROM db_salespayments sp
			LEFT JOIN ac_accounts a ON a.id = sp.account_id
			LEFT JOIN db_sales s ON s.id = sp.sales_id
			LEFT JOIN db_customers c ON c.id = sp.customer_id
			WHERE sp.store_id = ? AND UPPER(COALESCE(sp.payment_type, '')) <> 'DUE' AND sp.payment <> 0
			  AND (s.id IS NULL OR s.sales_status = 'Final')
			  {$sp_date_sql} {$seg_s_sql} {$sp_extra_sql}
			ORDER BY sp.payment_date DESC, sp.id DESC LIMIT 60
		", $bind_dates)->result();

		$spr_tx = $this->db->query("
			SELECT spr.payment_date AS tx_date, spr.id AS tx_id, 'Sales Return Refund' AS tx_kind, 'out' AS dir,
			       COALESCE(sr.return_code, spr.payment_code) AS ref_code, spr.sales_id AS ref_id,
			       COALESCE(c.customer_name, 'Customer') AS party_name,
			       COALESCE(NULLIF(a.account_name,''), spr.payment_type, 'Cash') AS acc_name,
			       UPPER(COALESCE(spr.payment_type, 'CASH')) AS pay_type,
			       spr.payment AS amount, COALESCE(spr.payment_note, '') AS note
			FROM db_salespaymentsreturn spr
			LEFT JOIN ac_accounts a ON a.id = spr.account_id
			LEFT JOIN db_salesreturn sr ON sr.id = spr.return_id
			LEFT JOIN db_sales s ON s.id = spr.sales_id
			LEFT JOIN db_customers c ON c.id = spr.customer_id
			WHERE spr.store_id = ? AND spr.payment <> 0 AND (sr.id IS NULL OR COALESCE(sr.return_status, 'Return') <> 'Cancel') {$spr_date_sql} {$seg_s_sql} {$spr_extra_sql}
			ORDER BY spr.payment_date DESC, spr.id DESC LIMIT 30
		", $bind_dates)->result();

		$pp_tx = $this->db->query("
			SELECT pp.payment_date AS tx_date, pp.id AS tx_id, 'Supplier Purchase Pay' AS tx_kind, 'out' AS dir,
			       COALESCE(p.purchase_code, pp.payment_code) AS ref_code, pp.purchase_id AS ref_id,
			       COALESCE(sup.supplier_name, 'Supplier') AS party_name,
			       COALESCE(NULLIF(a.account_name,''), pp.payment_type, 'Cash') AS acc_name,
			       UPPER(COALESCE(pp.payment_type, 'CASH')) AS pay_type,
			       pp.payment AS amount, COALESCE(pp.payment_note, '') AS note
			FROM db_purchasepayments pp
			LEFT JOIN ac_accounts a ON a.id = pp.account_id
			LEFT JOIN db_purchase p ON p.id = pp.purchase_id
			LEFT JOIN db_suppliers sup ON sup.id = pp.supplier_id
			WHERE pp.store_id = ? AND pp.payment <> 0 {$pp_date_sql} {$seg_p_sql} {$pp_extra_sql}
			ORDER BY pp.payment_date DESC, pp.id DESC LIMIT 40
		", $bind_dates)->result();

		$ppr_tx = $this->db->query("
			SELECT ppr.payment_date AS tx_date, ppr.id AS tx_id, 'Purchase Return Refund' AS tx_kind, 'in' AS dir,
			       COALESCE(pr.return_code, ppr.payment_code) AS ref_code, ppr.purchase_id AS ref_id,
			       COALESCE(sup.supplier_name, 'Supplier') AS party_name,
			       COALESCE(NULLIF(a.account_name,''), ppr.payment_type, 'Cash') AS acc_name,
			       UPPER(COALESCE(ppr.payment_type, 'CASH')) AS pay_type,
			       ppr.payment AS amount, COALESCE(ppr.payment_note, '') AS note
			FROM db_purchasepaymentsreturn ppr
			LEFT JOIN ac_accounts a ON a.id = ppr.account_id
			LEFT JOIN db_purchasereturn pr ON pr.id = ppr.return_id
			LEFT JOIN db_purchase p ON p.id = ppr.purchase_id
			LEFT JOIN db_suppliers sup ON sup.id = ppr.supplier_id
			WHERE ppr.store_id = ? AND ppr.payment <> 0 AND (pr.id IS NULL OR COALESCE(pr.return_status, 'Return') <> 'Cancel') {$ppr_date_sql} {$seg_p_sql} {$ppr_extra_sql}
			ORDER BY ppr.payment_date DESC, ppr.id DESC LIMIT 20
		", $bind_dates)->result();

		$exp_tx = ($f_segment_id > 0) ? array() : $this->db->query("
			SELECT e.expense_date AS tx_date, e.id AS tx_id, 'Store Expense' AS tx_kind, 'out' AS dir,
			       e.expense_code AS ref_code, e.id AS ref_id,
			       COALESCE(NULLIF(e.expense_for,''), 'Shop Expense') AS party_name,
			       COALESCE(NULLIF(a.account_name,''), e.payment_type, 'Cash') AS acc_name,
			       UPPER(COALESCE(e.payment_type, 'CASH')) AS pay_type,
			       e.expense_amt AS amount, COALESCE(e.note, '') AS note
			FROM db_expense e
			LEFT JOIN ac_accounts a ON a.id = e.account_id
			WHERE e.store_id = ? AND e.expense_amt <> 0 {$e_date_sql} {$e_extra_sql}
			ORDER BY e.expense_date DESC, e.id DESC LIMIT 30
		", $bind_dates)->result();

		$tx_log = array_merge($sp_tx, $spr_tx, $pp_tx, $ppr_tx, $exp_tx);
		usort($tx_log, function($a, $b) {
			if ($b->tx_date === $a->tx_date) {
				return ((int)$b->tx_id - (int)$a->tx_id);
			}
			return strcmp((string)$b->tx_date, (string)$a->tx_date);
		});
		$tx_log = array_slice($tx_log, 0, 100);

		// Total Customer & Supplier Outstanding Balances
		$cust_totals = $this->db->query("
			SELECT COALESCE(SUM(sales_due), 0) AS total_sales_due,
			       COALESCE(SUM(opening_balance), 0) AS total_opening_due
			FROM db_customers WHERE store_id = ? AND status = 1
		", array($store_id))->row();

		$sup_totals = $this->db->query("
			SELECT COALESCE(SUM(purchase_due), 0) AS total_purchase_due
			FROM db_suppliers WHERE store_id = ? AND status = 1
		", array($store_id))->row();

		$net_profit = $grand['gross_profit'] - $total_expense - $grand['total_commission'];

		return array(
			'segments'              => $segment_rows,
			'grand'                 => $grand,
			'total_expense'         => $total_expense,
			'expense_count'         => $expense_count,
			'net_profit'            => $net_profit,
			'sr_summary'            => $sr_summary,
			'sales_returns_list'    => $sales_returns_list,
			'pr_summary'            => $pr_summary,
			'purchase_returns_list' => $purchase_returns_list,
			'account_flow'          => $account_flow_list,
			'channel_totals'        => $channel_totals,
			'cashflow_totals'       => $cashflow_totals,
			'tx_log'                => $tx_log,
			'all_segments'          => $all_segments,
			'all_accounts'          => $all_accounts,
			'all_payment_types'     => $all_payment_types,
			'total_sales_due'       => $cust_totals ? (float)$cust_totals->total_sales_due : 0,
			'total_opening_due'     => $cust_totals ? (float)$cust_totals->total_opening_due : 0,
			'total_purchase_due'    => $sup_totals ? (float)$sup_totals->total_purchase_due : 0,
		);
	}

	/**
	 * Segment Monthly Executive Sheet (Matching Owner Printed Report Layout)
	 */
	public function get_owner_segment_sheet($segment_id, $from_date, $to_date) {
		$store_id = (int)get_current_store_id();
		$segment_id = (int)$segment_id;

		// 1. Invoices & Item Qty Breakdown + Cash/Bank/Commission for Period
		$inv_sql = "
			SELECT
				s.id AS sales_id,
				s.sales_code,
				s.sales_date,
				c.id AS customer_id,
				COALESCE(c.customer_name, 'Walk-in Customer') AS customer_name,
				COALESCE(s.grand_total, 0) AS grand_total,
				COALESCE(pay.paid_upto, 0) AS paid_amount,
				GREATEST(COALESCE(s.grand_total, 0) - COALESCE(pay.paid_upto, 0), 0) AS due_amount,
				COALESCE(s.commission_amt, 0) AS commission_amt,
				COALESCE(s.commission_note, '') AS commission_note,
				COALESCE(pay.cash_amt, 0) AS cash_amount,
				COALESCE(pay.bank_amt, 0) AS bank_amount,
				COALESCE(pay.bank_names, '') AS bank_names,
				COALESCE(pay.pay_notes, '') AS payment_notes
			FROM db_sales s
			LEFT JOIN db_customers c ON c.id = s.customer_id
			LEFT JOIN (
				SELECT
					sp.sales_id,
					SUM(sp.payment) AS paid_upto,
					SUM(CASE WHEN UPPER(sp.payment_type) = 'CASH' THEN sp.payment ELSE 0 END) AS cash_amt,
					SUM(CASE WHEN UPPER(sp.payment_type) NOT IN ('CASH', 'DUE') THEN sp.payment ELSE 0 END) AS bank_amt,
					GROUP_CONCAT(DISTINCT CASE WHEN UPPER(sp.payment_type) NOT IN ('CASH', 'DUE') THEN COALESCE(NULLIF(a.account_name, ''), sp.payment_type) ELSE NULL END SEPARATOR ', ') AS bank_names,
					GROUP_CONCAT(DISTINCT NULLIF(TRIM(sp.payment_note), '') SEPARATOR ' | ') AS pay_notes
				FROM db_salespayments sp
				LEFT JOIN ac_accounts a ON a.id = sp.account_id
				WHERE sp.payment_date <= ?
				GROUP BY sp.sales_id
			) pay ON pay.sales_id = s.id
			WHERE s.store_id = ? AND s.sales_status = 'Final' AND s.segment_id = ?
			  AND s.sales_date >= ? AND s.sales_date <= ?
			ORDER BY s.sales_date ASC, s.id ASC
		";
		$invoices = $this->db->query($inv_sql, array($to_date, $store_id, $segment_id, $from_date, $to_date))->result();

		// Fetch line items for all matching invoices in one query
		$items_by_sale = array();
		if (!empty($invoices)) {
			$sids = array_map(function($r) { return (int)$r->sales_id; }, $invoices);
			$id_list = implode(',', $sids);
			$line_rows = $this->db->query("
				SELECT
					si.sales_id,
					i.item_name,
					COALESCE(i.segment_id, 3) AS item_segment_id,
					COALESCE(cat.category_name, '') AS category_name,
					COALESCE(si.sales_qty, 0) AS sales_qty
				FROM db_salesitems si
				JOIN db_items i ON i.id = si.item_id
				LEFT JOIN db_category cat ON cat.id = i.category_id
				WHERE si.sales_id IN ({$id_list})
			")->result();
			foreach ($line_rows as $lr) {
				$items_by_sale[(int)$lr->sales_id][] = $lr;
			}
		}

		// Enrich each invoice with Rotavator blade counts (48, 54, 60, SP) or general Qty/Summary
		foreach ($invoices as &$inv) {
			$q48 = 0; $q54 = 0; $q60 = 0; $qsp = 0; $tot_qty = 0;
			$item_labels = array();
			$lines = isset($items_by_sale[(int)$inv->sales_id]) ? $items_by_sale[(int)$inv->sales_id] : array();
			foreach ($lines as $ln) {
				$q = (float)$ln->sales_qty;
				$nm = $ln->item_name;
				$item_labels[] = $nm . ' (' . rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.') . ')';
				if ($segment_id === 1 && (int)$ln->item_segment_id !== 1) {
					continue; // Spare parts are excluded from Rotavator machine unit counts
				}
				$tot_qty += $q;
				if (preg_match('/\b48\s*blade/i', $nm)) {
					$q48 += $q;
				} elseif (preg_match('/\b54\s*blade/i', $nm)) {
					$q54 += $q;
				} elseif (preg_match('/\b60\s*blade/i', $nm)) {
					$q60 += $q;
				} else {
					$qsp += $q;
				}
			}
			$inv->qty_48 = $q48;
			$inv->qty_54 = $q54;
			$inv->qty_60 = $q60;
			$inv->qty_sp = $qsp;
			$inv->total_qty = $tot_qty;
			$inv->items_summary = implode(', ', $item_labels);
		}
		unset($inv);

		// 2. Customer Due (As of Period End) & Due Collection (In Period)
		$due_rows = $this->db->query("
			SELECT
				c.id AS customer_id,
				c.customer_name,
				COALESCE(d.due_amt, 0) AS due_amount,
				COALESCE(col.due_collected, 0) AS due_collection
			FROM db_customers c
			LEFT JOIN (
				SELECT s.customer_id, SUM(GREATEST(COALESCE(s.grand_total, 0) - COALESCE(pu.paid_upto, 0), 0)) AS due_amt
				FROM db_sales s
				LEFT JOIN (
					SELECT sp.sales_id, SUM(sp.payment) AS paid_upto
					FROM db_salespayments sp
					WHERE sp.payment_date <= ?
					GROUP BY sp.sales_id
				) pu ON pu.sales_id = s.id
				WHERE s.store_id = ? AND s.sales_status = 'Final' AND s.segment_id = ? AND s.sales_date <= ?
				GROUP BY s.customer_id
			) d ON d.customer_id = c.id
			LEFT JOIN (
				SELECT sp.customer_id, SUM(sp.payment) AS due_collected
				FROM db_salespayments sp
				INNER JOIN db_sales s ON s.id = sp.sales_id
				WHERE s.store_id = ? AND s.segment_id = ?
				  AND sp.payment_date >= ? AND sp.payment_date <= ?
				  AND s.sales_date < ?
				  AND UPPER(COALESCE(sp.payment_type, '')) <> 'DUE'
				GROUP BY sp.customer_id
			) col ON col.customer_id = c.id
			WHERE c.store_id = ? AND c.status = 1
			  AND (COALESCE(d.due_amt, 0) > 0 OR COALESCE(col.due_collected, 0) > 0)
			ORDER BY due_amount DESC, c.customer_name ASC
		", array($to_date, $store_id, $segment_id, $to_date, $store_id, $segment_id, $from_date, $to_date, $from_date, $store_id))->result();

		// 3. Segment Stock Summary (Old Stock + Add - Sold = End Period Stock)
		$stock_groups = array();
		if ($segment_id === 1) {
			$group_expr = "CASE
				WHEN i.item_name LIKE '%54 Blade%' THEN '54 Blade'
				WHEN i.item_name LIKE '%48 Blade%' THEN '48 Blade'
				WHEN i.item_name LIKE '%60 Blade%' THEN '60 Blade'
				ELSE 'Special Units (SP)'
			END";
		} else {
			$group_expr = "COALESCE(NULLIF(cat.category_name, ''), 'Uncategorized')";
		}

		$stock_sql = "
			SELECT
				{$group_expr} AS stock_group,
				COALESCE(SUM(
					COALESCE(pur_to.qty, 0) + COALESCE(adj_to.qty, 0) + COALESCE(sret_to.qty, 0)
					- COALESCE(sal_to.qty, 0) - COALESCE(pret_to.qty, 0)
				), 0) AS end_stock,
				COALESCE(SUM(COALESCE(pur_per.qty, 0) + COALESCE(adj_per.qty, 0)), 0) AS added_qty,
				COALESCE(SUM(COALESCE(sal_per.qty, 0)), 0) AS sold_qty
			FROM db_items i
			LEFT JOIN db_category cat ON cat.id = i.category_id
			LEFT JOIN (SELECT pi.item_id, SUM(pi.purchase_qty) AS qty FROM db_purchaseitems pi JOIN db_purchase p ON p.id=pi.purchase_id WHERE p.purchase_date <= ? GROUP BY pi.item_id) pur_to ON pur_to.item_id = i.id
			LEFT JOIN (SELECT sai.item_id, SUM(sai.adjustment_qty) AS qty FROM db_stockadjustmentitems sai JOIN db_stockadjustment sa ON sa.id=sai.adjustment_id WHERE sai.status=1 AND sa.adjustment_date <= ? GROUP BY sai.item_id) adj_to ON adj_to.item_id = i.id
			LEFT JOIN (SELECT sri.item_id, SUM(sri.return_qty) AS qty FROM db_salesitemsreturn sri JOIN db_salesreturn sr ON sr.id=sri.return_id WHERE sr.return_date <= ? GROUP BY sri.item_id) sret_to ON sret_to.item_id = i.id
			LEFT JOIN (SELECT si.item_id, SUM(si.sales_qty) AS qty FROM db_salesitems si JOIN db_sales s ON s.id=si.sales_id WHERE s.sales_status='Final' AND s.sales_date <= ? GROUP BY si.item_id) sal_to ON sal_to.item_id = i.id
			LEFT JOIN (SELECT pir.item_id, SUM(pir.return_qty) AS qty FROM db_purchaseitemsreturn pir JOIN db_purchasereturn pr ON pr.id=pir.return_id WHERE pr.return_date <= ? GROUP BY pir.item_id) pret_to ON pret_to.item_id = i.id
			LEFT JOIN (SELECT pi.item_id, SUM(pi.purchase_qty) AS qty FROM db_purchaseitems pi JOIN db_purchase p ON p.id=pi.purchase_id WHERE p.purchase_date >= ? AND p.purchase_date <= ? GROUP BY pi.item_id) pur_per ON pur_per.item_id = i.id
			LEFT JOIN (SELECT sai.item_id, SUM(sai.adjustment_qty) AS qty FROM db_stockadjustmentitems sai JOIN db_stockadjustment sa ON sa.id=sai.adjustment_id WHERE sai.status=1 AND sa.adjustment_date >= ? AND sa.adjustment_date <= ? GROUP BY sai.item_id) adj_per ON adj_per.item_id = i.id
			LEFT JOIN (SELECT si.item_id, SUM(si.sales_qty) AS qty FROM db_salesitems si JOIN db_sales s ON s.id=si.sales_id WHERE s.sales_status='Final' AND s.sales_date >= ? AND s.sales_date <= ? GROUP BY si.item_id) sal_per ON sal_per.item_id = i.id
			WHERE i.store_id = ? AND i.status = 1 AND i.segment_id = ?
			GROUP BY stock_group
			HAVING end_stock <> 0 OR added_qty <> 0 OR sold_qty <> 0
			ORDER BY sold_qty DESC, end_stock DESC
			LIMIT 25
		";
		$stock_rows = $this->db->query($stock_sql, array(
			$to_date, $to_date, $to_date, $to_date, $to_date,
			$from_date, $to_date, $from_date, $to_date, $from_date, $to_date,
			$store_id, $segment_id
		))->result();

		foreach ($stock_rows as &$sr) {
			$sr->old_stock = (float)$sr->end_stock - (float)$sr->added_qty + (float)$sr->sold_qty;
		}
		unset($sr);

		// 4. Opening / Prior Balance Due Customers (Net of opening-balance payments up to period end)
		$opening_due_rows = $this->db->query("
			SELECT
				c.customer_name,
				COALESCE(NULLIF(TRIM(c.city), ''), NULLIF(TRIM(c.address), ''), '-') AS location,
				COALESCE(c.opening_balance, 0) AS initial_opening,
				COALESCE(op.paid_opening, 0) AS opening_paid,
				GREATEST(COALESCE(c.opening_balance, 0) - COALESCE(op.paid_opening, 0), 0) AS opening_due
			FROM db_customers c
			LEFT JOIN (
				SELECT sp.customer_id, SUM(sp.payment) AS paid_opening
				FROM db_salespayments sp
				WHERE sp.sales_id IS NULL AND sp.payment_date <= ?
				GROUP BY sp.customer_id
			) op ON op.customer_id = c.id
			WHERE c.store_id = ? AND c.status = 1 AND COALESCE(c.opening_balance, 0) > 0
			HAVING opening_due > 0
			ORDER BY opening_due DESC, c.customer_name ASC
			LIMIT 50
		", array($to_date, $store_id))->result();

		return array(
			'invoices'         => $invoices,
			'due_rows'         => $due_rows,
			'stock_rows'       => $stock_rows,
			'opening_due_rows' => $opening_due_rows,
		);
	}

}
