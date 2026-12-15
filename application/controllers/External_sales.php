<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class External_sales extends MY_Controller {

	public function __construct() {
		parent::__construct();
		$this->load_global();
	}

	private function _can_manage_settlement() {
		return $this->permissions('external_sales_settle');
	}

	private function _compute_metrics($rows) {
		$tot_qty = 0.0;
		$tot_sale = 0.0;
		$tot_cost = 0.0;
		$tot_profit = 0.0;
		$custom_cost_cnt = 0;
		$default_cost_cnt = 0;

		$tot_shop_paid = 0.0;
		$tot_shop_due = 0.0;
		$paid_entries = 0;
		$due_entries = 0;
		$partial_entries = 0;

		$paid_shops = array();
		$due_shops = array();
		$all_shops = array();
		$invoices = array();
		$items = array();

		foreach ($rows as $r) {
			$qty = (float)$r->qty;
			$sale_amt = (float)$r->total_sale_amount;
			$master_unit_cost = (float)($r->master_unit_cost ?? 0);
			$has_custom_cost = ($r->unit_external_cost !== null && $r->total_external_cost !== null);

			$eff_unit_cost = $has_custom_cost ? (float)$r->unit_external_cost : $master_unit_cost;
			$eff_total_cost = $has_custom_cost ? (float)$r->total_external_cost : round($eff_unit_cost * $qty, 4);

			if ($has_custom_cost) { $custom_cost_cnt++; } else { $default_cost_cnt++; }

			$tot_qty += $qty;
			$tot_sale += $sale_amt;
			$tot_cost += $eff_total_cost;
			$tot_profit += ($sale_amt - $eff_total_cost);

			$shop_stat = !empty($r->supplier_payment_status) ? $r->supplier_payment_status : 'Unpaid';
			$shop_paid = (float)$r->supplier_paid_amount;
			$shop_due  = ($shop_stat === 'Paid') ? 0.0 : max(0.0, $eff_total_cost - $shop_paid);

			$tot_shop_paid += $shop_paid;
			$tot_shop_due  += $shop_due;

			$shop_key_raw = trim((string)($r->external_source ?? ''));
			$shop_key = ($shop_key_raw !== '') ? strtolower($shop_key_raw) : ('__bill_' . (int)$r->sales_id);
			$all_shops[$shop_key] = true;

			if ($shop_stat === 'Paid') {
				$paid_entries++;
				$paid_shops[$shop_key] = true;
			} elseif ($shop_stat === 'Partial') {
				$partial_entries++;
				$due_entries++;
				if ($shop_paid > 0) { $paid_shops[$shop_key] = true; }
				$due_shops[$shop_key] = true;
			} else {
				$due_entries++;
				$due_shops[$shop_key] = true;
			}

			$invoices[(int)$r->sales_id] = true;
			$items[(int)$r->item_id] = true;
		}

		return array(
			'total_rows'       => count($rows),
			'total_items'      => count($items),
			'total_invoices'   => count($invoices),
			'total_shops'      => count($all_shops),
			'qty'              => format_qty($tot_qty),
			'sale'             => store_number_format($tot_sale),
			'cost'             => store_number_format($tot_cost),
			'profit'           => store_number_format($tot_profit),
			'custom_cost_cnt'  => $custom_cost_cnt,
			'default_cost_cnt' => $default_cost_cnt,
			'shop_paid'        => store_number_format($tot_shop_paid),
			'shop_due'         => store_number_format($tot_shop_due),
			'paid_entries'     => $paid_entries,
			'due_entries'      => $due_entries,
			'partial_entries'  => $partial_entries,
			'paid_shops_cnt'   => count($paid_shops),
			'due_shops_cnt'    => count($due_shops),
		);
	}

	public function index() {
		$this->permission_check('external_sales_view');
		$data = $this->data;
		$data['page_title'] = 'Outside / Zero-Stock Sales';
		$data['can_manage_settlement'] = $this->_can_manage_settlement();
		$store_id = get_current_store_id();

		$all_rows = $this->db->query("
			SELECT
				es.*,
				COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) AS master_unit_cost
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			WHERE es.store_id = ?
		", array($store_id))->result();

		$data['metrics'] = $this->_compute_metrics($all_rows);
		$data['customers_list'] = $this->db->query("
			SELECT DISTINCT COALESCE(es.customer_id, 0) AS cid, COALESCE(c.customer_name, es.customer_name, 'Walk-in customer') AS cname
			FROM db_external_sales es
			LEFT JOIN db_customers c ON c.id = es.customer_id
			WHERE es.store_id = ?
			ORDER BY cname ASC
		", array($store_id))->result();
		$data['items_list'] = $this->db->query("
			SELECT DISTINCT es.item_id, COALESCE(i.item_name, es.item_name) AS iname
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			WHERE es.store_id = ?
			ORDER BY iname ASC
		", array($store_id))->result();
		$data['segments_list'] = $this->db->where('status', 1)->order_by('id', 'ASC')->get('db_product_segment')->result();

		$this->load->view('external-sales', $data);
	}

	private function _build_filtered_query($post) {
		$store_id = get_current_store_id();
		$where = " WHERE es.store_id = ?";
		$binds = array($store_id);

		$from_date   = !empty($post['from_date']) ? system_fromatted_date($post['from_date']) : '';
		$to_date     = !empty($post['to_date']) ? system_fromatted_date($post['to_date']) : '';
		$customer_id = isset($post['customer_id']) && $post['customer_id'] !== '' ? (int)$post['customer_id'] : -1;
		$item_id     = isset($post['item_id']) && $post['item_id'] !== '' ? (int)$post['item_id'] : 0;
		$segment_id  = isset($post['segment_id']) && $post['segment_id'] !== '' ? (int)$post['segment_id'] : 0;
		$pay_status  = isset($post['payment_status']) ? trim((string)$post['payment_status']) : '';
		$shop_status = isset($post['supplier_payment_status']) ? trim((string)$post['supplier_payment_status']) : '';

		if (!empty($from_date) && $from_date !== '1970-01-01') {
			$where .= " AND es.sales_date >= ?";
			$binds[] = $from_date;
		}
		if (!empty($to_date) && $to_date !== '1970-01-01') {
			$where .= " AND es.sales_date <= ?";
			$binds[] = $to_date;
		}
		if ($customer_id >= 0) {
			if ($customer_id === 0) {
				$where .= " AND (es.customer_id IS NULL OR es.customer_id = 1)";
			} else {
				$where .= " AND es.customer_id = ?";
				$binds[] = $customer_id;
			}
		}
		if ($item_id > 0) {
			$where .= " AND es.item_id = ?";
			$binds[] = $item_id;
		}
		if ($segment_id > 0) {
			$where .= " AND es.segment_id = ?";
			$binds[] = $segment_id;
		}
		if ($pay_status !== '') {
			$where .= " AND COALESCE(s.payment_status, es.payment_status) = ?";
			$binds[] = $pay_status;
		}
		if ($shop_status !== '') {
			$where .= " AND es.supplier_payment_status = ?";
			$binds[] = $shop_status;
		}

		return array($where, $binds);
	}

	public function get_list() {
		$this->permission_check('external_sales_view');
		list($where, $binds) = $this->_build_filtered_query($_POST);
		$can_manage = $this->_can_manage_settlement();

		$sql = "
			SELECT
				es.*,
				COALESCE(i.item_name, es.item_name) AS live_item_name,
				COALESCE(i.item_code, es.item_code) AS live_item_code,
				COALESCE(i.stock, 0) AS current_own_stock,
				COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) AS master_unit_cost,
				COALESCE(c.customer_name, es.customer_name, 'Walk-in customer') AS live_cust_name,
				COALESCE(c.mobile, '-') AS cust_mobile,
				COALESCE(s.sales_code, es.sales_code) AS live_sales_code,
				COALESCE(s.payment_status, es.payment_status, 'Unpaid') AS live_payment_status,
				COALESCE(seg.segment_name, '-') AS segment_name
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			LEFT JOIN db_customers c ON c.id = es.customer_id
			LEFT JOIN db_sales s ON s.id = es.sales_id
			LEFT JOIN db_product_segment seg ON seg.id = es.segment_id
			{$where}
			ORDER BY es.id DESC
		";
		$rows = $this->db->query($sql, $binds)->result();
		$metrics = $this->_compute_metrics($rows);

		$data = array();
		$sl = 1;

		foreach ($rows as $r) {
			$qty = (float)$r->qty;
			$sale_amt = (float)$r->total_sale_amount;
			$master_unit_cost = (float)$r->master_unit_cost;
			$has_custom_cost = ($r->unit_external_cost !== null && $r->total_external_cost !== null);

			$eff_unit_cost = $has_custom_cost ? (float)$r->unit_external_cost : $master_unit_cost;
			$eff_total_cost = $has_custom_cost ? (float)$r->total_external_cost : round($eff_unit_cost * $qty, 4);
			$profit_val = $sale_amt - $eff_total_cost;

			$shop_stat = $r->supplier_payment_status ?: 'Unpaid';
			$shop_paid = (float)$r->supplier_paid_amount;
			$shop_due  = ($shop_stat === 'Paid') ? 0.0 : max(0.0, $eff_total_cost - $shop_paid);

			$p_stat = $r->live_payment_status;
			$badge_cls = 'label-danger';
			if ($p_stat === 'Paid') { $badge_cls = 'label-success'; }
			elseif ($p_stat === 'Partial') { $badge_cls = 'label-warning'; }

			$inv_link = '<a href="javascript:void(0)" class="btn-view-memo text-bold" data-sales-id="' . (int)$r->sales_id . '" style="color:#0d6efd; text-decoration:underline;">'
				. '<i class="fa fa-file-text-o"></i> ' . html_escape($r->live_sales_code) . '</a>'
				. '<br><small class="text-muted">' . show_date($r->sales_date) . '</small>';

			$cust_html = '<a href="javascript:void(0)" class="btn-view-memo text-bold" data-sales-id="' . (int)$r->sales_id . '">'
				. html_escape($r->live_cust_name) . '</a>';
			if (!empty($r->cust_mobile) && $r->cust_mobile !== '-') {
				$cust_html .= '<br><small class="text-muted"><i class="fa fa-phone"></i> ' . html_escape($r->cust_mobile) . '</small>';
			}

			$item_html = '<strong>' . html_escape($r->live_item_name) . '</strong>'
				. '<br><small class="text-muted">Code: ' . html_escape($r->live_item_code)
				. ' | ' . html_escape($r->segment_name)
				. ' | Own Stock: <b>' . format_qty($r->current_own_stock) . '</b></small>';

			$cost_tag = $has_custom_cost
				? '<span class="label label-info">Custom Cost</span>'
				: '<span class="label label-default">Default Item Cost</span>';
			$cost_html = '<strong>' . store_number_format($eff_total_cost) . '</strong>'
				. '<br><small class="text-muted">Unit: ' . store_number_format($eff_unit_cost) . '</small>'
				. '<br>' . $cost_tag;

			$profit_html = '<strong class="' . ($profit_val >= 0 ? 'text-green' : 'text-red') . '">' . store_number_format($profit_val) . '</strong>';

			$source_html = !empty($r->external_source)
				? '<span class="label label-info" style="font-size:11px; white-space:normal; display:inline-block;">' . html_escape($r->external_source) . '</span>'
				: '<span class="text-muted">Not Set</span>';

			$how_sold_html = '<span class="label ' . $badge_cls . '">' . html_escape($p_stat) . '</span>'
				. '<br><small class="text-muted">' . html_escape($r->payment_mode ?: 'Cash / Due') . '</small>';

			$shop_cls = ($shop_stat === 'Paid') ? 'label-success' : (($shop_stat === 'Partial') ? 'label-warning' : 'label-danger');
			$shop_label = ($shop_stat === 'Paid') ? 'Paid to Shop' : (($shop_stat === 'Partial') ? 'Partial Paid' : 'Due to Shop');
			$shop_html = '<span class="label ' . $shop_cls . '">' . $shop_label . '</span>';
			if ($shop_paid > 0) {
				$shop_html .= '<br><small class="text-green">Paid: <b>' . store_number_format($shop_paid) . '</b></small>';
			}
			if ($shop_due > 0) {
				$shop_html .= '<br><small class="text-red">Due: <b>' . store_number_format($shop_due) . '</b></small>';
			}
			if (!empty($r->supplier_paid_date)) {
				$shop_html .= '<br><small class="text-muted">' . show_date($r->supplier_paid_date) . '</small>';
			}
			if (!empty($r->supplier_payment_note)) {
				$shop_html .= '<br><small class="text-info">' . html_escape($r->supplier_payment_note) . '</small>';
			}

			if ($can_manage) {
				$date_val = !empty($r->supplier_paid_date) ? show_date($r->supplier_paid_date) : show_date(date('Y-m-d'));
				$action_html = '<button type="button" class="btn btn-xs btn-primary btn-flat btn-update-settlement"'
					. ' data-id="' . (int)$r->id . '"'
					. ' data-sales-code="' . html_escape($r->live_sales_code) . '"'
					. ' data-item-name="' . html_escape($r->live_item_name) . '"'
					. ' data-qty="' . (float)$qty . '"'
					. ' data-sale-total="' . store_number_format($sale_amt, false) . '"'
					. ' data-unit-cost="' . ($has_custom_cost ? (float)$r->unit_external_cost : '') . '"'
					. ' data-default-unit-cost="' . (float)$master_unit_cost . '"'
					. ' data-source="' . html_escape((string)$r->external_source) . '"'
					. ' data-status="' . html_escape($shop_stat) . '"'
					. ' data-paid="' . (float)$shop_paid . '"'
					. ' data-date="' . html_escape($date_val) . '"'
					. ' data-note="' . html_escape((string)$r->supplier_payment_note) . '"'
					. ' title="Update Shop Cost & Settlement"><i class="fa fa-edit"></i> Update</button>';
				if (!empty($r->supplier_updated_by)) {
					$action_html .= '<br><small class="text-muted">By: ' . html_escape($r->supplier_updated_by) . '</small>';
				}
			} else {
				$action_html = '<span class="text-muted">Admin Only</span>';
			}

			$data[] = array(
				'sl'              => $sl++,
				'invoice_date'    => $inv_link,
				'customer'        => $cust_html,
				'product'         => $item_html,
				'qty'             => '<span class="badge bg-blue" style="font-size:12px;">' . format_qty($qty) . '</span>',
				'sale_amount'     => '<strong>' . store_number_format($sale_amt) . '</strong><br><small class="text-muted">Unit: ' . store_number_format($r->unit_sale_price) . '</small>',
				'ext_cost'        => $cost_html,
				'profit'          => $profit_html,
				'source'          => $source_html,
				'how_sold'        => $how_sold_html,
				'shop_settlement' => $shop_html,
				'action'          => $action_html,
			);
		}

		echo json_encode(array(
			'data'    => $data,
			'metrics' => $metrics,
		));
	}

	public function update_supplier_settlement() {
		if (!$this->_can_manage_settlement()) {
			return $this->output
				->set_status_header(403)
				->set_content_type('application/json')
				->set_output(json_encode(array('status' => 'error', 'message' => 'Only Admin or Store Admin can update shop payment status.')));
		}

		$store_id = get_current_store_id();
		$id = (int)$this->input->post('id');
		$row = $this->db->query("
			SELECT es.*, COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) AS master_unit_cost
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			WHERE es.id = ? AND es.store_id = ?
		", array($id, $store_id))->row();

		if (!$row) {
			echo json_encode(array('status' => 'error', 'message' => 'Outside sale record not found.'));
			return;
		}

		$external_source = trim((string)$this->input->post('external_source', true));
		$external_source = ($external_source !== '') ? $external_source : null;

		$unit_cost_raw = trim((string)$this->input->post('unit_external_cost'));
		$unit_cost = ($unit_cost_raw !== '' && is_numeric($unit_cost_raw)) ? round((float)$unit_cost_raw, 4) : null;
		$total_cost = ($unit_cost !== null) ? round($unit_cost * (float)$row->qty, 4) : null;

		$eff_unit_cost  = ($unit_cost !== null) ? $unit_cost : (float)$row->master_unit_cost;
		$eff_total_cost = ($total_cost !== null) ? $total_cost : round($eff_unit_cost * (float)$row->qty, 4);

		$status = trim((string)$this->input->post('supplier_payment_status'));
		if (!in_array($status, array('Unpaid', 'Partial', 'Paid'), true)) {
			$status = 'Unpaid';
		}

		$paid_amt_raw = trim((string)$this->input->post('supplier_paid_amount'));
		$paid_amt = ($paid_amt_raw !== '' && is_numeric($paid_amt_raw)) ? max(0.0, round((float)$paid_amt_raw, 4)) : 0.0;
		if ($status === 'Unpaid') {
			$paid_amt = 0.0;
		} elseif ($status === 'Paid' && $paid_amt <= 0 && $eff_total_cost > 0) {
			$paid_amt = $eff_total_cost;
		}

		$paid_date_raw = trim((string)$this->input->post('supplier_paid_date'));
		$paid_date = null;
		if ($status !== 'Unpaid' && $paid_date_raw !== '') {
			$conv = system_fromatted_date($paid_date_raw);
			$paid_date = ($conv && $conv !== '1970-01-01') ? $conv : date('Y-m-d');
		} elseif ($status !== 'Unpaid') {
			$paid_date = date('Y-m-d');
		}

		$note = trim((string)$this->input->post('supplier_payment_note', true));
		$note = ($note !== '') ? $note : null;

		$updated_by = (string)($this->session->userdata('inv_username') ?: 'admin');

		$upd = array(
			'external_source'         => $external_source,
			'unit_external_cost'      => $unit_cost,
			'total_external_cost'     => $total_cost,
			'supplier_payment_status' => $status,
			'supplier_paid_amount'    => $paid_amt,
			'supplier_paid_date'      => $paid_date,
			'supplier_payment_note'   => $note,
			'supplier_updated_by'     => $updated_by,
			'supplier_updated_at'     => date('Y-m-d H:i:s'),
		);

		$this->db->where('id', $id)->where('store_id', $store_id)->update('db_external_sales', $upd);

		$si_upd = array(
			'external_source' => $external_source,
			'external_cost'   => $unit_cost,
			'purchase_price'  => $eff_unit_cost,
		);
		$this->db->where('sales_id', (int)$row->sales_id)
			->where('item_id', (int)$row->item_id)
			->where('is_external', 1)
			->update('db_salesitems', $si_upd);

		log_pos_notification(array(
			'store_id' => $store_id,
			'category' => 'settlement',
			'title'    => 'Shop Settlement Updated (' . $row->sales_code . ')',
			'message'  => $row->item_name . ' — ' . ($external_source ?: 'Outside Shop') . ': ' . $status . ' (Paid: ' . store_number_format($paid_amt) . ')',
			'link_url' => 'external_sales',
			'icon'     => 'fa-check-square-o',
			'color'    => ($status === 'Paid') ? 'green' : 'yellow',
			'ref_type' => 'db_external_sales_settlement',
			'ref_id'   => (int)$id,
		));

		echo json_encode(array(
			'status'  => 'success',
			'message' => 'Shop settlement updated for Invoice ' . $row->sales_code . '.',
		));
	}

	public function get_item_customer_summary() {
		$this->permission_check('external_sales_view');
		list($where, $binds) = $this->_build_filtered_query($_POST);

		$sql = "
			SELECT
				es.item_id,
				COALESCE(i.item_name, es.item_name) AS live_item_name,
				COALESCE(i.item_code, es.item_code) AS live_item_code,
				COALESCE(i.stock, 0) AS current_own_stock,
				COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) AS master_unit_cost,
				COALESCE(c.customer_name, es.customer_name, 'Walk-in customer') AS live_cust_name,
				COALESCE(c.mobile, '-') AS cust_mobile,
				es.sales_id,
				COALESCE(s.sales_code, es.sales_code) AS live_sales_code,
				es.qty,
				es.total_sale_amount,
				es.unit_external_cost,
				es.total_external_cost,
				COALESCE(s.payment_status, es.payment_status, 'Unpaid') AS live_payment_status,
				es.payment_mode,
				es.external_source,
				es.supplier_payment_status,
				es.supplier_paid_amount,
				es.sales_date
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			LEFT JOIN db_customers c ON c.id = es.customer_id
			LEFT JOIN db_sales s ON s.id = es.sales_id
			{$where}
			ORDER BY live_item_name ASC, es.id DESC
		";
		$rows = $this->db->query($sql, $binds)->result();

		$grouped = array();
		foreach ($rows as $r) {
			$iid = (int)$r->item_id;
			if (!isset($grouped[$iid])) {
				$grouped[$iid] = array(
					'item_name'   => $r->live_item_name,
					'item_code'   => $r->live_item_code,
					'own_stock'   => (float)$r->current_own_stock,
					'total_qty'   => 0.0,
					'total_sale'  => 0.0,
					'total_cost'  => 0.0,
					'shop_paid'   => 0.0,
					'cust_count'  => array(),
					'inv_count'   => array(),
					'breakdowns'  => array(),
				);
			}
			$qty = (float)$r->qty;
			$eff_cost = ($r->total_external_cost !== null) ? (float)$r->total_external_cost : round((float)$r->master_unit_cost * $qty, 4);

			$grouped[$iid]['total_qty']  += $qty;
			$grouped[$iid]['total_sale'] += (float)$r->total_sale_amount;
			$grouped[$iid]['total_cost'] += $eff_cost;
			$grouped[$iid]['shop_paid']  += (float)$r->supplier_paid_amount;
			$grouped[$iid]['cust_count'][$r->live_cust_name] = true;
			$grouped[$iid]['inv_count'][(int)$r->sales_id] = true;

			$badge_cls = ($r->live_payment_status === 'Paid') ? 'label-success' : (($r->live_payment_status === 'Partial') ? 'label-warning' : 'label-danger');
			$shop_stat = $r->supplier_payment_status ?: 'Unpaid';
			$shop_cls  = ($shop_stat === 'Paid') ? 'label-success' : (($shop_stat === 'Partial') ? 'label-warning' : 'label-danger');
			$shop_txt  = ($shop_stat === 'Paid') ? 'Shop Paid' : (($shop_stat === 'Partial') ? 'Shop Partial' : 'Shop Due');

			$line = '<div style="margin-bottom:4px; padding:4px 7px; background:#f8fafc; border-left:3px solid #3c8dbc; border-radius:2px;">'
				. '<strong>' . html_escape($r->live_cust_name) . '</strong>'
				. ' &mdash; <b>' . format_qty($qty) . ' pcs</b> (' . store_number_format($r->total_sale_amount) . ')'
				. ' <span class="label ' . $badge_cls . '">Cust: ' . html_escape($r->live_payment_status) . '</span>'
				. ' <span class="label ' . $shop_cls . '">' . $shop_txt . '</span>'
				. ' <small class="text-muted">[' . html_escape($r->payment_mode ?: 'Cash / Due') . ']</small>'
				. ' &bull; <a href="javascript:void(0)" class="btn-view-memo" data-sales-id="' . (int)$r->sales_id . '" style="text-decoration:underline;">' . html_escape($r->live_sales_code) . '</a>'
				. ' <small class="text-muted">(' . show_date($r->sales_date) . ')</small>';
			if (!empty($r->external_source)) {
				$line .= ' <small class="text-info">| Shop: ' . html_escape($r->external_source) . '</small>';
			}
			$line .= '</div>';
			$grouped[$iid]['breakdowns'][] = $line;
		}

		$data = array();
		$sl = 1;
		foreach ($grouped as $g) {
			$data[] = array(
				'sl'        => $sl++,
				'product'   => '<strong>' . html_escape($g['item_name']) . '</strong><br><small class="text-muted">Code: ' . html_escape($g['item_code']) . ' | Own Stock: <b>' . format_qty($g['own_stock']) . '</b></small>',
				'total_qty' => '<span class="badge bg-aqua" style="font-size:13px;">' . format_qty($g['total_qty']) . ' pcs</span>',
				'invoices'  => '<b>' . count($g['inv_count']) . '</b> Invoices<br><small class="text-muted">' . count($g['cust_count']) . ' Customer(s)</small>',
				'totals'    => '<strong>Sale: ' . store_number_format($g['total_sale']) . '</strong><br><small class="text-muted">Cost: ' . store_number_format($g['total_cost']) . ' | Paid: ' . store_number_format($g['shop_paid']) . '</small>',
				'customers' => implode('', $g['breakdowns']),
			);
		}

		echo json_encode(array('data' => $data));
	}

	public function get_total_count() {
		if (!$this->permissions('external_sales_view')) {
			echo json_encode(array('count' => 0));
			return;
		}
		$store_id = get_current_store_id();
		$cnt = $this->db->where('store_id', $store_id)->count_all_results('db_external_sales');
		echo json_encode(array('count' => (int)$cnt));
	}

	public function export_csv() {
		$this->permission_check('external_sales_view');
		list($where, $binds) = $this->_build_filtered_query($_GET);
		$sql = "
			SELECT
				es.sales_date,
				COALESCE(s.sales_code, es.sales_code) AS sales_code,
				COALESCE(c.customer_name, es.customer_name, 'Walk-in customer') AS customer_name,
				COALESCE(c.mobile, '') AS mobile,
				COALESCE(i.item_name, es.item_name) AS item_name,
				COALESCE(i.item_code, es.item_code) AS item_code,
				es.qty,
				es.unit_sale_price,
				es.total_sale_amount,
				COALESCE(es.unit_external_cost, NULLIF(i.purchase_price, 0), i.price, 0) AS effective_unit_cost,
				CASE
					WHEN es.total_external_cost IS NOT NULL THEN es.total_external_cost
					ELSE ROUND(COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) * es.qty, 4)
				END AS effective_total_cost,
				CASE WHEN es.unit_external_cost IS NOT NULL THEN 'Custom Cost' ELSE 'Default Item Cost' END AS cost_source,
				es.external_source,
				COALESCE(s.payment_status, es.payment_status, 'Unpaid') AS payment_status,
				es.payment_mode,
				es.supplier_payment_status,
				es.supplier_paid_amount,
				CASE
					WHEN es.supplier_payment_status = 'Paid' THEN 0
					ELSE GREATEST(0, (CASE WHEN es.total_external_cost IS NOT NULL THEN es.total_external_cost ELSE ROUND(COALESCE(NULLIF(i.purchase_price, 0), i.price, 0) * es.qty, 4) END) - es.supplier_paid_amount)
				END AS supplier_due_amount,
				es.supplier_paid_date,
				es.supplier_payment_note,
				es.created_by
			FROM db_external_sales es
			LEFT JOIN db_items i ON i.id = es.item_id
			LEFT JOIN db_customers c ON c.id = es.customer_id
			LEFT JOIN db_sales s ON s.id = es.sales_id
			{$where}
			ORDER BY es.id DESC
		";
		$rows = $this->db->query($sql, $binds)->result_array();

		if (ob_get_level()) { ob_end_clean(); }
		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="outside-sales-report-' . date('Y-m-d') . '.csv"');
		$out = fopen('php://output', 'w');
		fputcsv($out, array('Date', 'Invoice #', 'Customer Name', 'Mobile', 'Item Name', 'Item Code', 'Qty', 'Unit Sale Price', 'Total Sale Amount', 'Effective Unit Cost', 'Effective Total Cost', 'Cost Type', 'Outside Shop', 'Customer Payment Status', 'Customer Payment Mode', 'Shop Settlement Status', 'Shop Paid Amount', 'Shop Due Amount', 'Shop Paid Date', 'Settlement Note', 'Sold By'));
		foreach ($rows as $r) {
			fputcsv($out, $r);
		}
		fclose($out);
		exit();
	}
}
