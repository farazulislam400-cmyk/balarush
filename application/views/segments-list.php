<!DOCTYPE html>
<html>

<head>
<!-- TABLES CSS CODE -->
<?php include"comman/code_css.php"; ?>
<style>
.badge-seg {
  font-size: 13px;
  padding: 4px 10px;
  border-radius: 4px;
}
</style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <!-- Left side column. contains the logo and sidebar -->
  <?php include"sidebar.php"; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        Product Segments
        <small>Manage Rotavator, Harvester, Spare Parts & Custom Segments</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Product Segments</li>
      </ol>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <!-- ********** ALERT MESSAGE START******* -->
        <?php include"comman/code_flashdata.php"; ?>
        <!-- ********** ALERT MESSAGE END******* -->
        <input type="hidden" id='base_url' value="<?=$base_url;?>">
        <div class="col-xs-12">
          <div class="box box-primary">
            <div class="box-header with-border" style="display:flex; justify-content:space-between; align-items:center;">
              <h3 class="box-title" style="font-weight:bold; color:#06296e;"><i class="fa fa-tags"></i> Product Segments List</h3>
              <div class="box-tools">
                <a class="btn btn-primary btn-sm btn-flat" href="<?php echo $base_url; ?>segments/add" style="font-weight:600;">
                  <i class="fa fa-plus"></i> Add Product Segment
                </a>
              </div>
            </div>
            <!-- /.box-header -->
            <div class="box-body table-responsive">
              <table id="example2" class="table table-bordered table-striped" width="100%">
                <thead class="bg-primary" style="background:#06296e; color:#fff;">
                  <tr>
                    <th style="width: 5%; text-align:center;">#</th>
                    <th style="width: 25%;">Segment Name</th>
                    <th style="width: 15%;">Segment Code</th>
                    <th style="width: 15%; text-align:center;">Active Products</th>
                    <th style="width: 20%;">Description</th>
                    <th style="width: 10%; text-align:center;">Status</th>
                    <th style="width: 10%; text-align:center;">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $i = 1;
                  if(!empty($segments)):
                    foreach($segments as $seg): 
                      $status_badge = ($seg->status == 1) ? '<span class="label label-success pointer" onclick="toggle_status('.$seg->id.', 0)" title="Click to Deactivate">Active</span>' : '<span class="label label-danger pointer" onclick="toggle_status('.$seg->id.', 1)" title="Click to Activate">Inactive</span>';
                  ?>
                  <tr>
                    <td style="text-align:center; vertical-align:middle;"><?= $i++; ?></td>
                    <td style="vertical-align:middle; font-weight:600; font-size:14px;">
                      <i class="fa <?= !empty($seg->icon) ? $seg->icon : 'fa-cubes'; ?> text-yellow" style="font-size:16px; margin-right:6px;"></i>
                      <?= $seg->segment_name; ?>
                    </td>
                    <td style="vertical-align:middle;">
                      <code><?= $seg->segment_code; ?></code>
                    </td>
                    <td style="text-align:center; vertical-align:middle;">
                      <a href="<?= $base_url; ?>items?segment_id=<?= $seg->id; ?>" class="badge bg-aqua badge-seg" title="View Products in this segment">
                        <i class="fa fa-cubes"></i> <?= number_format($seg->active_items); ?> Items
                      </a>
                    </td>
                    <td style="vertical-align:middle; color:#666;"><?= !empty($seg->description) ? $seg->description : '-'; ?></td>
                    <td style="text-align:center; vertical-align:middle;"><?= $status_badge; ?></td>
                    <td style="text-align:center; vertical-align:middle;">
                      <div class="btn-group">
                        <a href="<?= $base_url; ?>segments/edit/<?= $seg->id; ?>" class="btn btn-sm btn-info" title="Edit Segment"><i class="fa fa-edit"></i></a>
                        <?php if($seg->total_items == 0): ?>
                        <button type="button" class="btn btn-sm btn-danger" onclick="delete_segment(<?= $seg->id; ?>)" title="Delete Segment"><i class="fa fa-trash"></i></button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php 
                    endforeach;
                  endif; 
                  ?>
                </tbody>
              </table>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
        </div>
      </div>
    </section>
  </div>
  <!-- /.content-wrapper -->

  <?php include"footer.php"; ?>
  <div class="control-sidebar-bg"></div>
</div>
<!-- ./wrapper -->

<!-- SOUND CODE -->
<?php include"comman/code_js_sound.php"; ?>
<!-- TABLES CODE -->
<?php include"comman/code_js.php"; ?>

<script type="text/javascript">
function toggle_status(id, status){
  $.post("<?= $base_url; ?>segments/update_status", {
    id: id,
    status: status,
    "<?php echo $this->security->get_csrf_token_name();?>": "<?php echo $this->security->get_csrf_hash();?>"
  }, function(res){
    if(res == 'success'){
      location.reload();
    } else {
      toastr.error("Failed to update status!");
    }
  });
}

function delete_segment(id){
  if(confirm("Are you sure you want to delete this segment?")){
    $.post("<?= $base_url; ?>segments/delete_segment", {
      q_id: id,
      "<?php echo $this->security->get_csrf_token_name();?>": "<?php echo $this->security->get_csrf_hash();?>"
    }, function(res){
      if(res == 'success'){
        toastr.success("Segment deleted successfully!");
        location.reload();
      } else {
        toastr.error(res);
      }
    });
  }
}

$(".segments-active-li").addClass("active");
</script>
</body>
</html>
