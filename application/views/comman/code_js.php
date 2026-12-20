<script>
  var base_url = '<?=base_url()?>';
</script>
<!-- Bootstrap 3.3.6 -->
<script src="<?php echo $theme_link; ?>bootstrap/js/bootstrap.min.js"></script>
<!-- DataTables -->
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/js/jquery.dataTables.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/js/dataTables.bootstrap.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/FixedHeader-3.1.4/js/dataTables.fixedHeader.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Responsive-2.2.2/js/dataTables.responsive.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Responsive-2.2.2/js/responsive.bootstrap.min.js"></script>
<!-- end -->
<!--  FOR EXPORT BUTTONS START -->
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/JSZip-2.5.0/jszip.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/pdfmake-0.1.36/pdfmake.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/pdfmake-0.1.36/vfs_fonts.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/dataTables.buttons.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/buttons.flash.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/buttons.html5.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/buttons.print.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/buttons.colVis.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/DataTables-1.10.18/extensions/Buttons-1.5.4/js/buttons.bootstrap.min.js"></script>
<!--  FOR EXPORT BUTTONS END -->

<!-- SlimScroll -->
<script src="<?php echo $theme_link; ?>plugins/slimScroll/jquery.slimscroll.min.js"></script>
<!-- FastClick -->
<script src="<?php echo $theme_link; ?>plugins/fastclick/fastclick.js"></script>
<!-- Shortcut Keys -->
<script src="<?php echo $theme_link; ?>plugins/shortcuts/shortcuts.js"></script>
<!-- Select2 -->
<script src="<?php echo $theme_link; ?>plugins/select2/select2.full.min.js"></script>
<!-- AdminLTE App -->
<script>
  var AdminLTEOptions = {
    /*https://adminlte.io/themes/AdminLTE/documentation/index.html*/
    sidebarExpandOnHover: true,
    navbarMenuHeight: "200px", //The height of the inner menu
    animationSpeed: 250,
  };
</script>
<script src="<?php echo $theme_link; ?>dist/js/app.js"></script>
<!-- AdminLTE for demo purposes -->
<!-- <script src="<?php echo $theme_link; ?>dist/js/demo.js"></script> -->
<!-- page script -->
<!--Toastr notification -->
<script src="<?php echo $theme_link; ?>toastr/toastr.js"></script>
<script src="<?php echo $theme_link; ?>toastr/toastr_custom.js"></script>
<!--Toastr notification end-->
<!-- bootstrap datepicker -->
<script src="<?php echo $theme_link; ?>plugins/daterangepicker/moment.min.js"></script>
<script src="<?php echo $theme_link; ?>plugins/daterangepicker/daterangepicker.js"></script>
<!-- bootstrap datepicker -->
<script src="<?php echo $theme_link; ?>plugins/datepicker/bootstrap-datepicker.js"></script>
<!-- Autocomplete -->      
<script src="<?php echo $theme_link; ?>plugins/autocomplete/autocomplete.js"></script>
<!-- Custom JS -->
<script src="<?php echo $theme_link; ?>js/special_char_check.js"></script>
<script src="<?php echo $theme_link; ?>js/custom.js"></script>

<!-- Pace Loader -->
<script src="<?php echo $theme_link; ?>plugins/pace/pace.min.js"></script>
<script type="text/javascript">
$(document).ajaxStart(function() { Pace.restart(); }); 
</script>  
<!-- Sweet alert -->
<script src="<?php echo $theme_link; ?>js/sweetalert.min.js"></script>


<!-- iCheck -->
<script src="<?php echo $theme_link; ?>plugins/iCheck/icheck.min.js"></script>
<script>
  $(function () {
    $('input').iCheck({
      checkboxClass: 'icheckbox_square-orange',
      /*uncheckedClass: 'bg-white',*/
      radioClass: 'iradio_square-orange',
      increaseArea: '10%' // optional
    });
  });
</script>
<!-- Initialize Select2 Elements -->
<script type="text/javascript"> $(".select2").select2(); </script>
<!-- Initialize toggler -->
<script type="text/javascript">
  $(document).ready(function(){
      $('[data-toggle="popover"]').popover();   
  });
</script>
<!-- Initialize date with its Format -->
<script type="text/javascript">
  //Date picker
    $('.datepicker').datepicker({
      autoclose: true,
    format: '<?php echo $VIEW_DATE;?>',
     todayHighlight: true
    });
</script>
<script>
  $(function () {
    //Date range as a button
    $('#daterange-btn').daterangepicker(
      {
        ranges   : {
          'Today'       : [moment(), moment()],
          'Yesterday'   : [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
          'Last 7 Days' : [moment().subtract(6, 'days'), moment()],
          'Last 30 Days': [moment().subtract(29, 'days'), moment()],
          'This Month'  : [moment().startOf('month'), moment().endOf('month')],
          'Last Month'  : [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
        },
        startDate: moment().subtract(29, 'days'),
        endDate  : moment()
      },
      function (start, end) {
        $('#daterange-btn span').html(start.format('<?php echo strtoupper($VIEW_DATE) ;?>') + ' - ' + end.format('<?php echo strtoupper($VIEW_DATE);?>'))
      }
    );


  });

    function get_start_date(){
        return $('#daterange-btn').data('daterangepicker').startDate.format('<?php echo strtoupper($VIEW_DATE) ;?>');
    }
    function get_end_date(){
        return $('#daterange-btn').data('daterangepicker').endDate.format('<?php echo strtoupper($VIEW_DATE) ;?>');
    }
</script>
<script type="text/javascript" >
$(function($) { // this script needs to be loaded on every page where an ajax POST may happen
  //var csrf = $('input[name="csrf_token"]').val();  // <- get token value from hidden form input
    $.ajaxSetup({ data: {'<?php echo $this->security->get_csrf_token_name(); ?>' : '<?php echo $this->security->get_csrf_hash(); ?>' }  }); });
</script>
<script type="text/javascript">
	function show_delete_btn() {
  var group_check_count = $(".group_check").prop("checked") ? 1: 0;
  var check_count = $('#example2').find('input[type=checkbox]:checked').length-parseInt(group_check_count);

  //console.log($('#example2 > tbody').find('.checkbox').length);
  if(parseInt(check_count)>0){
    $(".delete_btn").removeClass('hidden').show();
  }    
  else{
    $(".delete_btn").addClass('hidden').hide();
  }

  if($('#example2 > tbody').find('.checkbox').length == check_count){
    $(".group_check").prop("checked",true).iCheck('update');
  }
  else{
    $(".group_check").prop("checked",false).iCheck('update');
  }

}
$('.group_check').on('ifChanged', function(event) {
    if(event.target.checked){
      $(".column_checkbox").prop("checked",true).iCheck('update');
    }
    else{
      $(".column_checkbox").prop("checked",false).iCheck('update');
    }
    //$(".undelete").prop("checked",false).iCheck('update');
    show_delete_btn();
});


function call_code(){
  $('.column_checkbox').on('ifChanged', function(event) {
      show_delete_btn();
  });
}
</script>
<script type="text/javascript">
$(document).ready(function () { setTimeout(function() {$( ".alert-dismissable" ).fadeOut( 1000, function() {});}, 10000); });
</script>
<script type="text/javascript">
  function round_off(input=0){
    <?php if(is_enabled_round_off()){ ?>
      return to_Fixed(Math.round(input));
    <?php }else{?>
      return to_Fixed(input);
    <?php }?>
  }
</script>

<script type="text/javascript">
  function to_Fixed(res=0){
      var decimals = <?=decimals()?>;
      var val = (isNaN(parseFloat(res))) ? 0 : parseFloat(res);
      var out = val.toFixed(decimals).replace(/\.0+$/, '');
      return (out === '-0') ? '0' : out;
      }
</script>
<script type="text/javascript">
  function format_qty(res=0){
      var decimals = <?=qty_decimal()?>;
      var val = (isNaN(parseFloat(res))) ? 0 : parseFloat(res);
      var out = val.toFixed(decimals);
      if (out.indexOf('.') !== -1) {
        out = out.replace(/\.?0+$/, '');
      }
      return (out === '-0') ? '0' : out;
      }
</script>
<script type="text/javascript">
  $("#item_search").on("focusout", function(){
  $("#item_search").val('').removeClass('ui-autocomplete-loading');
});
</script>
<script type="text/javascript">
  (function() {
    var params = new URLSearchParams(window.location.search);
    var segId = parseInt(params.get('segment_id') || '0', 10);
    if (segId > 0) {
      if (window.jQuery && $.ajaxPrefilter) {
        $.ajaxPrefilter(function(options) {
          if (typeof options.data === 'string') {
            if (options.data.indexOf('segment_id=') === -1) {
              options.data += (options.data ? '&' : '') + 'segment_id=' + encodeURIComponent(segId);
            }
          } else if (options.data instanceof FormData) {
            if (!options.data.has('segment_id')) {
              options.data.append('segment_id', segId);
            }
          } else if (options.type && options.type.toUpperCase() === 'POST' && !options.data) {
            options.data = 'segment_id=' + encodeURIComponent(segId);
          }
        });
      }
      <?php
      $__seg_badge_id = isset($_GET['segment_id']) ? (int)$_GET['segment_id'] : 0;
      $__seg_badge_name = ($__seg_badge_id > 0 && function_exists('get_product_segment_name')) ? get_product_segment_name($__seg_badge_id) : '';
      if (!empty($__seg_badge_name)) :
      ?>
      $(document).ready(function() {
        var h1 = $('.content-header h1').first();
        if (h1.length && !h1.find('.seg-active-badge').length) {
          h1.append(' <span class="label label-warning seg-active-badge" style="font-size:12px;vertical-align:middle;margin-left:6px;"><i class="fa fa-tag"></i> <?= htmlspecialchars($__seg_badge_name, ENT_QUOTES, 'UTF-8'); ?></span>');
        }
      });
      <?php endif; ?>
    }
  })();
</script>
<script type="text/javascript">
  (function() {
    var baseUrl = "<?= base_url(); ?>";
    var csrfName = "<?= $this->security->get_csrf_token_name(); ?>";
    var csrfHash = "<?= $this->security->get_csrf_hash(); ?>";
    var lsKey = "bsh_last_toasted_notif_id_u<?= (int)$this->session->userdata('inv_userid'); ?>";
    var firstPollDone = false;

    function escHtml(s) {
      return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function renderNotifBell(res) {
      var unread = parseInt(res.unread_count || 0, 10);
      var $badge = $('#pos_notif_badge, #sidebar_notif_badge');
      if (unread > 0) {
        $badge.text(unread > 99 ? '99+' : unread).show();
      } else {
        $badge.hide();
      }
      $('#pos_notif_header_txt').text(unread + ' unread notification' + (unread === 1 ? '' : 's'));

      var $menu = $('#pos_notif_menu').empty();
      var items = Array.isArray(res.items) ? res.items : [];
      if (items.length === 0) {
        $menu.append('<li><a href="' + baseUrl + 'notifications" class="text-muted text-center">No notifications yet</a></li>');
        return;
      }
      items.forEach(function(it) {
        var bg = it.is_read ? '' : 'background:#f0f7ff; font-weight:600;';
        var dot = it.is_read ? '' : '<span class="pull-right" style="width:7px;height:7px;border-radius:50%;background:#dd4b39;margin-top:5px;"></span>';
        $menu.append(
          '<li style="' + bg + '">' +
            '<a href="' + escHtml(it.link_url) + '" class="pos-notif-link" data-id="' + it.id + '" style="white-space:normal; padding:8px 10px; line-height:1.3;">' +
              dot +
              '<i class="fa ' + escHtml(it.icon) + ' text-' + escHtml(it.color) + '" style="margin-right:6px;"></i>' +
              '<span>' + escHtml(it.title) + '</span>' +
              '<div style="font-size:11px; color:#666; font-weight:normal; margin-top:2px;">' + escHtml(it.message) + '</div>' +
              '<div style="font-size:10px; color:#999; font-weight:normal; margin-top:2px;">' + escHtml(it.time_ago) + ' &bull; ' + escHtml(it.actor) + '</div>' +
            '</a>' +
          '</li>'
        );
      });
    }

    function getLastToastedId() {
      try { return parseInt(localStorage.getItem(lsKey) || '0', 10) || 0; } catch (e) { return 0; }
    }
    function setLastToastedId(val) {
      try { localStorage.setItem(lsKey, String(val)); } catch (e) {}
    }

    window.pollPosNotifications = function(silentToast) {
      if (!document.getElementById('pos_notif_dropdown')) return;
      var lastSeen = getLastToastedId();
      $.ajax({
        url: baseUrl + 'notifications/poll',
        type: 'GET',
        dataType: 'json',
        data: { last_seen_id: lastSeen },
        success: function(res) {
          if (!res || res.status !== 'ok') return;
          renderNotifBell(res);

          var latestId = parseInt(res.latest_id || 0, 10);
          if (!firstPollDone && lastSeen === 0 && latestId > 0) {
            // Initialize watermark silently on very first browser visit
            setLastToastedId(latestId);
            firstPollDone = true;
            return;
          }
          firstPollDone = true;

          if (!silentToast && Array.isArray(res.new_items) && res.new_items.length > 0 && typeof toastr !== 'undefined') {
            var shown = 0;
            res.new_items.forEach(function(ni) {
              if (ni.id > lastSeen && shown < 3) {
                var tType = (ni.color === 'red') ? 'warning' : ((ni.color === 'green') ? 'success' : 'info');
                toastr[tType](escHtml(ni.message), escHtml(ni.title));
                shown++;
              }
            });
          }
          if (latestId > lastSeen) {
            setLastToastedId(latestId);
          }
        }
      });
    };

    $(document).ready(function() {
      if (!document.getElementById('pos_notif_dropdown')) return;
      window.pollPosNotifications(false);
      setInterval(function() {
        if (document.visibilityState === 'visible') {
          window.pollPosNotifications(false);
        }
      }, 8000);
      document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
          window.pollPosNotifications(false);
        }
      });

      $(document).on('click', '.pos-notif-link', function() {
        var nid = $(this).data('id');
        if (nid) {
          var payload = { id: nid };
          payload[csrfName] = csrfHash;
          $.post(baseUrl + 'notifications/mark_read', payload);
        }
      });

      $('#pos_notif_mark_all').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var payload = { id: 'all' };
        payload[csrfName] = csrfHash;
        $.post(baseUrl + 'notifications/mark_read', payload, function() {
          window.pollPosNotifications(true);
        });
      });
    });
  })();
</script>
