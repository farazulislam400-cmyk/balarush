<!DOCTYPE html>
<html>

<head>
<!-- TABLES CSS CODE -->
<?php include"comman/code_css.php"; ?>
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
        <?= $page_title; ?>
        <small>Add / Edit Product Segment</small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="<?php echo $base_url; ?>segments">Product Segments</a></li>
        <li class="active"><?= $page_title; ?></li>
      </ol>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <!-- ********** ALERT MESSAGE START******* -->
        <?php include"comman/code_flashdata.php"; ?>
        <!-- ********** ALERT MESSAGE END******* -->
        
        <div class="col-md-8 col-md-offset-2">
          <!-- Horizontal Form -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title" style="font-weight:bold; color:#06296e;"><i class="fa fa-tags"></i> <?= $page_title; ?></h3>
            </div>
            <!-- /.box-header -->
            <!-- form start -->
            <form class="form-horizontal" id="segment-form">
              <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
              <input type="hidden" id="base_url" value="<?php echo $base_url;; ?>">
              <input type="hidden" name="q_id" id="q_id" value="<?= $q_id; ?>">

              <div class="box-body" style="padding: 20px;">
                <div class="form-group">
                  <label for="segment_name" class="col-sm-3 control-label">Segment Name <label class="text-danger">*</label></label>
                  <div class="col-sm-8">
                    <input type="text" class="form-control" id="segment_name" name="segment_name" placeholder="e.g., Rotavator, Harvester, Spare Parts, Power Tiller" value="<?= $segment_name; ?>" autofocus required>
                    <span id="segment_name_msg" class="text-danger text-right pull-right"></span>
                  </div>
                </div>

                <div class="form-group">
                  <label for="segment_code" class="col-sm-3 control-label">Segment Code</label>
                  <div class="col-sm-8">
                    <input type="text" class="form-control" id="segment_code" name="segment_code" placeholder="e.g., SEG001" value="<?= $segment_code; ?>">
                  </div>
                </div>

                <div class="form-group">
                  <label for="icon" class="col-sm-3 control-label">Icon (FontAwesome)</label>
                  <div class="col-sm-8">
                    <div class="input-group">
                      <span class="input-group-addon"><i id="icon_preview" class="fa <?= !empty($icon) ? $icon : 'fa-cubes'; ?>"></i></span>
                      <select class="form-control" id="icon" name="icon" onchange="$('#icon_preview').attr('class', 'fa ' + this.value);">
                        <option value="fa-cogs" <?= ($icon == 'fa-cogs') ? 'selected' : ''; ?>>fa-cogs (Rotavator / Machinery)</option>
                        <option value="fa-truck" <?= ($icon == 'fa-truck') ? 'selected' : ''; ?>>fa-truck (Harvester / Heavy Vehicle)</option>
                        <option value="fa-wrench" <?= ($icon == 'fa-wrench') ? 'selected' : ''; ?>>fa-wrench (Spare Parts / Tools)</option>
                        <option value="fa-cubes" <?= ($icon == 'fa-cubes') ? 'selected' : ''; ?>>fa-cubes (General Items / Assemblies)</option>
                        <option value="fa-cog" <?= ($icon == 'fa-cog') ? 'selected' : ''; ?>>fa-cog (Single Gear)</option>
                        <option value="fa-tractor" <?= ($icon == 'fa-tractor') ? 'selected' : ''; ?>>fa-tractor (Tractor)</option>
                        <option value="fa-plug" <?= ($icon == 'fa-plug') ? 'selected' : ''; ?>>fa-plug (Electrical / Pump)</option>
                        <option value="fa-shield" <?= ($icon == 'fa-shield') ? 'selected' : ''; ?>>fa-shield (Accessories)</option>
                      </select>
                    </div>
                  </div>
                </div>

                <div class="form-group">
                  <label for="order_level" class="col-sm-3 control-label">Display Order</label>
                  <div class="col-sm-8">
                    <input type="number" class="form-control" id="order_level" name="order_level" value="<?= $order_level; ?>" min="1" max="99">
                    <small class="text-muted">Determines which segment appears first in the sidebar (1 = first).</small>
                  </div>
                </div>

                <div class="form-group">
                  <label for="description" class="col-sm-3 control-label">Description</label>
                  <div class="col-sm-8">
                    <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter brief description of this product segment..."><?= $description; ?></textarea>
                  </div>
                </div>
              </div>
              <!-- /.box-body -->

              <div class="box-footer" style="background:#f8fafc; padding: 15px;">
                <div class="col-sm-8 col-sm-offset-3">
                  <button type="button" id="save_btn" class="btn btn-success"><i class="fa fa-check"></i> Save Segment</button>
                  <a href="<?php echo $base_url; ?>segments" class="btn btn-default" style="margin-left: 10px;">Cancel</a>
                </div>
              </div>
              <!-- /.box-footer -->
            </form>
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
$("#save_btn").click(function(){
  var segment_name = $("#segment_name").val().trim();
  if(segment_name == ''){
    toastr.warning("Please enter Segment Name!");
    $("#segment_name").focus();
    return;
  }

  var form_data = $("#segment-form").serialize();
  var url = $("#q_id").val() != '' ? "<?= $base_url; ?>segments/update_segment" : "<?= $base_url; ?>segments/newsegment";

  $("#save_btn").attr('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

  $.post(url, form_data, function(result){
    $("#save_btn").attr('disabled', false).html('<i class="fa fa-check"></i> Save Segment');
    if(result == 'success'){
      window.location.href = "<?= $base_url; ?>segments";
    } else {
      toastr.error(result);
    }
  });
});

$(".segments-active-li").addClass("active");
</script>
</body>
</html>
