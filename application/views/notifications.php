<!DOCTYPE html>
<html>
   <head>
      <?php include"comman/code_css.php"; ?>
      <style>
         .nf-kpi-card { border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.12); margin-bottom: 18px; }
         .nf-kpi-card .inner { padding: 14px 16px; }
         .nf-kpi-card h3 { font-size: 24px; font-weight: 700; margin: 0 0 4px 0; }
         .nf-kpi-card p { font-size: 12px; font-weight: 600; text-transform: uppercase; margin: 0; }
         .table td { vertical-align: middle !important; }
      </style>
   </head>
   <body class="hold-transition skin-blue sidebar-mini fixed">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>

         <div class="content-wrapper">
            <section class="content-header">
               <h1>
                  <?= $page_title; ?>
                  <small>Real-Time Activity &amp; System Updates</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li class="active">Notifications</li>
               </ol>
            </section>

            <section class="content">
               <input type="hidden" id="base_url" value="<?php echo $base_url; ?>">

               <!-- KPI ROW -->
               <div class="row">
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-red nf-kpi-card">
                        <div class="inner">
                           <h3 id="nf_kpi_unread"><?= (int)($stats->unread_count ?? 0); ?></h3>
                           <p>Unread Notifications</p>
                        </div>
                        <div class="icon"><i class="fa fa-bell"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-aqua nf-kpi-card">
                        <div class="inner">
                           <h3><?= (int)($stats->today_count ?? 0); ?></h3>
                           <p>Today's Updates</p>
                        </div>
                        <div class="icon"><i class="fa fa-bolt"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-yellow nf-kpi-card">
                        <div class="inner">
                           <h3><?= (int)($stats->low_stock_unread ?? 0); ?></h3>
                           <p>Unread Stock Alerts</p>
                        </div>
                        <div class="icon"><i class="fa fa-exclamation-triangle"></i></div>
                     </div>
                  </div>
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-green nf-kpi-card">
                        <div class="inner">
                           <h3><?= (int)($stats->total_count ?? 0); ?></h3>
                           <p>Total Recorded Updates</p>
                        </div>
                        <div class="icon"><i class="fa fa-history"></i></div>
                     </div>
                  </div>
               </div>

               <!-- MAIN BOX -->
               <div class="box box-primary">
                  <div class="box-header with-border">
                     <h3 class="box-title"><i class="fa fa-bell-o"></i> Notification Feed</h3>
                     <div class="box-tools pull-right">
                        <button type="button" id="btn_nf_mark_all" class="btn btn-sm btn-success btn-flat"><i class="fa fa-check-double"></i> Mark All as Read</button>
                        <button type="button" id="btn_nf_refresh" class="btn btn-sm btn-info btn-flat" style="margin-left:4px;"><i class="fa fa-refresh"></i> Refresh Now</button>
                     </div>
                  </div>
                  <div class="box-body">
                     <div class="row" style="margin-bottom:15px;">
                        <div class="col-md-3">
                           <label>Filter by Category</label>
                           <select id="nf_category" class="form-control">
                              <option value="">All Categories</option>
                              <option value="sale">Sales Invoices</option>
                              <option value="amendment">Invoice Amendments</option>
                              <option value="return">Sales Returns</option>
                              <option value="outside_sale">Outside Sales</option>
                              <option value="settlement">Shop Settlements</option>
                              <option value="broken_set">Broken Sets</option>
                              <option value="purchase">Purchases</option>
                              <option value="stock_alert">Low Stock Alerts</option>
                              <option value="import">Bulk CSV/Excel Imports</option>
                              <option value="item">Items</option>
                              <option value="customer">Customers</option>
                           </select>
                        </div>
                        <div class="col-md-3">
                           <label>Read Status</label>
                           <select id="nf_read_filter" class="form-control">
                              <option value="">All Notifications</option>
                              <option value="unread">Unread Only</option>
                              <option value="read">Read Only</option>
                           </select>
                        </div>
                     </div>

                     <div class="table-responsive">
                        <table id="tbl_notifications" class="table table-bordered table-striped custom_hover" style="width:100%;">
                           <thead class="bg-gray">
                              <tr>
                                 <th width="4%">#</th>
                                 <th width="14%">Category</th>
                                 <th width="44%">Notification Details</th>
                                 <th width="9%">By</th>
                                 <th width="13%">Time</th>
                                 <th width="6%">Status</th>
                                 <th width="10%" class="text-center">Action</th>
                              </tr>
                           </thead>
                           <tbody></tbody>
                        </table>
                     </div>
                  </div>
               </div>
            </section>
         </div>

         <?php include"footer.php"; ?>
      </div>

      <?php include"comman/code_js.php"; ?>
      <script type="text/javascript">
      var tblNotifs;
      $(document).ready(function() {
        var base_url = $('#base_url').val();
        tblNotifs = $('#tbl_notifications').DataTable({
          processing: true,
          ajax: {
            url: base_url + 'notifications/get_list',
            type: 'POST',
            data: function(d) {
              d.category = $('#nf_category').val();
              d.read_filter = $('#nf_read_filter').val();
              d['<?= $this->security->get_csrf_token_name(); ?>'] = '<?= $this->security->get_csrf_hash(); ?>';
            }
          },
          columns: [
            { data: 'sl' },
            { data: 'category' },
            { data: 'details' },
            { data: 'actor' },
            { data: 'created_at' },
            { data: 'status' },
            { data: 'action', className: 'text-center', orderable: false }
          ],
          order: [[0, 'asc']]
        });

        $('#nf_category, #nf_read_filter').on('change', function() {
          tblNotifs.ajax.reload();
        });

        $('#btn_nf_refresh').on('click', function() {
          tblNotifs.ajax.reload(null, false);
          if (typeof window.pollPosNotifications === 'function') {
            window.pollPosNotifications(true);
          }
        });

        $('#btn_nf_mark_all').on('click', function() {
          $.post(base_url + 'notifications/mark_read', {
            id: 'all',
            '<?= $this->security->get_csrf_token_name(); ?>': '<?= $this->security->get_csrf_hash(); ?>'
          }, function() {
            $('#nf_kpi_unread').text('0');
            tblNotifs.ajax.reload(null, false);
            if (typeof window.pollPosNotifications === 'function') {
              window.pollPosNotifications(true);
            }
            toastr['success']('All notifications marked as read.');
          });
        });

        $(document).on('click', '.btn-mark-single', function() {
          var nid = $(this).data('id');
          $.post(base_url + 'notifications/mark_read', {
            id: nid,
            '<?= $this->security->get_csrf_token_name(); ?>': '<?= $this->security->get_csrf_hash(); ?>'
          }, function() {
            tblNotifs.ajax.reload(null, false);
            if (typeof window.pollPosNotifications === 'function') {
              window.pollPosNotifications(true);
            }
          });
        });

        $(document).on('click', '.btn-open-notif', function() {
          var nid = $(this).data('id');
          if (nid) {
            $.post(base_url + 'notifications/mark_read', {
              id: nid,
              '<?= $this->security->get_csrf_token_name(); ?>': '<?= $this->security->get_csrf_hash(); ?>'
            });
          }
        });
      });
      </script>
      <script>$(".notifications-active-li").addClass("active");</script>
   </body>
</html>
