<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Broken_sets extends MY_Controller {

	public function __construct() {
		parent::__construct();
		$this->load_global();
		$this->load->model('pos_model');
	}

	public function index() {
		$this->permission_check('broken_sets_view');
		$data = $this->data;
		$data['page_title'] = 'Broken Sets Management';

		$store_id = get_current_store_id();

		// Live counts
		$this->db->where('store_id', $store_id);
		$this->db->where('status', 'Incomplete');
		$data['incomplete_count'] = $this->db->count_all_results('db_broken_sets');

		$q_loose = $this->db->query("SELECT COALESCE(SUM(remaining_loose_qty), 0) AS tot_loose FROM db_broken_sets WHERE store_id = ? AND status = 'Incomplete'", array($store_id))->row();
		$data['total_loose_units'] = (float)$q_loose->tot_loose;

		$this->db->where('store_id', $store_id);
		$this->db->where('status', 'Reassembled');
		$data['reassembled_count'] = $this->db->count_all_results('db_broken_sets');

		$this->load->view('broken-sets', $data);
	}

	public function get_list() {
		$this->permission_check('broken_sets_view');
		$store_id = get_current_store_id();
		$status = $this->input->post('status'); // 'Incomplete', 'Reassembled', ''
		$item_id = (int)$this->input->post('item_id');

		$sql = "
			SELECT 
				bs.*,
				i.item_code,
				i.item_name,
				i.stock AS current_item_stock,
				COALESCE(c.customer_name, bs.customer_name, 'Walk-in customer') AS cust_name,
				COALESCE(c.mobile, '-') AS cust_mobile
			FROM db_broken_sets bs
			INNER JOIN db_items i ON i.id = bs.item_id
			LEFT JOIN db_customers c ON c.id = bs.customer_id
			WHERE bs.store_id = ?
		";
		$binds = array($store_id);

		if (!empty($status)) {
			$sql .= " AND bs.status = ?";
			$binds[] = $status;
		}
		if ($item_id > 0) {
			$sql .= " AND bs.item_id = ?";
			$binds[] = $item_id;
		}

		$sql .= " ORDER BY bs.id DESC";
		$rows = $this->db->query($sql, $binds)->result();

		$data = array();
		$sl = 1;
		foreach ($rows as $r) {
			$missing_qty = max(0, (float)$r->full_set_qty - (float)$r->remaining_loose_qty);
			
			$status_badge = ($r->status === 'Incomplete') 
				? '<span class="label label-warning" style="font-size:12px;"><i class="fa fa-clock-o"></i> Incomplete (Broken)</span>' 
				: '<span class="label label-success" style="font-size:12px;"><i class="fa fa-check-circle"></i> Reassembled (Full Set)</span>';

			$carton_display = '<strong>' . htmlspecialchars($r->carton_no) . '</strong>';
			if ($r->is_auto_carton == 1) {
				$carton_display .= ' <span class="label label-default" style="font-size:10px;">Auto Code</span>';
			} else {
				$carton_display .= ' <span class="label label-info" style="font-size:10px;">Box No.</span>';
			}

			// Product to Add (Specification of what exact item & quantity is required to complete the set)
			if ($r->status === 'Incomplete') {
				$product_to_add = '<span class="label label-danger" style="font-size:11px; padding:3px 7px;"><i class="fa fa-plus-circle"></i> +' . $missing_qty . ' Pcs Required</span><br><strong style="color:#2c3e50; font-size:13px;">' . htmlspecialchars($r->item_name) . '</strong><br><small class="text-muted">Code: ' . htmlspecialchars($r->item_code) . '</small>';
			} else {
				$product_to_add = '<span class="label label-success" style="font-size:11px; padding:3px 7px;"><i class="fa fa-check"></i> ' . (float)$r->reassembled_qty_added . ' Pcs Added</span><br><span class="text-muted">' . htmlspecialchars($r->item_name) . '</span><br><small class="text-muted">Code: ' . htmlspecialchars($r->item_code) . '</small>';
			}

			$action_btn = '';
			if ($r->status === 'Incomplete') {
				$action_btn = '<button type="button" class="btn btn-sm btn-success btn-flat btn-reassemble" data-id="' . $r->id . '" data-carton="' . htmlspecialchars($r->carton_no) . '" data-missing="' . $missing_qty . '" data-name="' . htmlspecialchars($r->item_name) . '">
					<i class="fa fa-plus-circle"></i> +' . $missing_qty . ' Pcs Reassemble Set
				</button>';
			} else {
				$action_btn = '<small class="text-muted"><i class="fa fa-check"></i> ' . show_date($r->reassembled_date) . ' (' . htmlspecialchars($r->reassembled_by) . ')</small>';
			}

			$sales_link = !empty($r->sales_code) ? '<span class="text-blue">' . htmlspecialchars($r->sales_code) . '</span>' : '-';

			$customer_html = '';
			if (!empty($r->sales_id)) {
				$customer_html .= '<a href="javascript:void(0)" class="btn-view-memo" data-sales-id="' . $r->sales_id . '" data-sales-code="' . htmlspecialchars($r->sales_code) . '" style="cursor:pointer; font-weight:700; color:#0d6efd; text-decoration:underline;" title="Click to view sales invoice memo">';
				$customer_html .= '<i class="fa fa-user-circle"></i> ' . htmlspecialchars($r->cust_name);
				$customer_html .= '</a>';
				if (!empty($r->sales_code)) {
					$customer_html .= '<br><a href="javascript:void(0)" class="btn-view-memo label label-primary" data-sales-id="' . $r->sales_id . '" data-sales-code="' . htmlspecialchars($r->sales_code) . '" style="cursor:pointer; display:inline-block; margin-top:4px; font-size:11px; padding:3px 7px;" title="Click to view memo">';
					$customer_html .= '<i class="fa fa-file-text-o"></i> Memo: ' . htmlspecialchars($r->sales_code);
					$customer_html .= '</a>';
				}
			} else {
				$customer_html .= '<strong>' . htmlspecialchars($r->cust_name) . '</strong>';
			}
			if (!empty($r->cust_mobile) && $r->cust_mobile !== '-') {
				$customer_html .= '<br><small class="text-muted"><i class="fa fa-phone"></i> ' . htmlspecialchars($r->cust_mobile) . '</small>';
			}

			$data[] = array(
				'sl'                   => $sl++,
				'id'                   => $r->id,
				'item_info'            => '<strong>' . htmlspecialchars($r->item_name) . '</strong><br><small class="text-muted">Code: ' . htmlspecialchars($r->item_code) . '</small>',
				'carton_no'            => $carton_display,
				'product_to_add'       => $product_to_add,
				'full_set_qty'         => (float)$r->full_set_qty,
				'broken_qty'           => (float)$r->broken_qty,
				'remaining_loose_qty'  => '<span class="text-bold text-yellow" style="font-size:14px;">' . (float)$r->remaining_loose_qty . ' Pcs</span>',
				'missing_qty'          => '<span class="text-bold text-danger" style="font-size:14px;">' . $missing_qty . ' Pcs</span>',
				'customer'             => $customer_html,
				'sales_code'           => $sales_link,
				'break_date'           => show_date($r->break_date) . '<br><small class="text-muted">By: ' . htmlspecialchars($r->break_by) . '</small>',
				'status'               => $status_badge,
				'action'               => $action_btn
			);
		}

		echo json_encode(array('data' => $data));
	}

	public function reassemble_set() {
		if (!$this->permissions('broken_sets_reassemble')) {
			echo json_encode(array('status' => 'failed', 'message' => 'You do not have permission to reassemble broken sets.'));
			return;
		}
		$id = (int)$this->input->post('id');
		$store_id = get_current_store_id();

		$row = $this->db->get_where('db_broken_sets', array('id' => $id, 'store_id' => $store_id, 'status' => 'Incomplete'))->row();
		if (!$row) {
			echo json_encode(array('status' => 'failed', 'message' => 'Broken set record not found or already reassembled.'));
			return;
		}

		$item_id = (int)$row->item_id;
		$missing_qty = max(0, (float)$row->full_set_qty - (float)$row->remaining_loose_qty);
		$carton_no = $row->carton_no;
		$user = $this->session->userdata('inv_username');
		$warehouse_id = $row->warehouse_id ? $row->warehouse_id : $this->session->userdata('warehouse_id');

		// 1. Insert Stock Adjustment to increase full set stock by +1
		$ref_no = 'ADJ-SET-' . date('YmdHis');
		$adj_entry = array(
			'store_id'         => $store_id,
			'warehouse_id'     => $warehouse_id,
			'reference_no'     => $ref_no,
			'adjustment_date'  => date('Y-m-d'),
			'adjustment_note'  => "Broken Set Reassembled: Carton #{$carton_no} completed with +{$missing_qty} loose units",
			'created_date'     => date('Y-m-d'),
			'created_time'     => date('H:i:s'),
			'created_by'       => $user,
			'system_ip'        => $this->input->ip_address(),
			'system_name'      => gethostname(),
			'status'           => 1
		);
		$this->db->insert('db_stockadjustment', $adj_entry);
		$adj_id = $this->db->insert_id();

		$adj_item_entry = array(
			'store_id'        => $store_id,
			'warehouse_id'    => $warehouse_id,
			'adjustment_id'   => $adj_id,
			'item_id'         => $item_id,
			'adjustment_qty'  => 1.00, // +1 Full complete set
			'status'          => 1,
			'description'     => "Carton #{$carton_no} Reassembled"
		);
		$this->db->insert('db_stockadjustmentitems', $adj_item_entry);

		// 2. Update stock of item
		$this->pos_model->update_items_quantity($item_id);

		// 3. Mark broken set as Reassembled
		$this->db->where('id', $id);
		$this->db->update('db_broken_sets', array(
			'status'                => 'Reassembled',
			'reassembled_date'      => date('Y-m-d H:i:s'),
			'reassembled_by'        => $user,
			'reassembled_qty_added' => $missing_qty,
			'note'                  => trim($row->note . "\nReassembled on " . date('d-m-Y H:i') . " by " . $user)
		));

		log_pos_notification(array(
			'store_id' => $store_id,
			'category' => 'broken_set',
			'title'    => 'Broken Set Reassembled (Carton #' . $carton_no . ')',
			'message'  => '+1 Full set returned to inventory (+' . $missing_qty . ' loose pcs completed).',
			'link_url' => 'broken_sets',
			'icon'     => 'fa-cubes',
			'color'    => 'green',
			'ref_type' => 'db_broken_sets_reassemble',
			'ref_id'   => (int)$id,
		));

		echo json_encode(array(
			'status'  => 'success',
			'message' => "Carton #{$carton_no} successfully reassembled into a complete set! +1 Full set added to inventory."
		));
	}

	public function get_open_count() {
		if (!$this->permissions('broken_sets_view')) {
			echo json_encode(array('count' => 0));
			return;
		}
		$store_id = get_current_store_id();
		$this->db->where('store_id', $store_id);
		$this->db->where('status', 'Incomplete');
		$count = $this->db->count_all_results('db_broken_sets');
		echo json_encode(array('count' => (int)$count));
	}

	public function view_memo_modal($sales_id) {
		$this->permission_check('broken_sets_view');
		$store_id = get_current_store_id();
		$sales_id = (int)$sales_id;

		$q_sale = $this->db->query("
			SELECT s.*, 
			       COALESCE(c.customer_name, 'Walk-in customer') as customer_name,
			       COALESCE(c.mobile, '-') as mobile,
			       COALESCE(c.address, '-') as address
			FROM db_sales s
			LEFT JOIN db_customers c ON c.id = s.customer_id
			WHERE s.id = ? AND s.store_id = ?
		", array($sales_id, $store_id));

		if ($q_sale->num_rows() == 0) {
			echo '<div class="alert alert-warning" style="margin:20px;"><i class="fa fa-exclamation-triangle"></i> Sorry, invoice memo record not found.</div>';
			return;
		}

		$sale = $q_sale->row();

		// Fetch items in this sale
		$q_items = $this->db->query("
			SELECT si.*, i.item_name, i.item_code
			FROM db_salesitems si
			INNER JOIN db_items i ON i.id = si.item_id
			WHERE si.sales_id = ?
		", array($sales_id))->result();

		// Check if there was broken set record for this sale
		$broken_items = array();
		$q_bs = $this->db->query("SELECT item_id, broken_qty, carton_no FROM db_broken_sets WHERE sales_id = ?", array($sales_id))->result();
		foreach ($q_bs as $bs) {
			$broken_items[$bs->item_id] = $bs;
		}

		// Store details
		$store = $this->db->query("SELECT * FROM db_store WHERE id = ?", array($store_id))->row();
		?>
		<div style="padding:15px 20px; font-family:'Segoe UI', Tahoma, sans-serif; color:#222;">
			<!-- Invoice Header Banner -->
			<div class="row" style="border-bottom: 2px solid #3c8dbc; padding-bottom: 12px; margin-bottom: 15px;">
				<div class="col-xs-7">
					<h3 style="margin:0 0 5px 0; color:#3c8dbc; font-weight:700;">
						<i class="fa fa-file-text-o"></i> Sales Memo / Invoice
					</h3>
					<span style="font-size:14px; font-weight:600; color:#555;">
						Invoice No: <span class="label label-primary" style="font-size:13px;"><?= htmlspecialchars($sale->sales_code); ?></span>
					</span>
					<div style="font-size:12px; color:#777; margin-top:4px;">
						Date: <strong><?= show_date($sale->sales_date); ?></strong> | Time: <strong><?= htmlspecialchars($sale->created_time); ?></strong>
					</div>
					<div style="font-size:12px; color:#777;">
						Sales By: <strong><?= htmlspecialchars($sale->created_by); ?></strong>
					</div>
				</div>
				<div class="col-xs-5 text-right">
					<h4 style="margin:0 0 4px 0; font-weight:700; color:#333;"><?= htmlspecialchars($store->store_name); ?></h4>
					<p style="margin:0; font-size:12px; color:#666;">
						<?= !empty($store->address) ? htmlspecialchars($store->address) . '<br>' : ''; ?>
						<?= !empty($store->mobile) ? 'Phone: ' . htmlspecialchars($store->mobile) : ''; ?>
					</p>
				</div>
			</div>

			<!-- Customer Info Box -->
			<div class="row" style="background:#f9fbfd; border:1px solid #e1e8ed; border-radius:4px; padding:10px 15px; margin-bottom:15px;">
				<div class="col-sm-6">
					<div style="font-size:11px; text-transform:uppercase; color:#888; font-weight:600;">Customer Information:</div>
					<div style="font-size:15px; font-weight:700; color:#1a3d60;">
						<i class="fa fa-user"></i> <?= htmlspecialchars($sale->customer_name); ?>
					</div>
					<div style="font-size:12px; color:#555;">
						<i class="fa fa-phone"></i> Mobile: <?= !empty($sale->mobile) ? htmlspecialchars($sale->mobile) : 'N/A'; ?>
					</div>
				</div>
				<div class="col-sm-6 text-right">
					<div style="font-size:11px; text-transform:uppercase; color:#888; font-weight:600;">Payment Status:</div>
					<div>
						<?php if ($sale->payment_status == 'Paid'): ?>
							<span class="label label-success" style="font-size:13px;"><i class="fa fa-check-circle"></i> Paid</span>
						<?php elseif ($sale->payment_status == 'Unpaid'): ?>
							<span class="label label-danger" style="font-size:13px;"><i class="fa fa-exclamation-circle"></i> Unpaid</span>
						<?php else: ?>
							<span class="label label-warning" style="font-size:13px;"><?= htmlspecialchars($sale->payment_status); ?></span>
						<?php endif; ?>
					</div>
					<?php if (!empty($sale->address) && $sale->address !== '-'): ?>
						<div style="font-size:12px; color:#666; margin-top:4px;">
							Address: <?= htmlspecialchars($sale->address); ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Items Table -->
			<div class="table-responsive">
				<table class="table table-bordered table-striped" style="margin-bottom:15px; font-size:13px;">
					<thead>
						<tr style="background:#3c8dbc; color:#fff;">
							<th width="5%" class="text-center">#</th>
							<th width="45%">Item Name & Details</th>
							<th width="15%" class="text-center">Quantity (Qty)</th>
							<th width="15%" class="text-right">Unit Price</th>
							<th width="20%" class="text-right">Subtotal</th>
						</tr>
					</thead>
					<tbody>
						<?php 
						$sl = 1;
						foreach ($q_items as $item): 
							$is_broken = isset($broken_items[$item->item_id]);
						?>
						<tr <?= $is_broken ? 'style="background-color:#fff9e6;"' : ''; ?>>
							<td class="text-center"><?= $sl++; ?></td>
							<td>
								<strong><?= htmlspecialchars($item->item_name); ?></strong>
								<br><small class="text-muted">Code: <?= htmlspecialchars($item->item_code); ?></small>
								<?php if ($is_broken): ?>
									<span class="label label-warning pull-right" style="font-size:11px; margin-top:2px;">
										<i class="fa fa-puzzle-piece"></i> Broken Set (Loose Sold: <?= (float)$broken_items[$item->item_id]->broken_qty; ?> Pcs | Carton #<?= htmlspecialchars($broken_items[$item->item_id]->carton_no); ?>)
									</span>
								<?php endif; ?>
							</td>
							<td class="text-center" style="font-weight:700; font-size:14px;">
								<?= (float)$item->sales_qty; ?>
							</td>
							<td class="text-right"><?= store_number_format($item->price_per_unit); ?></td>
							<td class="text-right" style="font-weight:700;"><?= store_number_format($item->total_cost); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<!-- Totals Summary -->
			<div class="row">
				<div class="col-xs-7">
					<?php if (!empty($sale->sales_note)): ?>
						<div class="well well-sm" style="font-size:12px; margin-bottom:0;">
							<strong>Note / Remarks:</strong> <?= nl2br(htmlspecialchars($sale->sales_note)); ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="col-xs-5">
					<table class="table table-condensed" style="font-size:13px; margin-bottom:0;">
						<tr>
							<td class="text-right" style="border:none;"><strong>Subtotal:</strong></td>
							<td class="text-right" style="border:none; width:40%;"><?= store_number_format($sale->subtotal); ?></td>
						</tr>
						<?php if ((float)$sale->tot_discount_to_all_amt > 0): ?>
						<tr>
							<td class="text-right text-success"><strong>Discount:</strong></td>
							<td class="text-right text-success"><?= store_number_format($sale->tot_discount_to_all_amt); ?></td>
						</tr>
						<?php endif; ?>
						<tr style="font-size:15px; border-top:2px solid #333; background:#f5f5f5;">
							<td class="text-right"><strong>Grand Total:</strong></td>
							<td class="text-right"><strong><?= store_number_format($sale->grand_total); ?></strong></td>
						</tr>
						<tr>
							<td class="text-right text-green"><strong>Paid Amount:</strong></td>
							<td class="text-right text-green"><strong><?= store_number_format($sale->paid_amount); ?></strong></td>
						</tr>
						<?php 
						$due = max(0, (float)$sale->grand_total - (float)$sale->paid_amount);
						if ($due > 0):
						?>
						<tr style="color:#d9534f; font-size:14px;">
							<td class="text-right"><strong>Due Balance:</strong></td>
							<td class="text-right"><strong><?= store_number_format($due); ?></strong></td>
						</tr>
						<?php endif; ?>
					</table>
				</div>
			</div>
		</div>
		<?php
	}
}
