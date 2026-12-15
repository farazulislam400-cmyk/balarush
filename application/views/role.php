<!DOCTYPE html>
<html>
   <head>
      <!-- TABLES CSS CODE -->
      <?php include"comman/code_css.php"; ?>
      <!-- </copy> -->  
   </head>
   <body class="hold-transition skin-blue sidebar-mini">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>
         <?php
            if(!isset($role_name)){
                 $role_name=$description=$store_id="";
            }
            if(!isset($permission_matrix)){
                 $this->load->model('roles_model');
                 $permission_matrix = $this->roles_model->get_permission_matrix();
            }
            $total_perm_count = 0;
            foreach($permission_matrix as $grp){
                 $total_perm_count += count($grp['options']);
            }
            ?>
         <!-- Content Wrapper. Contains page content -->
         <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
               <h1>
                  <?=$page_title;?>
                  <small>Add/Update Role</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li><a href="<?php echo $base_url; ?>roles/view"><?= $this->lang->line('roles_list'); ?></a></li>
                  <li class="active"><?=$page_title;?></li>
               </ol>
            </section>
            <!-- Main content -->
            <section class="content">
               <div class="row">
                  <!-- right column -->
                  <div class="col-md-12">
                     <!-- Horizontal Form -->
                     <div class="box box-primary ">
                        <div class="box-header with-border">
                           <h3 class="box-title">Please Enter Valid Data</h3>
                        </div>
                        <!-- /.box-header -->
                        <!-- form start -->
                        <form class="form-horizontal" id="roles-form" onkeypress="return event.keyCode != 13;">
                           <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
                           <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
                           <div class="box-body">
                              <!-- Store Code -->
                               <?php 
                               /*if(store_module() && is_admin()) {$this->load->view('store/store_code',array('show_store_select_box'=>true,'store_id'=>$store_id)); }else{*/
                                echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>";
                              /*}*/
                              ?>
                              <!-- Store Code end -->
                              <div class="form-group">
                                 <label for="role_name" class="col-sm-2 control-label"><?= $this->lang->line('role_name'); ?><label class="text-danger">*</label></label>
                                 <div class="col-sm-4">
                                    <input type="text" class="form-control input-sm" id="role_name" name="role_name" placeholder="" onkeyup="shift_cursor(event,'description')" value="<?php print $role_name; ?>" autofocus >
                                    <span id="role_name_msg" style="display:none" class="text-danger"></span>
                                 </div>
                              </div>
                              <div class="form-group">
                                 <label for="description" class="col-sm-2 control-label"><?= $this->lang->line('description'); ?></label>
                                 <div class="col-sm-4">
                                    <textarea type="text" class="form-control" id="description" name="description" placeholder=""><?php print $description; ?></textarea>
                                    <span id="description_msg" style="display:none" class="text-danger"></span>
                                 </div>
                              </div>

                              <style>
                                .perm-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;background:#f8fafc;border:1px solid #d2d6de;border-bottom:none;border-radius:4px 4px 0 0;}
                                .perm-toolbar-left{display:flex;align-items:center;gap:10px;flex:1 1 280px;}
                                .perm-toolbar-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
                                .perm-search-input{max-width:360px;}
                                .perm-count-badge{display:inline-block;padding:5px 10px;font-size:12px;font-weight:600;background:#1e3a8a;color:#fff;border-radius:12px;white-space:nowrap;}
                                .perm-matrix-table{margin-bottom:0 !important;border-top:1px solid #d2d6de;}
                                .perm-matrix-table thead th{background:#edf2f7;color:#1e293b;font-weight:700;vertical-align:middle !important;border-bottom:2px solid #cbd5e1 !important;padding:10px 12px !important;}
                                .perm-group-row{border-top:2px solid #cbd5e1;}
                                .perm-group-row:nth-child(even) > td{background:#fafbfd;}
                                .perm-mod-cell{vertical-align:top !important;padding:12px !important;}
                                .perm-mod-title{font-size:14px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:7px;margin-bottom:4px;}
                                .perm-mod-badge{display:inline-block;font-size:11px;font-weight:600;color:#475569;background:#e2e8f0;padding:1px 7px;border-radius:10px;margin-bottom:8px;}
                                .perm-select-all-wrap{margin:4px 0 0 0;padding-top:6px;border-top:1px dashed #cbd5e1;}
                                .perm-subtable{margin:0 !important;width:100%;background:transparent !important;}
                                .perm-subtable tr.perm-item-row td{padding:7px 12px !important;vertical-align:middle !important;border-top:none !important;border-bottom:1px solid #eef2f7 !important;}
                                .perm-subtable tr.perm-item-row:last-child td{border-bottom:none !important;}
                                .perm-subtable tr.perm-item-row:hover td{background:#f1f5f9 !important;}
                                .perm-option-label{display:block;margin:0;font-weight:500;color:#1f2937;cursor:pointer;font-size:13px;}
                                .perm-option-code{font-size:11px;color:#64748b;margin-left:6px;font-family:monospace;}
                                .perm-check-cell{width:140px;text-align:center;border-left:1px solid #eef2f7 !important;}
                              </style>

                              <div class="form-group">
                                 <div class="col-sm-12">
                                    <div class="perm-toolbar">
                                      <div class="perm-toolbar-left">
                                        <div class="input-group perm-search-input">
                                          <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                          <input type="text" id="perm_search" class="form-control input-sm" placeholder="Search Left Bar module or option (e.g. dashboard, return, outside)...">
                                        </div>
                                        <span class="perm-count-badge" id="perm_selected_counter">Selected: 0 / <?= $total_perm_count; ?></span>
                                      </div>
                                      <div class="perm-toolbar-right">
                                        <button type="button" id="btn_select_all_perms" class="btn btn-xs btn-primary"><i class="fa fa-check-square-o"></i> Select All System Options</button>
                                        <button type="button" id="btn_deselect_all_perms" class="btn btn-xs btn-default"><i class="fa fa-square-o"></i> Deselect All</button>
                                      </div>
                                    </div>
                                    <div class="table-responsive">
                                    <table class="table table-bordered perm-matrix-table" id="perm_matrix_table">
                                      <thead>
                                          <tr>
                                            <th style="width:55px;" class="text-center">#</th>
                                            <th style="width:270px;">Left Sidebar Menu</th>
                                            <th>Module Options &amp; Features</th>
                                            <th style="width:140px;" class="text-center">Access (<i class="fa fa-check text-success"></i>)</th>
                                          </tr>
                                      </thead>
                                      <tbody>
                                        <?php $i = 1; foreach($permission_matrix as $group):
                                          $gkey   = $group['key'];
                                          $gtitle = $group['title'];
                                          $gicon  = !empty($group['icon']) ? $group['icon'] : 'fa-circle-o';
                                          $gbadge = !empty($group['badge']) ? $group['badge'] : '';
                                          $opts   = $group['options'];
                                        ?>
                                        <tr class="perm-group-row" data-group="<?= htmlspecialchars($gkey, ENT_QUOTES, 'UTF-8'); ?>" data-group-text="<?= htmlspecialchars(strtolower($gtitle.' '.$gbadge), ENT_QUOTES, 'UTF-8'); ?>">
                                          <td class="text-center" style="font-weight:700;color:#475569;padding-top:12px !important;"><?= $i++; ?></td>
                                          <td class="perm-mod-cell">
                                            <div class="perm-mod-title">
                                              <i class="fa <?= htmlspecialchars($gicon, ENT_QUOTES, 'UTF-8'); ?> text-primary"></i>
                                              <span><?= htmlspecialchars($gtitle, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <?php if($gbadge): ?>
                                              <span class="perm-mod-badge"><?= htmlspecialchars($gbadge, ENT_QUOTES, 'UTF-8'); ?> (<?= count($opts); ?>)</span>
                                            <?php endif; ?>
                                            <input type="hidden" name="module[<?= htmlspecialchars($gkey, ENT_QUOTES, 'UTF-8'); ?>]" value="on">
                                            <div class="checkbox icheck perm-select-all-wrap">
                                              <label>
                                                <input type="checkbox" class="change_me" id="<?= htmlspecialchars($gkey, ENT_QUOTES, 'UTF-8'); ?>"> <?= $this->lang->line('select_all'); ?>
                                              </label>
                                            </div>
                                          </td>
                                          <td colspan="2" style="padding:0 !important;vertical-align:top;">
                                            <table class="table perm-subtable">
                                              <tbody>
                                                <?php foreach($opts as $perm_key => $perm_label): ?>
                                                <tr class="perm-item-row" data-option-text="<?= htmlspecialchars(strtolower($perm_label.' '.$perm_key), ENT_QUOTES, 'UTF-8'); ?>">
                                                  <td>
                                                    <label class="perm-option-label" for="<?= htmlspecialchars($perm_key, ENT_QUOTES, 'UTF-8'); ?>">
                                                      <?= htmlspecialchars($perm_label, ENT_QUOTES, 'UTF-8'); ?>
                                                      <span class="perm-option-code">[<?= htmlspecialchars($perm_key, ENT_QUOTES, 'UTF-8'); ?>]</span>
                                                    </label>
                                                  </td>
                                                  <td class="perm-check-cell">
                                                    <div class="checkbox icheck" style="margin:0;">
                                                      <input type="checkbox" class="<?= htmlspecialchars($gkey, ENT_QUOTES, 'UTF-8'); ?>_all perm-chk" id="<?= htmlspecialchars($perm_key, ENT_QUOTES, 'UTF-8'); ?>" name="permission[<?= htmlspecialchars($perm_key, ENT_QUOTES, 'UTF-8'); ?>]">
                                                    </div>
                                                  </td>
                                                </tr>
                                                <?php endforeach; ?>
                                              </tbody>
                                            </table>
                                          </td>
                                        </tr>
                                        <?php endforeach; ?>
                                      </tbody>
                                    </table>
                                    </div>
                                 </div>
                              </div>

                           </div>
                           <!-- /.box-footer -->
                           <div class="box-footer">
                              <div class="col-sm-8 col-sm-offset-2 text-center">
                                 <!-- <div class="col-sm-4"></div> -->
                                 <?php
                                    if($role_name!=""){
                                         $btn_name="Update";
                                         $btn_id="update";
                                        ?>
                                 <input type="hidden" name="q_id" id="q_id" value="<?php echo $q_id;?>"/>
                                 <?php
                                    }
                                              else{
                                                  $btn_name="Save";
                                                  $btn_id="save";
                                              }
                                    
                                              ?>
                                 <div class="col-md-3 col-md-offset-3">
                                    <button type="button" id="<?php echo $btn_id;?>" class=" btn btn-block btn-success" title="Save Data"><?php echo $btn_name;?></button>
                                 </div>
                                 <div class="col-sm-3">
                                    <a href="<?=base_url('dashboard');?>">
                                    <button type="button" class="col-sm-3 btn btn-block btn-warning close_btn" title="Go Dashboard">Close</button>
                                    </a>
                                 </div>
                              </div>
                           </div>
                           <!-- /.box-footer -->
                        </form>
                     </div>
                     <!-- /.box -->
                  </div>
                  <!--/.col (right) -->
               </div>
               <!-- /.row -->
            </section>
            <!-- /.content -->
         </div>
         <!-- /.content-wrapper -->
         <?php include"footer.php"; ?>
         <!-- Add the sidebar's background. This div must be placed
            immediately after the control sidebar -->
         <div class="control-sidebar-bg"></div>
      </div>
      <!-- ./wrapper -->
      <!-- SOUND CODE -->
      <?php include"comman/code_js_sound.php"; ?>
      <!-- TABLES CODE -->
      <?php include"comman/code_js.php"; ?>
      <script src="<?php echo $theme_link; ?>js/roles.js"></script>
      <!-- SELECT THE CHECKBOX'S -->
      <script type="text/javascript">
        <?php 
        $str='';
        if(isset($q_id) && !empty($q_id)){
          $q1=$this->db->query("select permissions from db_permissions where role_id=".intval($q_id));
          if($q1->num_rows()>0){
            foreach ($q1->result() as $res1) {
              $pid = preg_replace('/[^a-zA-Z0-9_]/', '', $res1->permissions);
              if(empty($pid)){ continue; }
              if(empty($str)){
                $str=' #'.$pid;
              }
              else{
                $str=$str.', #'.$pid;
              }
          } 
        }
      }
        ?>
        <?php if(!empty($str)): ?>
        $('<?php echo $str;?>').prop("checked",true).iCheck('update');
        <?php endif; ?>

        function refreshPermissionUI(){
          var total = $('.perm-chk').length;
          var checked = $('.perm-chk:checked').length;
          $('#perm_selected_counter').text('Selected: ' + checked + ' / ' + total);

          $('.perm-group-row').each(function(){
            var gkey = $(this).data('group');
            var groupTotal = $('.' + gkey + '_all').length;
            var groupChecked = $('.' + gkey + '_all:checked').length;
            $('#' + gkey).prop('checked', (groupTotal > 0 && groupChecked === groupTotal)).iCheck('update');
          });
        }

        $(function(){
          refreshPermissionUI();

          $(document).on('ifChanged', '.perm-chk, .change_me', function(){
            setTimeout(refreshPermissionUI, 10);
          });

          $('#btn_select_all_perms').on('click', function(){
            $('.perm-chk, .change_me').prop('checked', true).iCheck('update');
            refreshPermissionUI();
          });

          $('#btn_deselect_all_perms').on('click', function(){
            $('.perm-chk, .change_me').prop('checked', false).iCheck('update');
            refreshPermissionUI();
          });

          $('#perm_search').on('keyup input', function(){
            var q = $.trim($(this).val()).toLowerCase();
            $('.perm-group-row').each(function(){
              var $grp = $(this);
              var grpText = ($grp.data('group-text') || '').toString();
              if(!q){
                $grp.show();
                $grp.find('.perm-item-row').show();
                return;
              }
              if(grpText.indexOf(q) !== -1){
                $grp.show();
                $grp.find('.perm-item-row').show();
                return;
              }
              var anyMatch = false;
              $grp.find('.perm-item-row').each(function(){
                var optText = ($(this).data('option-text') || '').toString();
                if(optText.indexOf(q) !== -1){
                  $(this).show();
                  anyMatch = true;
                } else {
                  $(this).hide();
                }
              });
              $grp.toggle(anyMatch);
            });
          });
        });
      </script>
      <script type="text/javascript">
        <?php if(isset($q_id)){ ?>
          $("#store_id").attr('readonly',true);
        <?php }?>
      </script>
      <!-- Make sidebar menu hughlighter/selector -->
      <script>$(".<?php echo basename(__FILE__,'.php');?>-active-li").addClass("active");</script>
   </body>
</html>
