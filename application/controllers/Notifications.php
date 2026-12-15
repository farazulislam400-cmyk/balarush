<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Notifications extends MY_Controller {

	public function __construct() {
		parent::__construct();
		$this->load_global();
	}

	public function index() {
		$this->permission_check('notifications_view');
		$data = $this->data;
		$data['page_title'] = 'Live Notifications & Updates';
		$store_id = get_current_store_id();
		$user_id  = (int)$this->session->userdata('inv_userid');

		$this->_sync_live_changes($store_id);

		$stats = $this->db->query("
			SELECT
				COUNT(*) AS total_count,
				SUM(CASE WHEN nr.id IS NULL THEN 1 ELSE 0 END) AS unread_count,
				SUM(CASE WHEN DATE(n.created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_count,
				SUM(CASE WHEN n.category = 'stock_alert' AND nr.id IS NULL THEN 1 ELSE 0 END) AS low_stock_unread
			FROM db_notifications n
			LEFT JOIN db_notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
			WHERE n.store_id = ?
		", array($user_id, $store_id))->row();

		$data['stats'] = $stats;
		$this->load->view('notifications', $data);
	}

	/**
	 * Lightweight real-time poll endpoint called globally every few seconds.
	 * Automatically syncs any unlogged inserts + daily low stock alerts so updates always work.
	 */
	public function poll() {
		if (!$this->permissions('notifications_view')) {
			return $this->output
				->set_content_type('application/json', 'utf-8')
				->set_output(json_encode(array(
					'status'       => 'ok',
					'unread_count' => 0,
					'latest_id'    => 0,
					'items'        => array(),
					'new_items'    => array(),
				)));
		}
		$store_id = get_current_store_id();
		$user_id  = (int)$this->session->userdata('inv_userid');
		$last_seen_id = (int)$this->input->get('last_seen_id');

		$this->_sync_live_changes($store_id);

		$unread_row = $this->db->query("
			SELECT COUNT(*) AS cnt
			FROM db_notifications n
			LEFT JOIN db_notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
			WHERE n.store_id = ? AND nr.id IS NULL
		", array($user_id, $store_id))->row();
		$unread_count = $unread_row ? (int)$unread_row->cnt : 0;

		$recent = $this->db->query("
			SELECT n.*, IF(nr.id IS NULL, 0, 1) AS is_read
			FROM db_notifications n
			LEFT JOIN db_notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
			WHERE n.store_id = ?
			ORDER BY n.id DESC
			LIMIT 12
		", array($user_id, $store_id))->result();

		$new_items = array();
		if ($last_seen_id > 0) {
			foreach ($recent as $r) {
				if ((int)$r->id > $last_seen_id && (int)$r->is_read === 0) {
					$new_items[] = $this->_format_notif_item($r);
				}
			}
		}

		$items_out = array();
		$latest_id = 0;
		foreach ($recent as $r) {
			if ((int)$r->id > $latest_id) {
				$latest_id = (int)$r->id;
			}
			$items_out[] = $this->_format_notif_item($r);
		}

		return $this->output
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode(array(
				'status'       => 'ok',
				'unread_count' => $unread_count,
				'latest_id'    => $latest_id,
				'items'        => $items_out,
				'new_items'    => array_reverse($new_items),
			)));
	}

	public function get_list() {
		$this->permission_check('notifications_view');
		$store_id = get_current_store_id();
		$user_id  = (int)$this->session->userdata('inv_userid');
		$category = trim((string)$this->input->post('category'));
		$read_filter = trim((string)$this->input->post('read_filter'));

		$this->_sync_live_changes($store_id);

		$where = " WHERE n.store_id = ?";
		$binds = array($user_id, $store_id);
		if ($category !== '') {
			$where .= " AND n.category = ?";
			$binds[] = $category;
		}
		if ($read_filter === 'unread') {
			$where .= " AND nr.id IS NULL";
		} elseif ($read_filter === 'read') {
			$where .= " AND nr.id IS NOT NULL";
		}

		$rows = $this->db->query("
			SELECT n.*, IF(nr.id IS NULL, 0, 1) AS is_read
			FROM db_notifications n
			LEFT JOIN db_notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
			{$where}
			ORDER BY n.id DESC
			LIMIT 500
		", $binds)->result();

		$data = array();
		$sl = 1;
		foreach ($rows as $r) {
			$is_read = ((int)$r->is_read === 1);
			$cat_badge = '<span class="label bg-' . html_escape($r->color) . '"><i class="fa ' . html_escape($r->icon) . '"></i> ' . html_escape(ucwords(str_replace('_', ' ', $r->category))) . '</span>';
			$status_badge = $is_read
				? '<span class="label label-default">Read</span>'
				: '<span class="label label-danger">Unread</span>';

			$title_html = '<strong' . ($is_read ? '' : ' class="text-primary"') . '>' . html_escape($r->title) . '</strong>'
				. '<br><span class="text-muted">' . html_escape($r->message) . '</span>';

			$act_html = '';
			if (!empty($r->link_url)) {
				$act_html .= '<a href="' . base_url($r->link_url) . '" class="btn btn-xs btn-primary btn-flat btn-open-notif" data-id="' . (int)$r->id . '"><i class="fa fa-external-link"></i> Open</a> ';
			}
			if (!$is_read) {
				$act_html .= '<button type="button" class="btn btn-xs btn-default btn-flat btn-mark-single" data-id="' . (int)$r->id . '"><i class="fa fa-check"></i> Mark Read</button>';
			}

			$data[] = array(
				'sl'         => $sl++,
				'category'   => $cat_badge,
				'details'    => $title_html,
				'actor'      => '<small>' . html_escape($r->actor_username ?: 'system') . '</small>',
				'created_at' => '<small>' . date('d-m-Y h:i A', strtotime($r->created_at)) . '<br><span class="text-muted">' . $this->_time_ago($r->created_at) . '</span></small>',
				'status'     => $status_badge,
				'action'     => $act_html ?: '<span class="text-muted">&mdash;</span>',
			);
		}

		return $this->output
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode(array('data' => $data)));
	}

	public function mark_read() {
		if (!$this->permissions('notifications_mark_read')) {
			return $this->output
				->set_status_header(403)
				->set_content_type('application/json', 'utf-8')
				->set_output(json_encode(array('status' => 'denied', 'message' => 'Permission denied')));
		}
		$store_id = get_current_store_id();
		$user_id  = (int)$this->session->userdata('inv_userid');
		$id_raw   = trim((string)$this->input->post('id'));
		$now      = date('Y-m-d H:i:s');

		if ($id_raw === 'all') {
			$this->db->query("
				INSERT IGNORE INTO db_notification_reads (notification_id, user_id, read_at)
				SELECT n.id, ?, ?
				FROM db_notifications n
				WHERE n.store_id = ?
			", array($user_id, $now, $store_id));
		} else {
			$nid = (int)$id_raw;
			if ($nid > 0) {
				$this->db->query("
					INSERT IGNORE INTO db_notification_reads (notification_id, user_id, read_at)
					SELECT n.id, ?, ?
					FROM db_notifications n
					WHERE n.id = ? AND n.store_id = ?
				", array($user_id, $now, $nid, $store_id));
			}
		}

		return $this->output
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode(array('status' => 'ok')));
	}

	private function _format_notif_item($r) {
		return array(
			'id'         => (int)$r->id,
			'category'   => (string)$r->category,
			'title'      => (string)$r->title,
			'message'    => (string)$r->message,
			'link_url'   => !empty($r->link_url) ? base_url($r->link_url) : base_url('notifications'),
			'icon'       => (string)$r->icon,
			'color'      => (string)$r->color,
			'actor'      => (string)($r->actor_username ?: 'system'),
			'is_read'    => ((int)$r->is_read === 1),
			'time_ago'   => $this->_time_ago($r->created_at),
			'created_at' => date('d-m-Y h:i A', strtotime($r->created_at)),
		);
	}

	private function _time_ago($datetime) {
		$ts = strtotime($datetime);
		if (!$ts) { return ''; }
		$diff = time() - $ts;
		if ($diff < 60) { return 'Just now'; }
		if ($diff < 3600) { return floor($diff / 60) . 'm ago'; }
		if ($diff < 86400) { return floor($diff / 3600) . 'h ago'; }
		return floor($diff / 86400) . 'd ago';
	}

	private function _sync_live_changes($store_id) {
		if (!$this->db->table_exists('db_notification_sync_state')) {
			return;
		}
		$now = date('Y-m-d H:i:s');

		// 1. New Sales
		$last_sale_id = $this->_get_watermark($store_id, 'db_sales', 'db_sales');
		$new_sales = $this->db->query("
			SELECT s.id, s.sales_code, s.grand_total, s.payment_status, s.created_by, COALESCE(c.customer_name, 'Walk-in customer') AS cname
			FROM db_sales s
			LEFT JOIN db_customers c ON c.id = s.customer_id
			WHERE s.store_id = ? AND s.id > ?
			ORDER BY s.id ASC LIMIT 20
		", array($store_id, $last_sale_id))->result();
		foreach ($new_sales as $s) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'sale',
				'title'          => 'New Sale Invoice #' . $s->sales_code,
				'message'        => $s->cname . ' — Total: ' . store_number_format($s->grand_total) . ' (' . $s->payment_status . ')',
				'link_url'       => 'sales/invoice/' . (int)$s->id,
				'icon'           => 'fa-shopping-cart',
				'color'          => 'green',
				'actor_username' => $s->created_by ?: 'pos',
				'ref_type'       => 'db_sales',
				'ref_id'         => (int)$s->id,
				'dedupe'         => true,
			));
			$last_sale_id = max($last_sale_id, (int)$s->id);
		}
		$this->_set_watermark($store_id, 'db_sales', $last_sale_id, $now);

		// 2. New Purchases
		$last_pu_id = $this->_get_watermark($store_id, 'db_purchase', 'db_purchase');
		$new_pu = $this->db->query("
			SELECT p.id, p.purchase_code, p.grand_total, p.payment_status, p.created_by, COALESCE(sup.supplier_name, 'Supplier') AS sname
			FROM db_purchase p
			LEFT JOIN db_suppliers sup ON sup.id = p.supplier_id
			WHERE p.store_id = ? AND p.id > ?
			ORDER BY p.id ASC LIMIT 20
		", array($store_id, $last_pu_id))->result();
		foreach ($new_pu as $p) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'purchase',
				'title'          => 'New Purchase #' . $p->purchase_code,
				'message'        => $p->sname . ' — Total: ' . store_number_format($p->grand_total) . ' (' . $p->payment_status . ')',
				'link_url'       => 'purchase/invoice/' . (int)$p->id,
				'icon'           => 'fa-truck',
				'color'          => 'blue',
				'actor_username' => $p->created_by ?: 'purchase',
				'ref_type'       => 'db_purchase',
				'ref_id'         => (int)$p->id,
				'dedupe'         => true,
			));
			$last_pu_id = max($last_pu_id, (int)$p->id);
		}
		$this->_set_watermark($store_id, 'db_purchase', $last_pu_id, $now);

		// 3. New Sales Returns
		$last_sr_id = $this->_get_watermark($store_id, 'db_salesreturn', 'db_salesreturn');
		$new_sr = $this->db->query("
			SELECT sr.id, sr.return_code, sr.grand_total, sr.created_by, COALESCE(c.customer_name, 'Walk-in customer') AS cname
			FROM db_salesreturn sr
			LEFT JOIN db_customers c ON c.id = sr.customer_id
			WHERE sr.store_id = ? AND sr.id > ?
			ORDER BY sr.id ASC LIMIT 20
		", array($store_id, $last_sr_id))->result();
		foreach ($new_sr as $sr) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'return',
				'title'          => 'Sales Return #' . $sr->return_code,
				'message'        => $sr->cname . ' — Return Amount: ' . store_number_format($sr->grand_total),
				'link_url'       => 'sales_return',
				'icon'           => 'fa-undo',
				'color'          => 'yellow',
				'actor_username' => $sr->created_by ?: 'pos',
				'ref_type'       => 'db_salesreturn',
				'ref_id'         => (int)$sr->id,
				'dedupe'         => true,
			));
			$last_sr_id = max($last_sr_id, (int)$sr->id);
		}
		$this->_set_watermark($store_id, 'db_salesreturn', $last_sr_id, $now);

		// 4. New Outside / Zero-Stock Sales
		$last_es_id = $this->_get_watermark($store_id, 'db_external_sales', 'db_external_sales');
		$new_es = $this->db->query("
			SELECT id, sales_code, item_name, qty, customer_name, total_sale_amount, created_by
			FROM db_external_sales
			WHERE store_id = ? AND id > ?
			ORDER BY id ASC LIMIT 20
		", array($store_id, $last_es_id))->result();
		foreach ($new_es as $es) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'outside_sale',
				'title'          => 'Outside Sale Recorded (' . $es->sales_code . ')',
				'message'        => $es->item_name . ' x' . format_qty($es->qty) . ' for ' . $es->customer_name . ' (' . store_number_format($es->total_sale_amount) . ')',
				'link_url'       => 'external_sales',
				'icon'           => 'fa-external-link',
				'color'          => 'aqua',
				'actor_username' => $es->created_by ?: 'pos',
				'ref_type'       => 'db_external_sales',
				'ref_id'         => (int)$es->id,
				'dedupe'         => true,
			));
			$last_es_id = max($last_es_id, (int)$es->id);
		}
		$this->_set_watermark($store_id, 'db_external_sales', $last_es_id, $now);

		// 5. New Customers
		$last_cust_id = $this->_get_watermark($store_id, 'db_customers', 'db_customers');
		$new_custs = $this->db->query("
			SELECT id, customer_name, mobile, created_by
			FROM db_customers
			WHERE store_id = ? AND id > ? AND delete_bit = 0
			ORDER BY id ASC LIMIT 20
		", array($store_id, $last_cust_id))->result();
		foreach ($new_custs as $c) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'customer',
				'title'          => 'New Customer Added: ' . $c->customer_name,
				'message'        => !empty($c->mobile) ? ('Mobile: ' . $c->mobile) : 'Registered in Customers directory',
				'link_url'       => 'customers',
				'icon'           => 'fa-user-plus',
				'color'          => 'purple',
				'actor_username' => $c->created_by ?: 'system',
				'ref_type'       => 'db_customers',
				'ref_id'         => (int)$c->id,
				'dedupe'         => true,
			));
			$last_cust_id = max($last_cust_id, (int)$c->id);
		}
		$this->_set_watermark($store_id, 'db_customers', $last_cust_id, $now);

		// 6. New Items
		$last_item_id = $this->_get_watermark($store_id, 'db_items', 'db_items');
		$new_items = $this->db->query("
			SELECT id, item_name, item_code, stock, created_by
			FROM db_items
			WHERE store_id = ? AND id > ? AND status = 1
			ORDER BY id ASC LIMIT 20
		", array($store_id, $last_item_id))->result();
		foreach ($new_items as $it) {
			log_pos_notification(array(
				'store_id'       => $store_id,
				'category'       => 'item',
				'title'          => 'New Item Added: ' . $it->item_name,
				'message'        => 'Code: ' . $it->item_code . ' | Opening Stock: ' . format_qty($it->stock),
				'link_url'       => 'items',
				'icon'           => 'fa-cube',
				'color'          => 'teal',
				'actor_username' => $it->created_by ?: 'system',
				'ref_type'       => 'db_items',
				'ref_id'         => (int)$it->id,
				'dedupe'         => true,
			));
			$last_item_id = max($last_item_id, (int)$it->id);
		}
		$this->_set_watermark($store_id, 'db_items', $last_item_id, $now);

		// 7. Daily Low Stock Watch (at most 1 summary alert per day when items are below alert_qty)
		$today_int = (int)date('Ymd');
		$low_chk = $this->db->select('id')
			->where('store_id', $store_id)
			->where('ref_type', 'low_stock_daily')
			->where('ref_id', $today_int)
			->limit(1)
			->get('db_notifications')
			->num_rows();
		if ($low_chk === 0) {
			$low_row = $this->db->query("
				SELECT COUNT(*) AS cnt
				FROM db_items
				WHERE store_id = ? AND status = 1 AND service_bit = 0 AND alert_qty > 0 AND stock <= alert_qty
			", array($store_id))->row();
			$low_cnt = $low_row ? (int)$low_row->cnt : 0;
			if ($low_cnt > 0) {
				log_pos_notification(array(
					'store_id'       => $store_id,
					'category'       => 'stock_alert',
					'title'          => 'Low Stock Alert (' . $low_cnt . ' Items)',
					'message'        => $low_cnt . ' item(s) are at or below alert quantity threshold.',
					'link_url'       => 'dashboard',
					'icon'           => 'fa-exclamation-triangle',
					'color'          => 'red',
					'actor_username' => 'system',
					'ref_type'       => 'low_stock_daily',
					'ref_id'         => $today_int,
					'dedupe'         => true,
				));
			}
		}
	}

	private function _get_watermark($store_id, $sync_key, $table_name) {
		$row = $this->db->select('last_id')
			->where('store_id', $store_id)
			->where('sync_key', $sync_key)
			->get('db_notification_sync_state')
			->row();
		if ($row) {
			return (int)$row->last_id;
		}
		$max_row = $this->db->query("SELECT COALESCE(MAX(id), 0) AS m FROM {$table_name} WHERE store_id = ?", array($store_id))->row();
		$m = $max_row ? (int)$max_row->m : 0;
		$this->_set_watermark($store_id, $sync_key, $m, date('Y-m-d H:i:s'));
		return $m;
	}

	private function _set_watermark($store_id, $sync_key, $last_id, $now) {
		$this->db->query("
			INSERT INTO db_notification_sync_state (store_id, sync_key, last_id, updated_at)
			VALUES (?, ?, ?, ?)
			ON DUPLICATE KEY UPDATE last_id = VALUES(last_id), updated_at = VALUES(updated_at)
		", array($store_id, $sync_key, (int)$last_id, $now));
	}
}
