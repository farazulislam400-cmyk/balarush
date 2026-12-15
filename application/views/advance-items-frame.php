<!DOCTYPE html>
<html class="notranslate" translate="no">
<head>
  <meta name="google" content="notranslate">
  <!-- TABLES CSS CODE -->
  <?php include"comman/code_css.php"; ?>
  <style>
    .goog-te-banner-frame, .skiptranslate, #goog-gt-tt, .goog-te-balloon-frame {
      display: none !important;
      visibility: hidden !important;
    }
    body {
      top: 0px !important;
    }
    body.fixed .content-wrapper,
    .content-wrapper {
      padding-top: 50px !important;
      height: 100vh !important;
      overflow: hidden !important;
      background: #ecf0f5 !important;
    }
    #advance_frame {
      width: 100%;
      height: calc(100vh - 50px);
      border: 0;
      margin: 0;
      padding: 0;
      display: block;
      background: #ecf0f5;
    }
    @media (max-width: 767px) {
      body.fixed .content-wrapper,
      .content-wrapper {
        padding-top: 100px !important;
      }
      #advance_frame {
        height: calc(100vh - 100px);
      }
    }
  </style>
</head>
<body class="hold-transition skin-blue sidebar-mini fixed notranslate">
<div class="wrapper">

  <?php include"sidebar.php"; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <iframe id="advance_frame" src="<?= $iframe_src; ?>" frameborder="0" allowfullscreen></iframe>
  </div>
  <!-- /.content-wrapper -->

</div>
<!-- ./wrapper -->

<!-- SOUND CODE -->
<?php include"comman/code_js_sound.php"; ?>
<!-- GENERAL JS CODE -->
<?php include"comman/code_js.php"; ?>

<script>
  // Ensure Advance Items menu is open and current item is active
  $(document).ready(function() {
    $(".advance-items-active-li").addClass("active");
    <?php if (!empty($active_sub)): ?>
    $(".<?= $active_sub; ?>").addClass("active");
    <?php endif; ?>
  });
</script>

</body>
</html>
