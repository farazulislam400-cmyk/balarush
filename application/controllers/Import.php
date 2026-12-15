<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Import extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
		$this->load->model('country_model','country');
		$this->load->library('spreadsheet_helper');
	}

	public function customers(){
		$this->permission_check('import_customers');
		$data=$this->data;
		$data['page_title']=$this->lang->line('import_customers');
		$this->load->view('import/import_customers', $data);
	}

    public function xss_html_filter($input){
        return $this->security->xss_clean(html_escape($input));
    }

	public function import_customers_csv() {
		$this->permission_check_with_msg('import_customers');
		if (!function_exists('set_customer_tot_advance')) {
			$this->load->helper('advance');
		}
		extract($this->xss_html_filter(array_merge($this->data)));

		$store_id = (store_module() && is_admin() && isset($store_id) && !empty($store_id)) ? (int)$store_id : get_current_store_id();

		if (empty($_FILES['import_file']['size']) || $_FILES['import_file']['size'] <= 0) {
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => 'Please select a valid CSV file to import.',
			));
		}

		$config['upload_path']   = './uploads/csv/customers';
		$config['allowed_types'] = 'csv|xlsx';
		$this->load->library('upload', $config);

		if (!$this->upload->do_upload('import_file')) {
			$err_msg = strip_tags($this->upload->display_errors());
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => trim($err_msg) ?: 'File upload failed.',
			));
		}

		$file_name = $this->upload->data('file_name');
		$file_path = FCPATH . 'uploads/csv/customers/' . $file_name;
		$rows = $this->spreadsheet_helper->read_rows($file_path);
		if (empty($rows)) {
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => 'Unable to read uploaded CSV/Excel file.',
			));
		}

		// Build existing customer lookup maps for duplicate prevention
		$existing_mobiles = array();
		$existing_names   = array();
		$existing_emails  = array();
		$existing_q = $this->db->select('customer_name, mobile, phone, email')
			->where('store_id', $store_id)
			->where('delete_bit', 0)
			->get('db_customers');
		foreach ($existing_q->result() as $ec) {
			$n_name = $this->_norm_text($ec->customer_name);
			if ($n_name !== '') { $existing_names[$n_name] = true; }
			$n_mob = $this->_norm_phone($ec->mobile);
			if ($n_mob !== '') { $existing_mobiles[$n_mob] = true; }
			$n_ph = $this->_norm_phone($ec->phone);
			if ($n_ph !== '') { $existing_mobiles[$n_ph] = true; }
			$n_em = $this->_norm_text($ec->email);
			if ($n_em !== '') { $existing_emails[$n_em] = true; }
		}

		$seen_mobiles = array();
		$seen_names   = array();
		$seen_emails  = array();

		$inserted_count       = 0;
		$duplicate_count      = 0;
		$invalid_count        = 0;
		$duplicates           = array();
		$total_opening_due    = 0.0;
		$total_opening_adv    = 0.0;
		$flag                 = true;

		$this->db->trans_begin();
		$row_idx = 0;
		foreach ($rows as $importdata) {
			$row_idx++;
			if ($row_idx === 1) {
				// Skip header row
				continue;
			}
			$importdata[0] = isset($importdata[0]) ? preg_replace('/^\xEF\xBB\xBF/', '', (string)$importdata[0]) : '';
			if ($this->_is_empty_csv_row($importdata)) {
				continue;
			}

			$customer_name = trim((string)($importdata[0] ?? ''));
			$mobile        = trim((string)($importdata[1] ?? ''));
			$email         = trim((string)($importdata[2] ?? ''));
			$phone         = trim((string)($importdata[3] ?? ''));

			if ($customer_name === '') {
				$invalid_count++;
				continue;
			}

			$norm_name   = $this->_norm_text($customer_name);
			$norm_mobile = $this->_norm_phone($mobile);
			$norm_email  = $this->_norm_text($email);

			$dup_reason = '';
			if ($norm_mobile !== '' && isset($existing_mobiles[$norm_mobile])) {
				$dup_reason = 'Mobile number "' . $mobile . '" already exists in database';
			} elseif ($norm_mobile !== '' && isset($seen_mobiles[$norm_mobile])) {
				$dup_reason = 'Duplicate mobile number "' . $mobile . '" inside CSV';
			} elseif ($norm_name !== '' && isset($existing_names[$norm_name])) {
				$dup_reason = 'Customer "' . $customer_name . '" already exists in database';
			} elseif ($norm_name !== '' && isset($seen_names[$norm_name])) {
				$dup_reason = 'Duplicate customer "' . $customer_name . '" inside CSV';
			} elseif ($norm_email !== '' && isset($existing_emails[$norm_email])) {
				$dup_reason = 'Email "' . $email . '" already exists in database';
			} elseif ($norm_email !== '' && isset($seen_emails[$norm_email])) {
				$dup_reason = 'Duplicate email "' . $email . '" inside CSV';
			}

			if ($dup_reason !== '') {
				$duplicate_count++;
				if (count($duplicates) < 100) {
					$duplicates[] = array(
						'row'        => $row_idx,
						'identifier' => $customer_name . ($mobile !== '' ? ' (' . $mobile . ')' : ''),
						'reason'     => $dup_reason,
					);
				}
				continue;
			}

			if ($norm_mobile !== '') { $seen_mobiles[$norm_mobile] = true; }
			if ($norm_name !== '')   { $seen_names[$norm_name] = true; }
			if ($norm_email !== '')  { $seen_emails[$norm_email] = true; }

			$country_name          = trim((string)($importdata[8] ?? ''));
			$state_name            = trim((string)($importdata[9] ?? ''));
			$shipping_country_name = trim((string)($importdata[14] ?? ''));
			$shipping_state_name   = trim((string)($importdata[15] ?? ''));

			$country_id          = ($country_name !== '') ? $this->get_country_id($country_name) : null;
			$state_id            = ($state_name !== '') ? $this->get_state_id($state_name, $country_name, $country_id, $store_id) : null;
			$shipping_country_id = ($shipping_country_name !== '') ? $this->get_country_id($shipping_country_name) : null;
			$shipping_state_id   = ($shipping_state_name !== '') ? $this->get_state_id($shipping_state_name, $shipping_country_name, $shipping_country_id, $store_id) : null;

			$raw_prev_due   = str_replace(array(',', '৳', ' '), '', trim((string)($importdata[6] ?? '')));
			$raw_credit_lim = str_replace(array(',', '৳', ' '), '', trim((string)($importdata[7] ?? '')));
			$raw_open_adv   = str_replace(array(',', '৳', ' '), '', trim((string)($importdata[20] ?? '')));

			if (($raw_prev_due !== '' && !is_numeric($raw_prev_due)) ||
				($raw_credit_lim !== '' && !is_numeric($raw_credit_lim)) ||
				($raw_open_adv !== '' && !is_numeric($raw_open_adv))) {
				$invalid_count++;
				continue;
			}

			$opening_balance = ($raw_prev_due !== '') ? round((float)$raw_prev_due, 2) : 0.0;
			$credit_limit    = ($raw_credit_lim !== '') ? round((float)$raw_credit_lim, 2) : -1.0;
			$opening_advance = ($raw_open_adv !== '') ? round((float)$raw_open_adv, 2) : 0.0;

			// Support signed PREVIOUS DUE: negative value means shop owes the customer (Opening Advance).
			if ($opening_balance < 0) {
				$opening_advance = round($opening_advance + abs($opening_balance), 2);
				$opening_balance = 0.0;
			}
			// Guard against accidental negative advance: treat as customer due.
			if ($opening_advance < 0) {
				$opening_balance = round($opening_balance + abs($opening_advance), 2);
				$opening_advance = 0.0;
			}

			$row = array(
				'store_id'        => $store_id,
				'count_id'        => get_count_id('db_customers', $store_id),
				'customer_code'   => get_init_code('customer', $store_id),
				'customer_name'   => $customer_name,
				'mobile'          => $mobile,
				'email'           => $email,
				'phone'           => $phone,
				'gstin'           => trim((string)($importdata[4] ?? '')),
				'tax_number'      => trim((string)($importdata[5] ?? '')),
				'opening_balance' => $opening_balance,
				'tot_advance'     => 0.0,
				'credit_limit'    => $credit_limit,
				'country_id'      => $country_id,
				'state_id'        => $state_id,
				'postcode'        => trim((string)($importdata[10] ?? '')),
				'city'            => trim((string)($importdata[11] ?? '')),
				'address'         => trim((string)($importdata[12] ?? '')),
				'location_link'   => !empty($importdata[13]) ? $this->xss_html_filter(trim((string)$importdata[13])) : null,
				'created_date'    => $CUR_DATE,
				'created_time'    => $CUR_TIME,
				'created_by'      => $CUR_USERNAME,
				'system_ip'       => $SYSTEM_IP,
				'system_name'     => $SYSTEM_NAME,
				'status'          => 1,
			);

			if (!$this->db->insert('db_customers', $row)) {
				$flag = false;
				break;
			}
			$customer_id = $this->db->insert_id();

			$shipping_address_details = array(
				'store_id'    => $store_id,
				'country_id'  => $shipping_country_id,
				'state_id'    => $shipping_state_id,
				'postcode'    => trim((string)($importdata[16] ?? '')),
				'city'        => trim((string)($importdata[17] ?? '')),
				'address'     => trim((string)($importdata[18] ?? '')),
				'customer_id' => $customer_id,
				'status'      => 1,
			);
			if (!$this->db->insert('db_shippingaddress', $shipping_address_details)) {
				$flag = false;
				break;
			}
			$shipping_address_id = $this->db->insert_id();
			if (!$this->db->set('shippingaddress_id', $shipping_address_id)->where('id', $customer_id)->update('db_customers')) {
				$flag = false;
				break;
			}

			if ($opening_advance > 0) {
				$adv_row = array(
					'store_id'     => $store_id,
					'count_id'     => get_count_id('db_custadvance', $store_id),
					'payment_code' => get_init_code('custadvance', $store_id),
					'payment_date' => $CUR_DATE,
					'customer_id'  => $customer_id,
					'amount'       => $opening_advance,
					'payment_type' => 'Cash',
					'note'         => 'Opening Advance (Bulk Import)',
					'created_date' => $CUR_DATE,
					'created_time' => $CUR_TIME,
					'created_by'   => $CUR_USERNAME,
					'system_ip'    => $SYSTEM_IP,
					'system_name'  => $SYSTEM_NAME,
					'status'       => 1,
				);
				if (!$this->db->insert('db_custadvance', $adv_row) || !set_customer_tot_advance($customer_id)) {
					$flag = false;
					break;
				}
			}

			$total_opening_due = round($total_opening_due + $opening_balance, 2);
			$total_opening_adv = round($total_opening_adv + $opening_advance, 2);
			$inserted_count++;
		}

		if (!$flag) {
			$this->db->trans_rollback();
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => $duplicate_count,
				'invalid_count' => $invalid_count,
				'duplicates' => $duplicates,
				'message' => 'Database error while importing customers. All changes were rolled back.',
			));
		}

		$this->db->trans_commit();
		if ($inserted_count > 0 || $duplicate_count > 0) {
			log_pos_notification(array(
				'store_id' => $store_id,
				'category' => 'import',
				'title'    => 'Customers Bulk Import',
				'message'  => $inserted_count . ' customer(s) imported, ' . $duplicate_count . ' duplicate(s) skipped.',
				'link_url' => 'customers',
				'icon'     => 'fa-upload',
				'color'    => ($inserted_count > 0) ? 'green' : 'yellow',
			));
		}
		$status = ($inserted_count > 0 && $duplicate_count === 0) ? 'success'
			: (($inserted_count > 0 && $duplicate_count > 0) ? 'partial'
			: (($duplicate_count > 0) ? 'duplicate_only' : 'error'));

		return $this->_json_response(array(
			'status'               => $status,
			'inserted_count'       => $inserted_count,
			'duplicate_count'      => $duplicate_count,
			'invalid_count'        => $invalid_count,
			'duplicates'           => $duplicates,
			'total_opening_due'    => $total_opening_due,
			'total_opening_advance'=> $total_opening_adv,
			'message'              => ($inserted_count > 0)
				? $inserted_count . ' customer(s) imported successfully.'
				: 'No new customers were imported.',
		));
	}

    public function get_country_id($country_name=''){
        $country_name = trim((string)$country_name);
        if ($country_name === '') { return null; }
        $q2 = $this->db->select('id')->where('UPPER(country)', strtoupper($country_name))->get('db_country');
        if($q2->num_rows()>0){
            return $q2->row()->id;
        }
        else{
            if($this->db->insert('db_country', array('country' => $country_name, 'status' => 1))){
                return $this->db->insert_id();
            }
            return null;
        }
    }
    public function get_state_id($state_name='',$country_name='',$country_id='',$store_id=null){
        $state_name = trim((string)$state_name);
        if ($state_name === '') { return null; }
        $q2 = $this->db->select('id')->where('UPPER(state)', strtoupper($state_name))->where('store_id', (int)$store_id)->get('db_states');
        if($q2->num_rows()>0){
            return $q2->row()->id;
        }
        else{
            $ins = array(
                'state'      => $state_name,
                'country'    => trim((string)$country_name),
                'country_id' => !empty($country_id) ? (int)$country_id : null,
                'status'     => 1,
                'store_id'   => (int)$store_id,
            );
            if($this->db->insert('db_states', $ins)){
                return $this->db->insert_id();
            }
            return null;
        }
    }
    public function suppliers(){
        $this->permission_check('import_suppliers');
        $data=$this->data;
        $data['page_title']=$this->lang->line('import_suppliers');
        $this->load->view('import/import_suppliers', $data);
    }
    public function import_suppliers_csv() {
                extract($this->xss_html_filter(array_merge($this->data)));
                $filename = $_FILES["import_file"]["name"];

                $store_id=(store_module() && is_admin() && isset($store_id) && !empty($store_id)) ? $store_id : get_current_store_id();   
                
                if($_FILES['import_file']['size'] > 0)
                {   
                    
                    $config['upload_path']          = './uploads/csv/suppliers';
                    $config['allowed_types']        = 'csv';
                    $this->load->library('upload', $config);

                    if ( ! $this->upload->do_upload('import_file')){
                            $error = array('error' => $this->upload->display_errors());
                            print($error['error']);
                            exit();
                    }
                    else{
                            $file_name=$this->upload->data('file_name');
                    }
                    
                  

                    $file = fopen('uploads/csv/suppliers/'.$file_name,"r");
                    
                    //Save flag
                    $flag='true';
                    $this->db->trans_begin();
                    $i=1;
                    while(($importdata = fgetcsv($file, NULL, ",")) !== FALSE){
                        if($i++==1){ continue; }

                        //supplier name should not be empty
                        if(empty($importdata[0])){
                          continue;
                        }

                        $supplier_name=$importdata[0];
                        $mobile=$importdata[1];
                        $query2=$this->db->query("select * from db_suppliers where mobile='$mobile' and store_id=$store_id");
                        if($query2->num_rows()>0 && !empty($mobile)){
                            echo "Import Failed!<br>'".$mobile."' Mobile Number already Exist.<br>Row Number:".$i++;
                            exit();
                        }

                        $country_name=trim($importdata[6]);
                        $state_name=trim($importdata[7]);
                        //if not exist country create it and return id, else just return id if exist
                        $country_id=(!empty($country_name)) ? $this->get_country_id($country_name) : null;

                        //if not exist state create it and return id, else just return id if exist
                        $state_id=(!empty($state_name)) ? $this->get_state_id($state_name,$country_name,$country_id,$store_id) : null;

                        
                        $row = array(
                            'store_id'      =>  $store_id,
                            'count_id'           => get_count_id('db_suppliers'), 
                            'supplier_code'     =>  get_init_code('supplier'), 
                            'supplier_name'     =>  $supplier_name,
                            'mobile'            =>  !empty($mobile)?$mobile:'',
                            'email'             =>  !empty($importdata[2])?$importdata[2]:'',
                            'phone'             =>  !empty($importdata[3])?$importdata[3]:'',
                            'gstin'             =>  !empty($importdata[4])?$importdata[4]:'',
                            'tax_number'        =>  !empty($importdata[5])?$importdata[5]:'',
                            'country_id'        =>  $country_id,
                            'state_id'          =>  $state_id,
                            'postcode'          =>  !empty($importdata[8])?$importdata[8]:'',
                            'address'           =>  !empty($importdata[9])?$importdata[9]:'',
                            'opening_balance'   =>  !empty($importdata[10])?$importdata[10]:'',
                            /*System Info*/
                            'created_date'              => $CUR_DATE,
                            'created_time'              => $CUR_TIME,
                            'created_by'                => $CUR_USERNAME,
                            'system_ip'                 => $SYSTEM_IP,
                            'system_name'               => $SYSTEM_NAME,
                            'status'                    => 1,
                        );
                        
                        //If any record failed to save flag will be set false,then all records rolled back
                        if(!$this->db->insert('db_suppliers',$row)){
                            $flag='false';
                        }
                        
                        //Compulsary records
                        if(empty($importdata[0])){
                          $flag='false';   
                        }


                        
                    }
                    
                    
                    if(!$flag){
                        $this->db->trans_rollback();
                        echo 'failed';
                    }else{
                        $this->db->trans_commit();
                        echo "success";
                        $this->session->set_flashdata('success', 'Success!! suppliers Data Imported Successfully!');
                    }
                    fclose($file);
                }
            
            //unlink('uploads/csv/suppliers/'.$file_name);
        }
    public function items(){
        $this->permission_check('import_items');
        $data=$this->data;
        $data['page_title']=$this->lang->line('import_items');
        $data['selected_segment_id'] = isset($_GET['segment_id']) && (int)$_GET['segment_id'] > 0 ? (int)$_GET['segment_id'] : 3;
        $this->load->view('import/import_items', $data);
    }
    public function import_items_csv() {
		$this->permission_check_with_msg('import_items');
		extract($this->xss_html_filter(array_merge($this->data)));

		$warehouse_id = isset($_POST['warehouse_id']) ? (int)$_POST['warehouse_id'] : get_store_warehouse_id();
		$default_segment_id = isset($_POST['segment_id']) && (int)$_POST['segment_id'] > 0 ? (int)$_POST['segment_id'] : 3;
		$this->load->model('pos_model');
		$this->load->model('items_model');

		$store_id = get_current_store_id();

		if (empty($_FILES['import_file']['size']) || $_FILES['import_file']['size'] <= 0) {
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => 'Please select a valid CSV file to import.',
			));
		}

		$config['upload_path']   = './uploads/csv/items';
		$config['allowed_types'] = 'csv|xlsx';
		$this->load->library('upload', $config);

		if (!$this->upload->do_upload('import_file')) {
			$err_msg = strip_tags($this->upload->display_errors());
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => trim($err_msg) ?: 'File upload failed.',
			));
		}

		$file_name = $this->upload->data('file_name');
		$file_path = FCPATH . 'uploads/csv/items/' . $file_name;
		$rows = $this->spreadsheet_helper->read_rows($file_path);
		if (empty($rows)) {
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => 0,
				'invalid_count' => 0,
				'duplicates' => array(),
				'message' => 'Unable to read uploaded CSV/Excel file.',
			));
		}

		// Preload existing items & segment lookup for fast zero-duplicate validation
		$existing_names    = array();
		$existing_skus     = array();
		$existing_barcodes = array();
		$existing_q = $this->db->select('item_name, sku, custom_barcode')
			->where('store_id', $store_id)
			->get('db_items');
		foreach ($existing_q->result() as $ei) {
			$n_name = $this->_norm_text($ei->item_name);
			if ($n_name !== '') { $existing_names[$n_name] = true; }
			$n_sku = $this->_norm_text($ei->sku);
			if ($n_sku !== '') { $existing_skus[$n_sku] = true; }
			$n_bc = $this->_norm_text($ei->custom_barcode);
			if ($n_bc !== '' && $n_bc !== '0') { $existing_barcodes[$n_bc] = true; }
		}

		$segment_map = array();
		if ($this->db->table_exists('db_product_segment')) {
			$seg_q = $this->db->select('id, segment_name')->get('db_product_segment');
			foreach ($seg_q->result() as $sg) {
				$segment_map[$this->_norm_text($sg->segment_name)] = (int)$sg->id;
			}
		}

		$seen_names    = array();
		$seen_skus     = array();
		$seen_barcodes = array();

		$inserted_count       = 0;
		$duplicate_count      = 0;
		$invalid_count        = 0;
		$duplicates           = array();
		$total_opening_due    = 0.0;
		$total_opening_adv    = 0.0;
		$flag                 = true;

		$this->db->trans_begin();
		$row_idx = 0;
		foreach ($rows as $importdata) {
			$row_idx++;
			if ($row_idx === 1) {
				// Skip header row
				continue;
			}
			$importdata[0] = isset($importdata[0]) ? preg_replace('/^\xEF\xBB\xBF/', '', (string)$importdata[0]) : '';
			if ($this->_is_empty_csv_row($importdata)) {
				continue;
			}

			$item_name = trim((string)($importdata[0] ?? ''));
			$sku       = trim((string)($importdata[2] ?? ''));
			$barcode   = trim((string)($importdata[14] ?? ''));

			if ($item_name === '') {
				$invalid_count++;
				continue;
			}

			$norm_name = $this->_norm_text($item_name);
			$norm_sku  = $this->_norm_text($sku);
			$norm_bc   = ($barcode !== '' && $barcode !== '0') ? $this->_norm_text($barcode) : '';

			$dup_reason = '';
			if (isset($existing_names[$norm_name])) {
				$dup_reason = 'Item "' . $item_name . '" already exists in database';
			} elseif (isset($seen_names[$norm_name])) {
				$dup_reason = 'Duplicate item "' . $item_name . '" inside CSV';
			} elseif ($norm_sku !== '' && isset($existing_skus[$norm_sku])) {
				$dup_reason = 'SKU "' . $sku . '" already exists in database';
			} elseif ($norm_sku !== '' && isset($seen_skus[$norm_sku])) {
				$dup_reason = 'Duplicate SKU "' . $sku . '" inside CSV';
			} elseif ($norm_bc !== '' && isset($existing_barcodes[$norm_bc])) {
				$dup_reason = 'Barcode "' . $barcode . '" already exists in database';
			} elseif ($norm_bc !== '' && isset($seen_barcodes[$norm_bc])) {
				$dup_reason = 'Duplicate barcode "' . $barcode . '" inside CSV';
			}

			if ($dup_reason !== '') {
				$duplicate_count++;
				if (count($duplicates) < 100) {
					$duplicates[] = array(
						'row'        => $row_idx,
						'identifier' => $item_name . ($sku !== '' ? ' [SKU: ' . $sku . ']' : ''),
						'reason'     => $dup_reason,
					);
				}
				continue;
			}

			$seen_names[$norm_name] = true;
			if ($norm_sku !== '') { $seen_skus[$norm_sku] = true; }
			if ($norm_bc !== '')  { $seen_barcodes[$norm_bc] = true; }

			$category_name = trim((string)$this->xss_html_filter($importdata[1] ?? ''));
			$unit_name     = trim((string)$this->xss_html_filter($importdata[4] ?? ''));
			$brand_name    = trim((string)$this->xss_html_filter($importdata[6] ?? ''));
			$tax_name      = trim((string)$this->xss_html_filter($importdata[9] ?? ''));
			$tax_per_raw   = trim((string)$this->xss_html_filter($importdata[10] ?? '0'));
			$tax_per       = is_numeric($tax_per_raw) ? (float)$tax_per_raw : 0.0;

			$category_id = ($category_name !== '') ? $this->get_category_id($category_name, $store_id) : null;
			$unit_id     = ($unit_name !== '') ? $this->get_unit_id($unit_name, $store_id) : null;
			$brand_id    = ($brand_name !== '') ? $this->get_brand_id($brand_name, $store_id) : null;
			$tax_id      = ($tax_name !== '') ? $this->get_tax_id($tax_name, $tax_per, $store_id) : null;

			$sales_price = !empty($importdata[12]) ? (float)string_to_number($this->xss_html_filter($importdata[12])) : 0.0;
			$mrp         = !empty($importdata[19]) ? (float)string_to_number($this->xss_html_filter($importdata[19])) : 0.0;
			$price       = !empty($importdata[8]) ? (float)string_to_number($this->xss_html_filter($importdata[8])) : 0.0;
			$profit_margin = ($price > 0) ? (($sales_price - $price) / $price) * 100 : ($sales_price - $price);

			$tax_type = !empty($importdata[11]) ? trim((string)$this->xss_html_filter($importdata[11])) : 'Exclusive';
			$purchase_price = ($tax_type === 'Inclusive') ? $price : original_cost($price, $tax_per, $tax_type);

			$opening_stock = !empty($importdata[13]) ? (float)string_to_number($this->xss_html_filter($importdata[13])) : 0.0;
			$alert_qty     = (isset($importdata[5]) && trim((string)$importdata[5]) !== '') ? (int)$this->xss_html_filter($importdata[5]) : 0;
			$seller_points = !empty($importdata[15]) ? (float)string_to_number($this->xss_html_filter($importdata[15])) : 0.0;
			$discount_type = !empty($importdata[17]) ? trim((string)$this->xss_html_filter($importdata[17])) : 'Percentage';
			$discount      = !empty($importdata[18]) ? (float)string_to_number($this->xss_html_filter($importdata[18])) : 0.0;

			// Optional 21st column (index 20): Product Segment name or ID
			$row_segment_id = $default_segment_id;
			if (!empty($importdata[20])) {
				$seg_val = trim((string)$importdata[20]);
				if (is_numeric($seg_val) && (int)$seg_val > 0) {
					$row_segment_id = (int)$seg_val;
				} elseif (isset($segment_map[$this->_norm_text($seg_val)])) {
					$row_segment_id = $segment_map[$this->_norm_text($seg_val)];
				}
			}

			$row = array(
				'store_id'       => $store_id,
				'count_id'       => get_count_id('db_items'),
				'item_code'      => get_init_code('item'),
				'item_name'      => $item_name,
				'category_id'    => $category_id,
				'segment_id'     => $row_segment_id,
				'sku'            => $sku,
				'hsn'            => trim((string)$this->xss_html_filter($importdata[3] ?? '')),
				'unit_id'        => $unit_id,
				'alert_qty'      => $alert_qty,
				'brand_id'       => $brand_id,
				'lot_number'     => trim((string)$this->xss_html_filter($importdata[7] ?? '')),
				'price'          => $price,
				'tax_id'         => $tax_id,
				'purchase_price' => $purchase_price,
				'tax_type'       => $tax_type,
				'sales_price'    => $sales_price,
				'profit_margin'  => $profit_margin,
				'mrp'            => $mrp,
				'stock'          => $opening_stock,
				'custom_barcode' => $barcode,
				'seller_points'  => $seller_points,
				'description'    => trim((string)$this->xss_html_filter($importdata[16] ?? '')),
				'discount_type'  => $discount_type,
				'discount'       => $discount,
				'item_group'     => 'Single',
				'created_date'   => $CUR_DATE,
				'created_time'   => $CUR_TIME,
				'created_by'     => $CUR_USERNAME,
				'system_ip'      => $SYSTEM_IP,
				'system_name'    => $SYSTEM_NAME,
				'status'         => 1,
			);

			if (!$this->db->insert('db_items', $row)) {
				$flag = false;
				break;
			}
			$item_id = $this->db->insert_id();

			if ($opening_stock > 0) {
				$array_params = array(
					'store_id'       => $store_id,
					'item_id'        => $item_id,
					'warehouse_id'   => $warehouse_id,
					'adjustment_qty' => $opening_stock,
				);
				if (!$this->items_model->add_opening_stock($array_params)) {
					$flag = false;
					break;
				}
			}
			$inserted_count++;
		}

		if (!$flag) {
			$this->db->trans_rollback();
			return $this->_json_response(array(
				'status' => 'error',
				'inserted_count' => 0,
				'duplicate_count' => $duplicate_count,
				'invalid_count' => $invalid_count,
				'duplicates' => $duplicates,
				'message' => 'Database error while importing items. All changes were rolled back.',
			));
		}

		$this->db->query("UPDATE db_items SET expire_date=NULL WHERE expire_date='0000-00-00'");
		$this->db->trans_commit();

		if ($inserted_count > 0 || $duplicate_count > 0) {
			log_pos_notification(array(
				'store_id' => $store_id,
				'category' => 'import',
				'title'    => 'Items Bulk Import',
				'message'  => $inserted_count . ' item(s) imported, ' . $duplicate_count . ' duplicate(s) skipped.',
				'link_url' => 'items',
				'icon'     => 'fa-upload',
				'color'    => ($inserted_count > 0) ? 'green' : 'yellow',
			));
		}

		$status = ($inserted_count > 0 && $duplicate_count === 0) ? 'success'
			: (($inserted_count > 0 && $duplicate_count > 0) ? 'partial'
			: (($duplicate_count > 0) ? 'duplicate_only' : 'error'));

		return $this->_json_response(array(
			'status'          => $status,
			'inserted_count'  => $inserted_count,
			'duplicate_count' => $duplicate_count,
			'invalid_count'   => $invalid_count,
			'duplicates'      => $duplicates,
			'message'         => ($inserted_count > 0)
				? $inserted_count . ' item(s) imported successfully.'
				: 'No new items were imported.',
		));
	}

        public function get_category_id($category_name='',$store_id=null){
            $category_name = trim((string)$category_name);
            if ($category_name === '') { return null; }
            $q2 = $this->db->select('id')->where('UPPER(category_name)', strtoupper($category_name))->where('store_id', (int)$store_id)->get('db_category');
            if($q2->num_rows()>0){
                return $q2->row()->id;
            }
            else{
                    $info = array(
                        'count_id'      => get_count_id('db_category',$store_id),
                        'category_code' => get_init_code('category',$store_id),
                        'store_id'      => (int)$store_id,
                        'category_name' => $category_name,
                        'description'   => '',
                        'status'        => 1,
                    );
                    $this->db->insert('db_category', $info);
                    return $this->db->insert_id();
            }
        }
        public function get_unit_id($unit_name='',$store_id=null){
            $unit_name = trim((string)$unit_name);
            if ($unit_name === '') { return null; }
            $q2 = $this->db->select('id')->where('UPPER(unit_name)', strtoupper($unit_name))->where('store_id', (int)$store_id)->get('db_units');
            if($q2->num_rows()>0){
                return $q2->row()->id;
            }
            else{
                    $info = array(
                            'store_id'    => (int)$store_id,
                            'unit_name'   => $unit_name,
                            'description' => '',
                            'status'      => 1,
                        );
                    $this->db->insert('db_units', $info);
                    return $this->db->insert_id();
            }
        }
        public function get_brand_id($brand_name='',$store_id=null){
            $brand_name = trim((string)$brand_name);
            if ($brand_name === '') { return null; }
            $q2 = $this->db->select('id')->where('UPPER(brand_name)', strtoupper($brand_name))->where('store_id', (int)$store_id)->get('db_brands');
            if($q2->num_rows()>0){
                return $q2->row()->id;
            }
            else{
                    $info = array(
                            'store_id'    => (int)$store_id,
                            'brand_name'  => $brand_name,
                            'description' => '',
                            'status'      => 1,
                        );
                    $this->db->insert('db_brands', $info);
                    return $this->db->insert_id();
            }
        }
        public function get_tax_id($tax_name='',$tax_per=0,$store_id=null){
            $tax_name = trim((string)$tax_name);
            if ($tax_name === '') { return null; }
            $q2 = $this->db->select('id')->where('UPPER(tax_name)', strtoupper($tax_name))->where('store_id', (int)$store_id)->get('db_tax');
            if($q2->num_rows()>0){
                return $q2->row()->id;
            }
            else{
                    $info = array(
                            'store_id' => (int)$store_id,
                            'tax_name' => $tax_name,
                            'tax'      => (float)$tax_per,
                            'status'   => 1,
                        );
                    $this->db->insert('db_tax', $info);
                    return $this->db->insert_id();
            }
        }
public function services(){
            $this->permission_check('import_services');
            $data=$this->data;
            $data['page_title']=$this->lang->line('import_services');
            $this->load->view('import/import_services', $data);
        }

        public function import_services_csv() {

                extract($this->xss_html_filter(array_merge($this->data)));
                //$store_id = $_POST['store_id'];
                
                $filename = $_FILES["import_file"]["name"];
                $this->load->model('pos_model');      
                $this->load->model('items_model');      

                //$store_id=(store_module() && is_admin()) ? $store_id : get_current_store_id();   
                $store_id=get_current_store_id();   
                
                if($_FILES['import_file']['size'] > 0)
                {   
                    
                    $config['upload_path']          = './uploads/csv/services';
                    $config['allowed_types']        = 'csv';
                    $this->load->library('upload', $config);

                    if ( ! $this->upload->do_upload('import_file')){
                            $error = array('error' => $this->upload->display_errors());
                            print($error['error']);
                            exit();
                    }
                    else{
                            $file_name=$this->upload->data('file_name');
                    }
                    
                  

                    $file = fopen('uploads/csv/services/'.$file_name,"r");
                    
                    //Save flag
                    $flag=true;
                    $this->db->trans_begin();
                    $i=1;
                    while(($importdata = fgetcsv($file, NULL, ",")) !== FALSE){
                        if($i++==1){ continue; }
                        $item_name = $importdata[0];                       
                    
                        $category_name =$importdata[1];
                        $tax_name =$importdata[3];
                        $tax_per =$importdata[4];
                        $category_id=(!empty($category_name)) ? $this->get_category_id($category_name,$store_id) : null;
                        $tax_id=(!empty($tax_name)) ? $this->get_tax_id($tax_name,$tax_per,$store_id) : null;

                        $price = !empty($importdata[2])?$importdata[2]:0;

                        $tax_type = !empty($this->xss_html_filter($importdata[5]))?$this->xss_html_filter($importdata[5]):'Exclusive';

                        $purchase_price = ($tax_type=='Inclusive') ? $price : original_cost($price,$tax_per,$tax_type);
                      
                        $row = array(
                            'store_id'          =>  $store_id,
                            'count_id'          =>  get_count_id('db_items'), 
                            'item_code'         =>  get_init_code('item'), 
                            'item_name'         =>  $item_name,//0
                            'category_id'       =>  $category_id,//1
                            'price'             =>  $price,
                            'tax_id'            =>  $tax_id,//10 //ok
                            'purchase_price'    =>  $purchase_price,
                            'tax_type'          =>  $tax_type,
                            'sales_price'       =>  !empty($importdata[6])?$importdata[6]:0,//ok
                            'hsn'               =>  !empty($this->xss_html_filter($importdata[7]))?$this->xss_html_filter($importdata[7]):'',
                            'sac'               =>  !empty($this->xss_html_filter($importdata[8]))?$this->xss_html_filter($importdata[8]):'',
                            'custom_barcode'    =>  !empty($this->xss_html_filter($importdata[9]))?$this->xss_html_filter($importdata[9]):0,//ok
                            'seller_points'    =>  !empty($this->xss_html_filter($importdata[10]))?$this->xss_html_filter($importdata[10]):0,//ok
                            'description'    =>  !empty($this->xss_html_filter($importdata[11]))?$this->xss_html_filter($importdata[11]):0,//ok
                            'discount_type'    =>  !empty($this->xss_html_filter($importdata[12]))?$this->xss_html_filter($importdata[12]):0,//ok
                            'discount'    =>  !empty($this->xss_html_filter($importdata[13]))?$this->xss_html_filter($importdata[13]):0,//ok
                            /*System Info*/
                            'created_date'              => $CUR_DATE,
                            'created_time'              => $CUR_TIME,
                            'created_by'                => $CUR_USERNAME,
                            'system_ip'                 => $SYSTEM_IP,
                            'system_name'               => $SYSTEM_NAME,
                            'status'                    => 1,
                            'service_bit'                    => 1,
                        );

                        //If any record failed to save flag will be set false,then all records rolled back
                        if(!$this->db->insert('db_items',$row)){
                            $flag=false;
                        }
                        
                        //Compulsary records
                        if(empty($importdata[0])){
                          $flag=false;   
                        }
                        $item_id = $this->db->insert_id();
                        
                    }
                    
                    
                    
                    if(!$flag){
                        $this->db->trans_rollback();
                        echo 'failed';
                    }else{
                        $this->db->query("update db_items set expire_date=null where expire_date='0000-00-00'");
                        $this->db->trans_commit();
                        echo "success";
                        $this->session->set_flashdata('success', 'Success!! Services Data Imported Successfully!');
                    }
                    fclose($file);
                }
            
            //unlink('uploads/csv/items/'.$file_name);
        }
        public function import_country_csv() {
                if(!is_admin()){
                    echo "Admin has the right!!";exit;
                }
                
               
                $file_name = 'country.csv';

                

                    $file = fopen('uploads/csv/country/'.$file_name,"r");
                    
                    //Save flag
                    $flag=true;
                    $this->db->trans_begin();
                    $i=1;
                    while(($importdata = fgetcsv($file, NULL, ",")) !== FALSE){

                        

                        $country = $importdata[0];   
                        $country = $this->xss_html_filter($country);                    
                        $country = trim($country);
                        
                        $q2=$this->db->query("select * from db_country where upper(country) like upper('%".$country."%')");
                        if($q2->num_rows()>0){
                            continue;
                        }

                        $row = array(
                            'country'          =>  $country,
                        );
                        //If any record failed to save flag will be set false,then all records rolled back
                        if(!$this->db->insert('db_country',$row)){
                            $flag=false;
                        }
                    }
                    
                    
                    
                    if(!$flag){
                        $this->db->trans_rollback();
                        echo 'failed';
                    }else{
                      
                        $this->db->trans_commit();
                        echo "success";
                    }
                    fclose($file);
              
            
            //unlink('uploads/csv/items/'.$file_name);
        }
        public function download_file($fileName){
            $safeName = basename((string)$fileName);
            $localPath = FCPATH . 'uploads/csv/examples/' . $safeName;

            if (!file_exists($localPath)) {
                show_404();
                return;
            }

            if (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            header('Content-Length: ' . filesize($localPath));
            readfile($localPath);
            exit();
        }
        public function download($fileOf=''){
            $format = strtolower(trim((string)$this->input->get('format')));
            $fileName='';
            if($fileOf=='items'){
                $fileName = 'import-items-example.csv';
            }
            else if($fileOf=='customers'){
                $fileName = 'import-customers-example.csv';
            }
            else if($fileOf=='suppliers'){
                $fileName = 'import-suppliers-example.csv';
            }
            else if($fileOf=='services'){
                $fileName = 'import-services-example.csv';
            }
            else if($fileOf=='purchase'){
                $fileName = 'import-purchase-example.csv';
            }
            else{
                echo 'Something went wrong!!';exit();
            }

            if ($format !== 'csv' && in_array($fileOf, array('items', 'customers', 'purchase'), true)) {
                $localCsv = FCPATH . 'uploads/csv/examples/' . $fileName;
                $extra_sheets = ($fileOf === 'purchase') ? $this->_build_purchase_reference_sheets() : array();
                $xlsxBytes = $this->spreadsheet_helper->build_demo_xlsx_bytes($fileOf, $localCsv, $extra_sheets);
                if ($xlsxBytes !== false) {
                    $xlsxName = 'balarus-' . $fileOf . '-demo-sheet.xlsx';
                    if (ob_get_level()) { ob_end_clean(); }
                    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                    header('Content-Disposition: attachment; filename="' . $xlsxName . '"');
                    header('Content-Length: ' . strlen($xlsxBytes));
                    echo $xlsxBytes;
                    exit();
                }
            }

            $this->download_file($fileName);
        }

        private function _build_purchase_reference_sheets() {
            $store_id = get_current_store_id();
            $rows = array(
                array('REFERENCE TYPE', 'NAME / CODE (COPY INTO SHEET)', 'EXTRA DETAILS', 'SEGMENT / NOTE'),
            );
            $kinds = array('header');

            $pts = $this->db->select('payment_type')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('db_paymenttypes')->result();
            foreach ($pts as $pt) {
                $rows[] = array('Payment Type', $pt->payment_type, 'Use in PAYMENT TYPE column', '');
                $kinds[] = 'even';
            }

            $accts = $this->db->select('account_name')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('ac_accounts')->result();
            foreach ($accts as $ac) {
                $rows[] = array('Account Name', $ac->account_name, 'Use in ACCOUNT NAME column', '');
                $kinds[] = 'odd';
            }

            $taxes = $this->db->select('tax_name, tax')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('db_tax')->result();
            foreach ($taxes as $tx) {
                $rows[] = array('Tax Rate', $tx->tax_name, number_format((float)$tx->tax, 2) . '%', 'Use in TAX NAME column');
                $kinds[] = 'even';
            }

            $sups = $this->db->select('supplier_name, supplier_code, mobile')->where('store_id', $store_id)->where('status', 1)->order_by('supplier_name', 'ASC')->limit(100)->get('db_suppliers')->result();
            foreach ($sups as $sp) {
                $rows[] = array('Supplier', $sp->supplier_name, 'Code: ' . $sp->supplier_code, !empty($sp->mobile) ? ('Mobile: ' . $sp->mobile) : '');
                $kinds[] = 'odd';
            }

            $itms = $this->db->query("
                SELECT i.item_code, i.item_name, i.price, COALESCE(seg.segment_name, '-') AS segment_name
                FROM db_items i
                LEFT JOIN db_product_segment seg ON seg.id = i.segment_id
                WHERE i.store_id = ? AND i.status = 1
                ORDER BY i.id ASC
                LIMIT 100
            ", array($store_id))->result();
            foreach ($itms as $it) {
                $rows[] = array('Item', $it->item_code, $it->item_name . ' (Default Price: ' . (float)$it->price . ')', $it->segment_name);
                $kinds[] = 'even';
            }

            return array(
                array(
                    'name'       => 'Store Reference',
                    'rows'       => $rows,
                    'col_styles' => array('meta', 'req', 'opt', 'opt'),
                    'row_kinds'  => $kinds,
                    'freeze_row' => 2,
                ),
            );
        }

        public function purchase() {
            $this->permission_check('import_purchase');
            $data = $this->data;
            $data['page_title'] = 'Import Purchase Sheet';
            $data['selected_segment_id'] = isset($_GET['segment_id']) && (int)$_GET['segment_id'] > 0 ? (int)$_GET['segment_id'] : 3;
            $store_id = get_current_store_id();
            $data['payment_types'] = $this->db->select('payment_type')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('db_paymenttypes')->result();
            $data['accounts_list'] = $this->db->select('id, account_name')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('ac_accounts')->result();
            $data['taxes_list']    = $this->db->select('tax_name, tax')->where('store_id', $store_id)->where('status', 1)->order_by('id', 'ASC')->get('db_tax')->result();
            $this->load->view('import/import_purchase', $data);
        }

        public function preview_purchase_sheet() {
            return $this->_handle_purchase_sheet_upload(false);
        }

        public function import_purchase_sheet() {
            return $this->_handle_purchase_sheet_upload(true);
        }

        private function _handle_purchase_sheet_upload($commit = false) {
            if (!$this->permissions('import_purchase')) {
                return $this->_json_response(array(
                    'status'  => 'error',
                    'message' => 'You do not have permission to import Purchase sheets.',
                    'errors'  => array(),
                    'duplicates' => array(),
                    'bills'   => array(),
                ));
            }

            $store_id = get_current_store_id();
            $warehouse_id = isset($_POST['warehouse_id']) && (int)$_POST['warehouse_id'] > 0
                ? (int)$_POST['warehouse_id']
                : get_store_warehouse_id();
            $default_segment_id = isset($_POST['segment_id']) && (int)$_POST['segment_id'] > 0 ? (int)$_POST['segment_id'] : 3;

            if (empty($_FILES['import_file']['size']) || $_FILES['import_file']['size'] <= 0) {
                return $this->_json_response(array(
                    'status'  => 'error',
                    'message' => 'Please select a valid Excel (.xlsx) or CSV (.csv) Purchase file.',
                    'errors'  => array(),
                    'duplicates' => array(),
                    'bills'   => array(),
                ));
            }

            $upload_dir = FCPATH . 'uploads/csv/purchase/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0777, true);
            }

            $config['upload_path']   = './uploads/csv/purchase';
            $config['allowed_types'] = 'csv|xlsx';
            $this->load->library('upload', $config);

            if (!$this->upload->do_upload('import_file')) {
                return $this->_json_response(array(
                    'status'  => 'error',
                    'message' => trim(strip_tags($this->upload->display_errors())) ?: 'File upload failed.',
                    'errors'  => array(),
                    'duplicates' => array(),
                    'bills'   => array(),
                ));
            }

            $file_name = $this->upload->data('file_name');
            $file_path = $upload_dir . $file_name;
            $rows = $this->spreadsheet_helper->read_rows($file_path);

            $this->load->model('purchase_model');
            $parsed = $this->purchase_model->parse_and_validate_purchase_sheet($rows, $store_id, $warehouse_id, $default_segment_id);

            $bill_preview = array();
            foreach ($parsed['bills'] as $b) {
                $bill_preview[] = array(
                    'reference_no'  => $b['reference_no'] !== '' ? $b['reference_no'] : ('Row #' . $b['first_row']),
                    'purchase_date' => show_date($b['purchase_date']),
                    'supplier_name' => $b['supplier_name'],
                    'status'        => $b['purchase_status'],
                    'item_count'    => $b['item_count'],
                    'total_qty'     => format_qty($b['total_qty']),
                    'subtotal'      => number_format((float)$b['subtotal'], 2, '.', ''),
                    'other_charges' => number_format((float)($b['other_charges_amt'] ?? 0), 2, '.', ''),
                    'bill_discount' => number_format((float)($b['tot_discount_to_all_amt'] ?? 0), 2, '.', ''),
                    'grand_total'   => number_format((float)$b['grand_total'], 2, '.', ''),
                    'paid_amount'   => number_format((float)$b['paid_amount'], 2, '.', ''),
                    'due_amount'    => number_format((float)$b['due_amount'], 2, '.', ''),
                    'payment_status'=> $b['payment_status'],
                    'payment_info'  => ($b['paid_amount'] > 0) ? trim($b['payment_type'] . (!empty($b['account_name']) ? (' (' . $b['account_name'] . ')') : '')) : 'Due',
                );
            }

            if (!$parsed['ok']) {
                return $this->_json_response(array(
                    'status'     => 'error',
                    'message'    => count($parsed['errors']) . ' validation error(s) found. No purchase record was saved so accounting stays 100% safe.',
                    'errors'     => $parsed['errors'],
                    'duplicates' => $parsed['duplicates'],
                    'bills'      => $bill_preview,
                    'summary'    => $parsed['summary'],
                ));
            }

            if (empty($parsed['bills'])) {
                $dup_cnt = count($parsed['duplicates']);
                return $this->_json_response(array(
                    'status'     => ($dup_cnt > 0) ? 'duplicate_only' : 'error',
                    'message'    => ($dup_cnt > 0)
                        ? "All {$dup_cnt} row(s) match already-imported Purchase Reference Numbers and were safely skipped."
                        : 'No valid purchase rows found in the sheet.',
                    'errors'     => array(),
                    'duplicates' => $parsed['duplicates'],
                    'bills'      => array(),
                    'summary'    => $parsed['summary'],
                ));
            }

            if (!$commit) {
                $dup_note = !empty($parsed['duplicates']) ? (' (' . count($parsed['duplicates']) . ' duplicate reference row(s) skipped)') : '';
                return $this->_json_response(array(
                    'status'     => 'preview_ok',
                    'message'    => 'Verification passed! ' . count($bill_preview) . ' Purchase Bill(s) checked with exact math' . $dup_note . '. Review totals below before clicking Import.',
                    'errors'     => array(),
                    'duplicates' => $parsed['duplicates'],
                    'bills'      => $bill_preview,
                    'summary'    => $parsed['summary'],
                ));
            }

            extract($this->xss_html_filter(array_merge($this->data)));
            $meta = array(
                'created_date' => $CUR_DATE,
                'created_time' => $CUR_TIME,
                'created_by'   => $CUR_USERNAME,
                'system_ip'    => $SYSTEM_IP,
                'system_name'  => $SYSTEM_NAME,
            );
            $res = $this->purchase_model->import_validated_purchase_bills($parsed, $store_id, $meta);
            if (!$res['ok']) {
                return $this->_json_response(array(
                    'status'     => 'error',
                    'message'    => $res['message'],
                    'errors'     => array(),
                    'duplicates' => $parsed['duplicates'],
                    'bills'      => $bill_preview,
                    'summary'    => $parsed['summary'],
                ));
            }

            $dup_cnt = count($parsed['duplicates']);
            $msg = count($res['created_bills']) . ' Purchase Bill(s) imported successfully with exact stock, supplier due & ledger sync.';
            if ($dup_cnt > 0) {
                $msg .= " ({$dup_cnt} duplicate reference row(s) skipped.)";
            }

            return $this->_json_response(array(
                'status'        => ($dup_cnt > 0) ? 'partial' : 'success',
                'message'       => $msg,
                'errors'        => array(),
                'duplicates'    => $parsed['duplicates'],
                'created_bills' => $res['created_bills'],
                'bills'         => $bill_preview,
                'summary'       => $parsed['summary'],
            ));
        }

        private function _norm_text($val) {
            $s = trim((string)$val);
            if ($s === '') { return ''; }
            $s = preg_replace('/\s+/', ' ', $s);
            return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
        }

        private function _norm_phone($val) {
            return preg_replace('/[^0-9+]/', '', trim((string)$val));
        }

        private function _is_empty_csv_row($row) {
            if (!is_array($row)) { return true; }
            foreach ($row as $cell) {
                if (trim((string)$cell) !== '') { return false; }
            }
            return true;
        }

        private function _json_response($payload) {
            $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
}


