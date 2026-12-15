<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Roles_model extends CI_Model {

	var $table = 'db_roles';
	var $column_order = array('role_name','description','status','store_id'); //set column field database for datatable orderable
	var $column_search = array('role_name','description','status','store_id'); //set column field database for datatable searchable 
	var $order = array('id' => 'desc'); // default order 

	private function _get_datatables_query()
	{
		
		$this->db->from($this->table);
		//if not admin
		/*if(!is_admin()){
			$this->db->where("store_id",get_current_store_id());
		}*/
		$this->db->where("store_id",$this->input->post('store_id'));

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
		$this->db->where("store_id",get_current_store_id());
		$this->db->from($this->table);
		return $this->db->count_all_results();
	}


	public function verify_and_save(){
		//Filtering XSS and html escape from user inputs 
		extract($this->security->xss_clean(html_escape(array_merge($this->data,$_POST))));
		
		//Validate This role_name already exist or not
		$store_id=(store_module() && is_admin()) ? $store_id : get_current_store_id();	
		if(strtoupper(trim($role_name))==strtoupper('Admin')){
			echo "You Couldn't Create Admin Role!!";exit();
		}
		$query=$this->db->query("select * from db_roles where upper(role_name)=upper('$role_name') and store_id=$store_id");
		if($query->num_rows()>0){
			return "This Role Name Name already Exist.";
			
		}
		else{

			$this->db->trans_begin();

			$info = array(
		    				'role_name' 				=> $role_name, 
		    				'description' 				=> $description,
		    				'status' 				=> 1,
		    			);
			
			$info['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();	

			$q1 = $this->db->insert('db_roles', $info);
			if ($q1){
				if(!$this->set_persmissions($this->db->insert_id(),$info['store_id'])){
						return "Please Select Permissions";
					}
					$this->db->trans_commit();
					$this->session->set_flashdata('success', 'Success!! New Role Name Added Successfully!');
			        return "success";
			}
			else{
			        return "failed";
			}
		}
	}

	//Get role_name_details
	public function get_details($id,$data){
		//Validate This role_name already exist or not
		$query=$this->db->query("select * from db_roles where upper(id)=upper('$id')");
		if($query->num_rows()==0){
			show_404();exit;
		}
		else{
			$query=$query->row();
			$data['q_id']=$query->id;
			$data['role_name']=$query->role_name;
			$data['description']=$query->description;
			$data['store_id']=$query->store_id;
			return $data;
		}
	}
	public function update_role(){
		//Filtering XSS and html escape from user inputs 
		extract($this->security->xss_clean(html_escape(array_merge($this->data,$_POST))));

		//Validate This role_name already exist or not
		$store_id=(store_module() && is_admin()) ? $store_id : get_current_store_id();
		if(strtoupper(trim($role_name))==strtoupper('Admin')){
			echo "You Couldn't Create Admin Role!!";exit();
		}
		$query=$this->db->query("select * from db_roles where upper(role_name)=upper('$role_name') and id<>$q_id and store_id=$store_id");
		if($query->num_rows()>0){
			return "This Role Name Name already Exist.";
			
		}
		else{
			$this->db->trans_begin();

			$info = array(
		    				'role_name' 				=> $role_name, 
		    				'description' 				=> $description,
		    			);
			
			$info['store_id']=(store_module() && is_admin()) ? $store_id : get_current_store_id();

			$q1 = $this->db->where('id',$q_id)->update('db_roles', $info);
		
			if ($q1){
					if(!$this->set_persmissions($q_id,$info['store_id'])){
						return "Please Select Permissions";
					}

					$this->db->trans_commit();
					$this->session->set_flashdata('success', 'Success!! Role Updated Successfully!');
			        return "success";
			}
			else{
			        return "failed";
			}
		}
	}

	public function update_status($id,$status){
		if($id==1){
			echo "Restricted! Can't Update this User Status!";exit();
		}
       if (set_status_of_table($id,$status,'db_roles')){
            echo "success";
        }
        else{
            echo "failed";
        }
	}
	public function delete_roles_from_table($ids){
			if($ids==1){
				echo "Restricted! Can't Delete this User!";exit();
			}

			$this->db->trans_begin();
			#----------------------------------Delete Role
			$this->db->where("id in ($ids)");
			//if not admin
			if(!is_admin()){
				$this->db->where("store_id",get_current_store_id());
			}

			$query1=$this->db->delete("db_roles");
			#----------------------------------
			#----------------------------------Delete permissions
			$this->db->where("role_id in ($ids)");
			//if not admin
			if(!is_admin()){
				$this->db->where("store_id",get_current_store_id());
			}

			$query2=$this->db->delete("db_permissions");
			#----------------------------------

	        if ($query1 && $query2){
	        	$this->db->trans_commit();
	            echo "success";
	        }
	        else{
	            echo "failed";
	        }
	        exit();
	}

	function get_selected($role_id= 0,$store_id,$permissions_array){
		$info=array();
		foreach ($permissions_array as $key => $value) {
			if(isset($_POST['permission'][$value])) {
				 array_push ($info,array('permissions'  =>  $value,'role_id'   =>  $role_id, 'store_id'=>$store_id));
			}
		}
		return $info;
	}

	/**
	 * Single source of truth for all system permissions,
	 * ordered top-to-bottom matching the Left Sidebar hierarchy.
	 */
	public function get_permission_matrix()
	{
		return array(
			array(
				'key'     => 'dashboard',
				'title'   => 'Dashboard',
				'icon'    => 'fa-dashboard',
				'badge'   => 'Left Bar #1',
				'options' => array(
					'dashboard_view'                 => 'Dashboard Page Access',
					'dashboard_info_box_1'           => 'Top Summary Cards (Sales, Returns, Sales Due, Items)',
					'dashboard_expense_card'         => 'Expense Summary Card (in Top Row)',
					'dashboard_info_box_2'           => 'Total Customers, Invoices & Suppliers Cards',
					'dashboard_pur_sal_chart'        => 'Purchase, Sales & Expense Bar Chart',
					'dashboard_recent_items'         => 'Recently Added Items List',
					'dashboard_expired_items'        => 'Expired Items List',
					'dashboard_stock_alert'          => 'Low Stock Alert Table',
					'dashboard_trending_items_chart' => 'Top 10 Trending Items Chart',
					'recent_sales_invoice_list'      => 'Recent Sales Invoices List',
				),
			),
			array(
				'key'     => 'notifications',
				'title'   => 'Notifications',
				'icon'    => 'fa-bell',
				'badge'   => 'Left Bar #2',
				'options' => array(
					'notifications_view'      => 'Notifications Page & Top-Bar Bell Access',
					'notifications_mark_read' => 'Mark Notifications as Read',
				),
			),
			array(
				'key'     => 'users_roles',
				'title'   => 'Users & Roles',
				'icon'    => 'fa-users',
				'badge'   => 'Left Bar #3',
				'options' => array(
					'users_view'   => 'Users: View List',
					'users_add'    => 'Users: Add User',
					'users_edit'   => 'Users: Edit User',
					'users_delete' => 'Users: Delete User',
					'roles_view'   => 'Roles: View List',
					'roles_add'    => 'Roles: Add Role',
					'roles_edit'   => 'Roles: Edit Role & Permissions',
					'roles_delete' => 'Roles: Delete Role',
				),
			),
			array(
				'key'     => 'stores',
				'title'   => 'Stores',
				'icon'    => 'fa-home',
				'badge'   => 'Left Bar #4',
				'options' => array(
					'store_view'   => 'View Stores List',
					'store_add'    => 'Add Store',
					'store_edit'   => 'Edit Store Profile & Settings',
					'store_delete' => 'Delete Store',
				),
			),
			array(
				'key'     => 'sales_pos',
				'title'   => 'Sales & POS',
				'icon'    => 'fa-shopping-cart',
				'badge'   => 'Left Bar #5',
				'options' => array(
					'pos'                                  => 'POS Terminal Screen',
					'pos_amendment'                        => 'POS Invoice Return / Amendment (Load Existing Invoice)',
					'sales_view'                           => 'Sales List: View',
					'sales_add'                            => 'Sales: Add New Sale',
					'sales_edit'                           => 'Sales: Edit Sale',
					'sales_delete'                         => 'Sales: Delete Sale',
					'show_all_users_sales_invoices'        => 'View All Users Sales Invoices',
					'sales_payment_view'                   => 'Sales Payments: View',
					'sales_payment_add'                    => 'Sales Payments: Add',
					'sales_payment_delete'                 => 'Sales Payments: Delete',
					'sales_return_view'                    => 'Sales Return: View List',
					'sales_return_add'                     => 'Sales Return: Add',
					'sales_return_edit'                    => 'Sales Return: Edit',
					'sales_return_delete'                  => 'Sales Return: Delete',
					'show_all_users_sales_return_invoices' => 'View All Users Sales Return Invoices',
					'sales_return_payment_view'            => 'Sales Return Payments: View',
					'sales_return_payment_add'             => 'Sales Return Payments: Add',
					'sales_return_payment_delete'          => 'Sales Return Payments: Delete',
					'broken_sets_view'                     => 'Broken / Loose Sets Log: View',
					'broken_sets_reassemble'               => 'Broken Sets: Reassemble into Full Set',
					'external_sales_sell'                  => 'POS: Sell Out-of-Stock Item from Outside',
					'external_sales_view'                  => 'Outside / Zero-Stock Sales Log: View',
					'external_sales_settle'                => 'Outside Sales: Update Shop Payment & Cost',
				),
			),
			array(
				'key'     => 'contacts',
				'title'   => 'Contacts (Customers & Suppliers)',
				'icon'    => 'fa-address-book-o',
				'badge'   => 'Left Bar #6',
				'options' => array(
					'customers_view'   => 'Customers: View List',
					'customers_add'    => 'Customers: Add',
					'customers_edit'   => 'Customers: Edit',
					'customers_delete' => 'Customers: Delete / Bulk Delete',
					'import_customers' => 'Customers: Bulk Import (CSV / Excel)',
					'suppliers_view'   => 'Suppliers: View List',
					'suppliers_add'    => 'Suppliers: Add',
					'suppliers_edit'   => 'Suppliers: Edit',
					'suppliers_delete' => 'Suppliers: Delete',
					'import_suppliers' => 'Suppliers: Import',
				),
			),
			array(
				'key'     => 'advance',
				'title'   => 'Advance (Customer Advances)',
				'icon'    => 'fa-money',
				'badge'   => 'Left Bar #7',
				'options' => array(
					'cust_adv_payments_view'   => 'View Customer Advances',
					'cust_adv_payments_add'    => 'Add Customer Advance',
					'cust_adv_payments_edit'   => 'Edit Customer Advance',
					'cust_adv_payments_delete' => 'Delete Customer Advance',
				),
			),
			array(
				'key'     => 'coupons',
				'title'   => 'Coupons',
				'icon'    => 'fa-tags',
				'badge'   => 'Left Bar #8',
				'options' => array(
					'customerCouponView'   => 'Customer Coupons: View',
					'customerCouponAdd'    => 'Customer Coupons: Add',
					'customerCouponEdit'   => 'Customer Coupons: Edit',
					'customerCouponDelete' => 'Customer Coupons: Delete',
					'discountCouponView'   => 'Discount Coupons: View',
					'discountCouponAdd'    => 'Discount Coupons: Add',
					'discountCouponEdit'   => 'Discount Coupons: Edit',
					'discountCouponDelete' => 'Discount Coupons: Delete',
				),
			),
			array(
				'key'     => 'quotation',
				'title'   => 'Quotation',
				'icon'    => 'fa-calendar-plus-o',
				'badge'   => 'Left Bar #9',
				'options' => array(
					'quotation_view'             => 'View Quotations List',
					'quotation_add'              => 'Add Quotation',
					'quotation_edit'             => 'Edit Quotation',
					'quotation_delete'           => 'Delete Quotation',
					'show_all_users_quotations'  => 'View All Users Quotations',
				),
			),
			array(
				'key'     => 'purchase',
				'title'   => 'Purchase',
				'icon'    => 'fa-cube',
				'badge'   => 'Left Bar #10',
				'options' => array(
					'purchase_view'                           => 'Purchases: View List',
					'purchase_add'                            => 'Purchases: Add',
					'import_purchase'                         => 'Purchases: Import Purchase Sheet (Excel / CSV)',
					'purchase_edit'                           => 'Purchases: Edit',
					'purchase_delete'                         => 'Purchases: Delete',
					'show_all_users_purchase_invoices'        => 'View All Users Purchase Invoices',
					'show_purchase_price'                     => 'Show Purchase / Cost Price Across System',
					'purchase_payment_view'                   => 'Purchase Payments: View',
					'purchase_payment_add'                    => 'Purchase Payments: Add',
					'purchase_payment_delete'                 => 'Purchase Payments: Delete',
					'purchase_return_view'                    => 'Purchase Return: View List',
					'purchase_return_add'                     => 'Purchase Return: Add (Existing Bill)',
					'new_purchase_return'                     => 'Purchase Return: New Direct Return',
					'purchase_return_edit'                    => 'Purchase Return: Edit',
					'purchase_return_delete'                  => 'Purchase Return: Delete',
					'show_all_users_purchase_return_invoices' => 'View All Users Purchase Return Invoices',
					'purchase_return_payment_view'            => 'Purchase Return Payments: View',
					'purchase_return_payment_add'             => 'Purchase Return Payments: Add',
					'purchase_return_payment_delete'          => 'Purchase Return Payments: Delete',
				),
			),
			array(
				'key'     => 'accounts',
				'title'   => 'Accounts & Cash',
				'icon'    => 'fa-th-large',
				'badge'   => 'Left Bar #11',
				'options' => array(
					'accounts_view'       => 'Accounts: View List',
					'accounts_add'        => 'Accounts: Add',
					'accounts_edit'       => 'Accounts: Edit',
					'accounts_delete'     => 'Accounts: Delete',
					'money_transfer_view' => 'Money Transfer: View',
					'money_transfer_add'  => 'Money Transfer: Add',
					'money_transfer_edit' => 'Money Transfer: Edit',
					'money_transfer_delete'=> 'Money Transfer: Delete',
					'money_deposit_view'  => 'Money Deposit: View',
					'money_deposit_add'   => 'Money Deposit: Add',
					'money_deposit_edit'  => 'Money Deposit: Edit',
					'money_deposit_delete'=> 'Money Deposit: Delete',
					'cash_transactions'   => 'Cash Transactions Ledger: View',
					'cash_delete'         => 'Cash Transactions: Delete',
					'journal_view'        => 'Journal Entries: View',
					'journal_add'         => 'Journal Entries: Add',
				),
			),
			array(
				'key'     => 'items',
				'title'   => 'Items, Services & Labels',
				'icon'    => 'fa-cubes',
				'badge'   => 'Left Bar #12',
				'options' => array(
					'items_view'          => 'Items: View List',
					'items_add'           => 'Items: Add New Item',
					'items_edit'          => 'Items: Edit Item',
					'items_delete'        => 'Items: Delete / Bulk Delete',
					'import_items'        => 'Items: Bulk Import (CSV / Excel)',
					'print_labels'        => 'Print Barcode Labels',
					'services_view'       => 'Services: View List',
					'services_add'        => 'Services: Add',
					'services_edit'       => 'Services: Edit',
					'services_delete'     => 'Services: Delete',
					'import_services'     => 'Services: Import',
					'items_category_view' => 'Categories: View',
					'items_category_add'  => 'Categories: Add',
					'items_category_edit' => 'Categories: Edit',
					'items_category_delete'=> 'Categories: Delete',
					'brand_view'          => 'Brands: View',
					'brand_add'           => 'Brands: Add',
					'brand_edit'          => 'Brands: Edit',
					'brand_delete'        => 'Brands: Delete',
					'variant_view'        => 'Variants: View',
					'variant_add'         => 'Variants: Add',
					'variant_edit'        => 'Variants: Edit',
					'variant_delete'      => 'Variants: Delete',
				),
			),
			array(
				'key'     => 'stock',
				'title'   => 'Stock (Adjustment & Transfer)',
				'icon'    => 'fa-hourglass',
				'badge'   => 'Left Bar #13',
				'options' => array(
					'stock_adjustment_view'   => 'Stock Adjustment: View',
					'stock_adjustment_add'    => 'Stock Adjustment: Add',
					'stock_adjustment_edit'   => 'Stock Adjustment: Edit',
					'stock_adjustment_delete' => 'Stock Adjustment: Delete',
					'stock_transfer_view'     => 'Stock Transfer: View',
					'stock_transfer_add'      => 'Stock Transfer: Add',
					'stock_transfer_edit'     => 'Stock Transfer: Edit',
					'stock_transfer_delete'   => 'Stock Transfer: Delete',
				),
			),
			array(
				'key'     => 'expenses',
				'title'   => 'Expenses',
				'icon'    => 'fa-minus-circle',
				'badge'   => 'Left Bar #14',
				'options' => array(
					'expense_view'            => 'Expenses: View List',
					'expense_add'             => 'Expenses: Add',
					'expense_edit'            => 'Expenses: Edit',
					'expense_delete'          => 'Expenses: Delete',
					'show_all_users_expenses' => 'View All Users Expenses',
					'expense_category_view'   => 'Expense Categories: View',
					'expense_category_add'    => 'Expense Categories: Add',
					'expense_category_edit'   => 'Expense Categories: Edit',
					'expense_category_delete' => 'Expense Categories: Delete',
				),
			),
			array(
				'key'     => 'places',
				'title'   => 'Places (Countries & States)',
				'icon'    => 'fa-paper-plane-o',
				'badge'   => 'Left Bar #15',
				'options' => array(
					'places_view'   => 'View Countries & States',
					'places_add'    => 'Add Country / State',
					'places_edit'   => 'Edit Country / State',
					'places_delete' => 'Delete Country / State',
				),
			),
			array(
				'key'     => 'messaging',
				'title'   => 'Messaging (SMS & Email)',
				'icon'    => 'fa-envelope',
				'badge'   => 'Left Bar #16',
				'options' => array(
					'send_sms'              => 'SMS: Send SMS',
					'sms_api_view'          => 'SMS API: View',
					'sms_api_edit'          => 'SMS API: Edit',
					'sms_settings'          => 'SMS Preferences',
					'sms_template_view'     => 'SMS Templates: View',
					'sms_template_add'      => 'SMS Templates: Add',
					'sms_template_edit'     => 'SMS Templates: Edit',
					'sms_template_delete'   => 'SMS Templates: Delete',
					'send_email'            => 'Email: Send Email',
					'smtp_settings'         => 'Email: SMTP Settings',
					'email_template_view'   => 'Email Templates: View',
					'email_template_add'    => 'Email Templates: Add',
					'email_template_edit'   => 'Email Templates: Edit',
					'email_template_delete' => 'Email Templates: Delete',
				),
			),
			array(
				'key'     => 'reports',
				'title'   => 'Reports',
				'icon'    => 'fa-bar-chart',
				'badge'   => 'Left Bar #17',
				'options' => array(
					'owner_overall_report'     => 'Owner Overall Profit & Loss Summary',
					'owner_monthly_sheet'      => 'Owner Monthly Sheet',
					'profit_report'            => 'Profit & Loss Report',
					'sales_report'             => 'Sales Report',
					'customer_orders_report'   => 'Customer Orders Report',
					'gstr_1_report'            => 'GSTR-1 Report',
					'gstr_2_report'            => 'GSTR-2 Report',
					'sales_gst_report'         => 'Sales GST Report',
					'purchase_gst_report'      => 'Purchase GST Report',
					'sales_tax_report'         => 'Sales Tax Report',
					'purchase_tax_report'      => 'Purchase Tax Report',
					'supplier_items_report'    => 'Supplier Items Report',
					'sales_return_report'      => 'Sales Return Report',
					'seller_points_report'     => 'Seller Points Report',
					'purchase_report'          => 'Purchase Report',
					'purchase_return_report'   => 'Purchase Return Report',
					'expense_report'           => 'Expense Report',
					'stock_report'             => 'Stock Report',
					'item_sales_report'        => 'Item Sales Report',
					'return_items_report'      => 'Return Items Report',
					'purchase_payments_report' => 'Purchase Payments Report',
					'sales_payments_report'    => 'Sales Payments Report',
					'sales_return_payments'    => 'Sales Return Payments Report',
					'stock_transfer_report'    => 'Stock Transfer Report',
					'sales_summary_report'     => 'Sales Summary Report',
					'load_sheet_report'        => 'Load Sheet Report',
					'delivery_sheet_report'    => 'Delivery Sheet Report',
					'expired_items_report'     => 'Expired Items Report',
				),
			),
			array(
				'key'     => 'segments',
				'title'   => 'Product Segments',
				'icon'    => 'fa-sitemap',
				'badge'   => 'Left Bar #18',
				'options' => array(
					'segments_view'   => 'View Product Segments',
					'segments_add'    => 'Add Product Segment',
					'segments_edit'   => 'Edit Product Segment',
					'segments_delete' => 'Delete Product Segment',
				),
			),
			array(
				'key'     => 'warehouse',
				'title'   => 'Warehouse',
				'icon'    => 'fa-building',
				'badge'   => 'Left Bar #19',
				'options' => array(
					'warehouse_view'   => 'View Warehouses',
					'warehouse_add'    => 'Add Warehouse',
					'warehouse_edit'   => 'Edit Warehouse',
					'warehouse_delete' => 'Delete Warehouse',
				),
			),
			array(
				'key'     => 'settings',
				'title'   => 'Settings & System Tools',
				'icon'    => 'fa-gears',
				'badge'   => 'Left Bar #20',
				'options' => array(
					'site_edit'           => 'Site Settings',
					'tax_view'            => 'Tax Rates: View',
					'tax_add'             => 'Tax Rates: Add',
					'tax_edit'            => 'Tax Rates: Edit',
					'tax_delete'          => 'Tax Rates: Delete',
					'units_view'          => 'Units: View',
					'units_add'           => 'Units: Add',
					'units_edit'          => 'Units: Edit',
					'units_delete'        => 'Units: Delete',
					'payment_types_view'  => 'Payment Types: View',
					'payment_types_add'   => 'Payment Types: Add',
					'payment_types_edit'  => 'Payment Types: Edit',
					'payment_types_delete'=> 'Payment Types: Delete',
					'currency_view'       => 'Currency: View',
					'currency_add'        => 'Currency: Add',
					'currency_edit'       => 'Currency: Edit',
					'currency_delete'     => 'Currency: Delete',
					'gateway_view'        => 'Payment Gateways: View',
					'package_view'        => 'Packages: View',
					'package_add'         => 'Packages: Add',
					'subscription'        => 'Subscription / Plan Settings',
					'subscription_delete' => 'Subscription: Delete',
					'database_backup'     => 'Database Backup Download',
				),
			),
			array(
				'key'     => 'advance_items',
				'title'   => 'Advance Items',
				'icon'    => 'fa-cogs',
				'badge'   => 'Left Bar #21',
				'options' => array(
					'adv_search_view'      => 'Advance Search',
					'adv_info_view'        => 'Advance Info View',
					'adv_stock_adj'        => 'Advance Stock Adjustment',
					'adv_item_info_view'   => 'Advance Item Info View',
					'adv_ledger_view'      => 'Advance Item Ledger',
					'adv_purchase_history' => 'Advance Purchase History',
					'adv_imr_report'       => 'Advance IMR Report',
					'adv_csr_report'       => 'Advance CSR Report',
				),
			),
			array(
				'key'     => 'help',
				'title'   => 'Help & Documentation',
				'icon'    => 'fa-book',
				'badge'   => 'Left Bar #22',
				'options' => array(
					'help_link' => 'Help / Documentation Link',
				),
			),
		);
	}

	public function get_all_permission_keys()
	{
		$keys = array();
		foreach ($this->get_permission_matrix() as $group) {
			foreach ($group['options'] as $perm_key => $label) {
				$keys[] = $perm_key;
			}
		}
		return $keys;
	}

	public function set_persmissions($role_id= 0,$store_id){
		$result = $this->get_selected($role_id, $store_id, $this->get_all_permission_keys());
		
		if(count($result) == 0){
			return false;
			
		}



		$this->db->trans_begin();		

		//BEFORE SAVING DELETE ALL PERSMISSIONS OF THE SPESIFIED ROLE
		$this->db->where("role_id",$role_id);
		$this->db->where("store_id",$store_id);
		$this->db->delete('db_permissions');

		//SAVE PERSMISSIONS
		$q1= $this->db->insert_batch('db_permissions',$result);
		if(!$q1){
			return false;
		}
		//SAVE PERMANENTALY
		$this->db->trans_commit();
		return true;
	}

}
