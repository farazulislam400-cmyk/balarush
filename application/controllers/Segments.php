<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Segments extends MY_Controller {
	public function __construct(){
		parent::__construct();
		$this->load_global();
	}

	public function index(){
		$this->permission_check('segments_view');
		$data = $this->data;
		$data['page_title'] = 'Product Segments';
		
		// Query segments with item count
		$store_id = get_current_store_id();
		$sql = "SELECT s.*, 
		        (SELECT COUNT(i.id) FROM db_items i WHERE i.segment_id = s.id AND i.status = 1) as active_items,
		        (SELECT COUNT(i.id) FROM db_items i WHERE i.segment_id = s.id) as total_items
		        FROM db_product_segment s 
		        ORDER BY s.order_level ASC, s.id ASC";
		$data['segments'] = $this->db->query($sql)->result();

		$this->load->view('segments-list', $data);
	}

	public function add(){
		$this->permission_check('segments_add');
		$data = $this->data;
		$data['page_title'] = 'Add Product Segment';
		$data['segment_name'] = '';
		$next_id = $this->db->query("SELECT COALESCE(MAX(id), 0) + 1 as next_id FROM db_product_segment")->row()->next_id;
		$data['segment_code'] = 'SEG' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
		$data['description'] = '';
		$data['icon'] = 'fa-cubes';
		$data['order_level'] = $next_id;
		$data['q_id'] = '';

		$this->load->view('segment', $data);
	}

	public function newsegment(){
		$this->permission_check_with_msg('segments_add');
		$this->form_validation->set_rules('segment_name', 'Segment Name', 'trim|required');
		if ($this->form_validation->run() == TRUE) {
			$segment_name = trim($this->input->post('segment_name'));
			$segment_code = trim($this->input->post('segment_code'));
			$description  = trim($this->input->post('description'));
			$icon         = trim($this->input->post('icon'));
			$order_level  = (int)$this->input->post('order_level');

			if (empty($icon)) { $icon = 'fa-cubes'; }

			// Check duplicate
			$check = $this->db->where('segment_name', $segment_name)->get('db_product_segment');
			if ($check->num_rows() > 0) {
				echo "Segment name already exists!";
				return;
			}

			$next_count = $this->db->query("SELECT COALESCE(MAX(count_id), 0) + 1 as next_count FROM db_product_segment")->row()->next_count;
			$insert_data = array(
				'store_id'     => get_current_store_id(),
				'count_id'     => $next_count,
				'segment_code' => $segment_code,
				'segment_name' => $segment_name,
				'description'  => $description,
				'icon'         => $icon,
				'order_level'  => $order_level,
				'status'       => 1,
				'created_date' => date('Y-m-d H:i:s')
			);

			$q = $this->db->insert('db_product_segment', $insert_data);
			if ($q) {
				$this->session->set_flashdata('success', "Success! Product Segment '$segment_name' created successfully!");
				echo "success";
			} else {
				echo "Failed to create segment!";
			}
		} else {
			echo "Please Enter Segment Name.";
		}
	}

	public function edit($id){
		$this->permission_check('segments_edit');
		$data = $this->data;
		$id = (int)$id;
		$q = $this->db->where('id', $id)->get('db_product_segment');
		if ($q->num_rows() == 0) {
			show_404();
		}
		$seg = $q->row();

		$data['page_title']   = 'Edit Product Segment';
		$data['segment_name'] = $seg->segment_name;
		$data['segment_code'] = $seg->segment_code;
		$data['description']  = $seg->description;
		$data['icon']         = $seg->icon;
		$data['order_level']  = $seg->order_level;
		$data['q_id']         = $seg->id;

		$this->load->view('segment', $data);
	}

	public function update_segment(){
		$this->permission_check_with_msg('segments_edit');
		$this->form_validation->set_rules('segment_name', 'Segment Name', 'trim|required');
		$this->form_validation->set_rules('q_id', 'Segment ID', 'trim|required');

		if ($this->form_validation->run() == TRUE) {
			$q_id         = (int)$this->input->post('q_id');
			$segment_name = trim($this->input->post('segment_name'));
			$segment_code = trim($this->input->post('segment_code'));
			$description  = trim($this->input->post('description'));
			$icon         = trim($this->input->post('icon'));
			$order_level  = (int)$this->input->post('order_level');

			if (empty($icon)) { $icon = 'fa-cubes'; }

			// Check duplicate with another ID
			$check = $this->db->where('segment_name', $segment_name)->where('id !=', $q_id)->get('db_product_segment');
			if ($check->num_rows() > 0) {
				echo "Another segment with this name already exists!";
				return;
			}

			$update_data = array(
				'segment_code' => $segment_code,
				'segment_name' => $segment_name,
				'description'  => $description,
				'icon'         => $icon,
				'order_level'  => $order_level
			);

			$q = $this->db->where('id', $q_id)->update('db_product_segment', $update_data);
			if ($q) {
				$this->session->set_flashdata('success', "Success! Product Segment '$segment_name' updated successfully!");
				echo "success";
			} else {
				echo "Failed to update segment!";
			}
		} else {
			echo "Please fill required fields.";
		}
	}

	public function update_status(){
		$this->permission_check_with_msg('segments_edit');
		$id = (int)$this->input->post('id');
		$status = (int)$this->input->post('status');

		$q = $this->db->where('id', $id)->update('db_product_segment', array('status' => $status));
		if ($q) {
			echo "success";
		} else {
			echo "failed";
		}
	}

	public function delete_segment(){
		$this->permission_check_with_msg('segments_delete');
		$id = (int)$this->input->post('q_id');
		
		// Check if items exist under this segment
		$cnt = $this->db->where('segment_id', $id)->count_all_results('db_items');
		if ($cnt > 0) {
			echo "Cannot delete! This segment has $cnt products linked to it. Please reassign the products first or deactivate the segment.";
			return;
		}

		$q = $this->db->where('id', $id)->delete('db_product_segment');
		if ($q) {
			echo "success";
		} else {
			echo "failed";
		}
	}
}
