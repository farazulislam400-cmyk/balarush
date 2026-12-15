<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Advance_items extends MY_Controller {

	public function __construct() {
		parent::__construct();
		$this->load_global();
	}

	private function _render_frame($title, $script_name, $active_sub) {
		$data = $this->data;
		$data['page_title'] = $title;
		$data['active_sub'] = $active_sub;
		
		// Forward any query parameters
		$qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
		$data['iframe_src'] = base_url($script_name . $qs);

		$this->load->view('advance-items-frame', $data);
	}

	public function index() {
		$this->search();
	}

	public function search() {
		if (!$this->permissions('adv_search_view') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Advanced Search', 'advsearch.php', 'adv-search-active-li');
	}

	public function info() {
		if (!$this->permissions('adv_info_view') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Advance Info', 'adv.php', 'adv-info-active-li');
	}

	public function stockadj() {
		if (!$this->permissions('adv_stock_adj') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Stock Adjustment History', 'stockadj.php', 'adv-stockadj-active-li');
	}

	public function item_info() {
		if (!$this->permissions('adv_item_info_view') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Item Info Details', 'adv_item_info.php', 'adv-iteminfo-active-li');
	}

	public function ledger() {
		if (!$this->permissions('adv_ledger_view') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Item Ledger', 'ledger.php', 'adv-ledger-active-li');
	}

	public function purhis() {
		if (!$this->permissions('adv_purchase_history') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Purchase History', 'purhis.php', 'adv-purhis-active-li');
	}

	public function imr() {
		if (!$this->permissions('adv_imr_report') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Inventory Movement Report', 'imr.php', 'adv-imr-active-li');
	}

	public function csr() {
		if (!$this->permissions('adv_csr_report') && !is_admin() && !is_store_admin()) {
			$this->show_access_denied_page(); exit;
		}
		$this->_render_frame('Customer Wise Sales Report', 'csr.php', 'adv-csr-active-li');
	}
}
