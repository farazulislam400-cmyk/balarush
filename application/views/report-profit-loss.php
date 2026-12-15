<!DOCTYPE html>
<html>
   <head>
      <!-- TABLES CSS CODE -->
      <?php include"comman/code_css.php"; ?>
      <style>
         /* Keep 100% AdminLTE fonts & theme colors; prevent text wrapping/clipping on 1366px screens */
         .pl-kpi-box {
            min-height: 112px;
            overflow: hidden;
         }
         .pl-kpi-box .inner {
            position: relative;
            z-index: 2;
            padding: 12px 14px;
         }
         .pl-kpi-box .icon {
            font-size: 62px;
            top: 8px;
            right: 12px;
            opacity: 0.22;
            z-index: 1;
         }
         .pl-kpi-box h3 {
            font-size: 21px;
            font-weight: 700;
            line-height: 1.25;
            margin: 0 0 5px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
         }
         .pl-kpi-box p {
            margin: 0 0 4px 0;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.3px;
         }
         .pl-kpi-sub {
            font-size: 11px;
            opacity: 0.94;
            text-transform: none;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
         }
         .pl-delta-pill {
            display: inline-block;
            background: rgba(0, 0, 0, 0.22);
            color: #fff;
            border-radius: 3px;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 4px;
            vertical-align: middle;
         }

         /* Counter Info Boxes — balanced so big numbers & labels never wrap or cut off */
         .pl-info-box {
            min-height: 76px;
            margin-bottom: 15px;
         }
         .pl-info-box .info-box-icon {
            width: 68px;
            height: 76px;
            line-height: 76px;
            font-size: 28px;
         }
         .pl-info-box .info-box-content {
            margin-left: 68px;
            padding: 13px 10px;
         }
         .pl-info-val {
            display: block;
            font-size: 17px !important;
            font-weight: 700;
            line-height: 1.3;
            color: #222;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-transform: none !important;
         }
         .pl-info-lbl {
            display: block;
            font-size: 12px !important;
            font-weight: 600;
            color: #555;
            margin-top: 4px;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
         }

         /* Filter Bar */
         .pl-filter-row .form-group {
            margin-bottom: 10px;
         }
         .pl-filter-row label {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #333;
         }
         .pl-active-filters {
            margin-top: 4px;
            min-height: 24px;
         }
         .pl-active-filters .label {
            margin: 0 5px 4px 0;
            display: inline-block;
            font-size: 11px;
            padding: 4px 8px;
            font-weight: 600;
         }
         .pl-badge-remove {
            margin-left: 5px;
            cursor: pointer;
            font-weight: 700;
            opacity: 0.85;
         }
         .pl-badge-remove:hover {
            opacity: 1;
         }
         .pl-period-group .btn.active {
            background-color: #06296e;
            border-color: #06296e;
            color: #fff;
         }

         /* Customer Profile Executive Card */
         .pl-cust-card {
            border-left: 4px solid #00c0ef !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 15px;
         }

         /* Smart Executive Intelligence Panel */
         .pl-smart-metric {
            padding: 8px 10px;
            border-right: 1px solid #f0f0f0;
         }
         .pl-smart-metric:last-child {
            border-right: none;
         }
         .pl-smart-metric .metric-lbl {
            font-size: 11px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 3px;
         }
         .pl-smart-metric .metric-val {
            font-size: 16px;
            font-weight: 700;
            color: #222;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
         }
         .pl-smart-metric .metric-sub {
            font-size: 11px;
            color: #777;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
         }
         .pl-highlight-list {
            margin: 0;
            padding: 0;
            list-style: none;
         }
         .pl-highlight-list li {
            padding: 6px 0;
            border-bottom: 1px solid #f4f4f4;
            font-size: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
         }
         .pl-highlight-list li:last-child {
            border-bottom: none;
         }
         .pl-highlight-name {
            font-weight: 600;
            color: #333;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 58%;
         }
         .pl-highlight-val {
            font-weight: 700;
            white-space: nowrap;
         }

         /* Charts */
         .pl-chart-wrap {
            position: relative;
            height: 285px;
         }
         .pl-empty-chart {
            display: none;
            text-align: center;
            color: #777;
            padding-top: 105px;
            font-size: 13px;
         }
         .pl-profit-pos { color: #008d4c; font-weight: 700; }
         .pl-profit-neg { color: #d73925; font-weight: 700; }
         .pl-print-header { display: none; }

         @media (max-width: 991px) {
            .pl-smart-metric { border-right: none; border-bottom: 1px solid #f0f0f0; }
         }
         @media print {
            .main-sidebar, .main-header, .main-footer, .breadcrumb,
            .no-print, .dt-buttons, .dataTables_filter, .dataTables_length,
            .dataTables_paginate, .pl-filter-box {
               display: none !important;
            }
            .content-wrapper {
               margin-left: 0 !important;
               padding-top: 0 !important;
            }
            .pl-print-header {
               display: block !important;
               margin-bottom: 12px;
               border-bottom: 1px solid #ccc;
               padding-bottom: 6px;
            }
         }
      </style>
   </head>
   <body class="hold-transition skin-blue sidebar-mini">
      <div class="wrapper">
         <?php include"sidebar.php"; ?>
         <?php
            $pl_zero_curr = html_entity_decode($CI->currency(number_format(0,2,'.','')), ENT_QUOTES, 'UTF-8');
         ?>
         <!-- Content Wrapper. Contains page content -->
         <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
               <h1>
                  <?=$page_title;?>
                  <small id="pl_period_subtitle">Smart Analytics &amp; Accounting Statement</small>
               </h1>
               <ol class="breadcrumb">
                  <li><a href="<?php echo $base_url; ?>dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
                  <li class="active"><?=$page_title;?></li>
               </ol>
            </section>

            <section class="content">
               <input type="hidden" id="base_url" value="<?php echo $base_url; ?>">

               <!-- Print-only Header -->
               <div class="pl-print-header">
                  <h3 style="margin:0;"><?= $page_title; ?></h3>
                  <small id="pl_print_meta"></small>
               </div>

               <!-- ==================== FILTER PANEL ==================== -->
               <div class="row no-print pl-filter-box">
                  <div class="col-md-12">
                     <div class="box box-primary">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-filter"></i> Filter Options</h3>
                           <div class="box-tools pull-right">
                              <div class="btn-group pl-period-group">
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn" data-period="today">Today</button>
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn" data-period="last7">Last 7 Days</button>
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn" data-period="this_month">This Month</button>
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn" data-period="last_month">Last Month</button>
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn active" data-period="this_year">This Year</button>
                                 <button type="button" class="btn btn-default btn-info btn-sm pl_period_btn" data-period="all">All Time</button>
                              </div>
                           </div>
                        </div>
                        <div class="box-body">
                           <div class="row pl-filter-row">
                              <!-- Date Range -->
                              <div class="col-md-3 col-sm-6">
                                 <div class="form-group">
                                    <label for="pl-daterange-btn">Date Range</label>
                                    <button type="button" class="btn btn-default btn-block" id="pl-daterange-btn" name="pl-daterange-btn" style="text-align:left; overflow:hidden; text-overflow:ellipsis;">
                                       <span><i class="fa fa-calendar"></i> Select Date Range</span>
                                       <i class="fa fa-caret-down pull-right" style="margin-top:3px;"></i>
                                    </button>
                                 </div>
                              </div>

                              <!-- Warehouse -->
                              <div class="col-md-3 col-sm-6">
                                 <div class="form-group">
                                    <label for="warehouse_id"><?= $this->lang->line('warehouse'); ?></label>
                                    <select class="form-control select2" id="warehouse_id" name="warehouse_id" style="width:100%;">
                                       <option value="">All Warehouses</option>
                                       <?php if (!empty($pl_filters['warehouses'])) {
                                          foreach ($pl_filters['warehouses'] as $wh) { ?>
                                             <option value="<?= (int)$wh->id; ?>"><?= htmlspecialchars($wh->warehouse_name); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <!-- Category -->
                              <div class="col-md-3 col-sm-6">
                                 <div class="form-group">
                                    <label for="category_id"><?= $this->lang->line('category'); ?></label>
                                    <select class="form-control select2" id="category_id" name="category_id" style="width:100%;">
                                       <option value="">All Categories</option>
                                       <?php if (!empty($pl_filters['categories'])) {
                                          foreach ($pl_filters['categories'] as $cat) { ?>
                                             <option value="<?= (int)$cat->id; ?>"><?= htmlspecialchars($cat->category_name); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <!-- Brand -->
                              <div class="col-md-3 col-sm-6">
                                 <div class="form-group">
                                    <label for="brand_id"><?= $this->lang->line('brand'); ?></label>
                                    <select class="form-control select2" id="brand_id" name="brand_id" style="width:100%;">
                                       <option value="">All Brands</option>
                                       <?php if (!empty($pl_filters['brands'])) {
                                          foreach ($pl_filters['brands'] as $br) { ?>
                                             <option value="<?= (int)$br->id; ?>"><?= htmlspecialchars($br->brand_name); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>
                           </div>

                           <div class="row pl-filter-row">
                              <!-- Customer -->
                              <div class="col-md-3 col-sm-6">
                                 <div class="form-group">
                                    <label for="customer_id"><i class="fa fa-user text-primary"></i> <?= $this->lang->line('customer'); ?></label>
                                    <select class="form-control select2" id="customer_id" name="customer_id" style="width:100%;">
                                       <option value="">All Customers</option>
                                       <?php if (!empty($pl_filters['customers'])) {
                                          foreach ($pl_filters['customers'] as $cu) {
                                             $cu_label = $cu->customer_name . (!empty($cu->mobile) ? ' (' . $cu->mobile . ')' : ''); ?>
                                             <option value="<?= (int)$cu->id; ?>"><?= htmlspecialchars($cu_label); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <!-- Payment Method (CASH, BANK, CHEQUE, Due) -->
                              <div class="col-md-2 col-sm-6">
                                 <div class="form-group">
                                    <label for="payment_type"><i class="fa fa-credit-card text-success"></i> Payment Method</label>
                                    <select class="form-control select2" id="payment_type" name="payment_type" style="width:100%;">
                                       <option value="">All Methods</option>
                                       <?php if (!empty($pl_filters['payment_types'])) {
                                          foreach ($pl_filters['payment_types'] as $pt) { ?>
                                             <option value="<?= htmlspecialchars($pt->payment_type); ?>"><?= htmlspecialchars($pt->payment_type); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <!-- Salesman / User -->
                              <div class="col-md-2 col-sm-6">
                                 <div class="form-group">
                                    <label for="created_by"><i class="fa fa-id-badge text-purple"></i> Salesman</label>
                                    <select class="form-control select2" id="created_by" name="created_by" style="width:100%;">
                                       <option value="">All Users</option>
                                       <?php if (!empty($pl_filters['users'])) {
                                          foreach ($pl_filters['users'] as $usr) { ?>
                                             <option value="<?= htmlspecialchars($usr->created_by); ?>"><?= htmlspecialchars($usr->created_by); ?></option>
                                       <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <!-- Payment Status -->
                              <div class="col-md-2 col-sm-6">
                                 <div class="form-group">
                                    <label for="payment_status"><?= $this->lang->line('payment_status'); ?></label>
                                    <select class="form-control select2" id="payment_status" name="payment_status" style="width:100%;">
                                       <option value="">All Status</option>
                                       <option value="Paid">Paid</option>
                                       <option value="Partial">Partial</option>
                                       <option value="Unpaid">Unpaid</option>
                                    </select>
                                 </div>
                              </div>

                              <!-- Profitability -->
                              <div class="col-md-1 col-sm-6">
                                 <div class="form-group">
                                    <label for="profit_filter">Profit</label>
                                    <select class="form-control select2" id="profit_filter" name="profit_filter" style="width:100%;">
                                       <option value="">All</option>
                                       <option value="profit">Profitable</option>
                                       <option value="loss">Loss</option>
                                    </select>
                                 </div>
                              </div>

                              <!-- Store (Multi-store admin only) or Action Buttons -->
                              <?php if(store_module() && is_admin()) { ?>
                                 <div class="col-md-2 col-sm-12">
                                    <?php $this->load->view('store/store_code',array('show_store_select_box'=>true,'store_id'=>get_current_store_id(),'div_length'=>'','label_length'=>'','show_all'=>'true')); ?>
                                 </div>
                              <?php } else {
                                 echo "<input type='hidden' name='store_id' id='store_id' value='".get_current_store_id()."'>"; ?>
                                 <div class="col-md-2 col-sm-12">
                                    <div class="form-group">
                                       <label>&nbsp;</label>
                                       <div class="btn-group btn-group-justified">
                                          <div class="btn-group"><button type="button" class="btn btn-primary btn-sm" id="btn_apply_filter" title="Apply Filter"><i class="fa fa-search"></i> Apply</button></div>
                                          <div class="btn-group"><button type="button" class="btn btn-default btn-sm" id="btn_reset_filter" title="Reset Filters"><i class="fa fa-refresh"></i></button></div>
                                          <div class="btn-group"><button type="button" class="btn btn-success btn-sm" id="btn_print_pl" title="Print Report"><i class="fa fa-print"></i></button></div>
                                       </div>
                                    </div>
                                 </div>
                              <?php } ?>
                           </div>

                           <?php if(store_module() && is_admin()) { ?>
                           <div class="row">
                              <div class="col-md-12 text-right" style="margin-bottom:6px;">
                                 <button type="button" class="btn btn-primary btn-sm" id="btn_apply_filter"><i class="fa fa-search"></i> Apply Filter</button>
                                 <button type="button" class="btn btn-default btn-sm" id="btn_reset_filter"><i class="fa fa-refresh"></i> Reset</button>
                                 <button type="button" class="btn btn-success btn-sm" id="btn_print_pl"><i class="fa fa-print"></i> Print</button>
                              </div>
                           </div>
                           <?php } ?>

                           <!-- Active Filter Badges (clickable × to remove single filter) -->
                           <div class="pl-active-filters" id="pl_active_badges"></div>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- Selected Customer Profile Card (Appears dynamically when a specific customer is selected) -->
               <div class="box box-info pl-cust-card no-print" id="pl_cust_profile_box" style="display:none;">
                  <div class="box-header with-border">
                     <h3 class="box-title"><i class="fa fa-user-circle text-info"></i> Customer Intelligence: <strong id="cp_name">-</strong></h3>
                     <div class="box-tools pull-right">
                        <span class="label label-primary" id="cp_code">-</span>
                        <button type="button" class="btn btn-box-tool" id="btn_clear_cust_profile" title="Clear Customer Filter"><i class="fa fa-times"></i></button>
                     </div>
                  </div>
                  <div class="box-body" style="background:#fafafa; padding:10px 15px;">
                     <div class="row">
                        <div class="col-sm-3 pl-smart-metric">
                           <div class="metric-lbl">Contact &amp; City</div>
                           <div class="metric-val" style="font-size:14px;" id="cp_mobile">-</div>
                           <div class="metric-sub" id="cp_address">-</div>
                        </div>
                        <div class="col-sm-3 pl-smart-metric">
                           <div class="metric-lbl">Period Purchases &amp; Profit</div>
                           <div class="metric-val text-primary" id="cp_period_sales">৳ 0.00</div>
                           <div class="metric-sub">Gross Profit: <strong class="text-green" id="cp_period_profit">৳ 0.00</strong> (<span id="cp_margin">0%</span>)</div>
                        </div>
                        <div class="col-sm-3 pl-smart-metric">
                           <div class="metric-lbl">Payment Received (This Period)</div>
                           <div class="metric-val text-green" id="cp_total_paid">৳ 0.00</div>
                           <div class="metric-sub">
                              Cash: <span id="cp_cash_paid">৳ 0.00</span> | Bank: <span id="cp_bank_paid">৳ 0.00</span>
                           </div>
                        </div>
                        <div class="col-sm-3 pl-smart-metric">
                           <div class="metric-lbl">Total Ledger Due (Overall)</div>
                           <div class="metric-val text-red" id="cp_global_due">৳ 0.00</div>
                           <div class="metric-sub">Period Balance Due: <strong class="text-danger" id="cp_period_due">৳ 0.00</strong></div>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- Helpful Empty Filter Notice -->
               <div class="alert alert-warning no-print" id="pl_empty_filter_alert" style="display:none; padding:10px 15px;">
                  <i class="fa fa-exclamation-circle"></i>
                  <strong>No transactions found for this date/filter combination.</strong>
                  The latest data in your database is from <strong>09-09-2026</strong>. Click
                  <button type="button" class="btn btn-xs btn-primary" id="btn_quick_this_year" style="margin:0 4px;"><i class="fa fa-calendar"></i> This Year</button>
                  or
                  <button type="button" class="btn btn-xs btn-default" id="btn_clear_narrow_inline" style="margin-left:2px;"><i class="fa fa-refresh"></i> Clear Filters</button>
               </div>

               <!-- ==================== ROW 1: 4 GRADIENT KPI CARDS (Exact Dashboard Style + Period Delta) ==================== -->
               <div class="row">
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-3 pl-kpi-box">
                        <div class="inner">
                           <h3 id="kpi_total_sales"><?= $pl_zero_curr; ?></h3>
                           <p><?= $this->lang->line('total_sales'); ?> <span class="pl-delta-pill" id="delta_sales" style="display:none;"></span></p>
                           <span class="pl-kpi-sub"><span id="kpi_invoice_count">0</span> Invoices &bull; Qty: <span id="kpi_total_qty">0</span></span>
                        </div>
                        <div class="icon"><i class="fa fa-shopping-cart"></i></div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-1 pl-kpi-box">
                        <div class="inner">
                           <h3 id="kpi_gross_profit"><?= $pl_zero_curr; ?></h3>
                           <p><?= $this->lang->line('gross_profit'); ?> <span class="pl-delta-pill" id="delta_gross" style="display:none;"></span></p>
                           <span class="pl-kpi-sub">Gross Margin: <strong id="kpi_gross_margin">0.00%</strong></span>
                        </div>
                        <div class="icon"><i class="fa fa-line-chart"></i></div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-4 pl-kpi-box">
                        <div class="inner">
                           <h3 id="kpi_total_expense"><?= $pl_zero_curr; ?></h3>
                           <p><?= $this->lang->line('total_expense'); ?> <span class="pl-delta-pill" id="delta_expense" style="display:none;"></span></p>
                           <span class="pl-kpi-sub"><span id="kpi_expense_count">0</span> Entries &bull; Tax: <span id="kpi_net_tax"><?= $pl_zero_curr; ?></span></span>
                        </div>
                        <div class="icon"><i class="fa fa-minus-square-o"></i></div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="small-box bg-2 pl-kpi-box">
                        <div class="inner">
                           <h3 id="kpi_net_profit"><?= $pl_zero_curr; ?></h3>
                           <p><span id="kpi_net_label"><?= $this->lang->line('net_profit'); ?></span> <span class="pl-delta-pill" id="delta_net" style="display:none;"></span></p>
                           <span class="pl-kpi-sub">Net Margin: <strong id="kpi_net_margin">0.00%</strong></span>
                        </div>
                        <div class="icon"><i class="fa fa-money"></i></div>
                     </div>
                  </div>
               </div>

               <!-- ==================== ROW 2: 4 COUNTER INFO BOXES (Exact Dashboard .bg-5 Style, Zero Truncation) ==================== -->
               <div class="row">
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box">
                        <span class="info-box-icon bg-5"><i class="fa fa-cubes"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val" id="kpi_total_cogs"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl">Purchase Cost (COGS)</span>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box">
                        <span class="info-box-icon bg-5"><i class="fa fa-undo"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val" id="kpi_sales_return"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl"><?= $this->lang->line('sales_return'); ?> (<span id="kpi_return_count">0</span>)</span>
                        </div>
                     </div>
                  </div>

                  <div class="clearfix visible-sm-block"></div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box">
                        <span class="info-box-icon bg-5"><i class="fa fa-calendar-minus-o"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val" id="kpi_sales_due"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl"><?= $this->lang->line('sales_due'); ?></span>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box">
                        <span class="info-box-icon bg-5"><i class="fa fa-truck"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val" id="kpi_purchase_due"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl"><?= $this->lang->line('purchase_due'); ?></span>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- ==================== ROW 2.5: PAYMENT METHOD COLLECTIONS BREAKDOWN (CASH, BANK, CHEQUE, DUE) ==================== -->
               <div class="row">
                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box" style="border-left: 4px solid #00a65a;">
                        <span class="info-box-icon bg-green"><i class="fa fa-money"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val text-green" id="kpi_pm_cash"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl">Cash Received</span>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box" style="border-left: 4px solid #0073b7;">
                        <span class="info-box-icon bg-blue"><i class="fa fa-university"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val text-blue" id="kpi_pm_bank"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl">Bank Received</span>
                        </div>
                     </div>
                  </div>

                  <div class="clearfix visible-sm-block"></div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box" style="border-left: 4px solid #605ca8;">
                        <span class="info-box-icon bg-purple"><i class="fa fa-pencil-square-o"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val text-purple" id="kpi_pm_cheque"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl">Cheque Collection</span>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-3 col-sm-6 col-xs-12">
                     <div class="info-box pl-info-box" style="border-left: 4px solid #dd4b39;">
                        <span class="info-box-icon bg-red"><i class="fa fa-clock-o"></i></span>
                        <div class="info-box-content">
                           <span class="pl-info-val text-red" id="kpi_total_due_display"><?= $pl_zero_curr; ?></span>
                           <span class="pl-info-lbl">Total Sales Due</span>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- ==================== ROW 3: SMART ANALYTICS & BUSINESS INTELLIGENCE BAR ==================== -->
               <div class="row">
                  <div class="col-md-8">
                     <div class="box box-primary">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-lightbulb-o text-yellow"></i> Smart Profitability Intelligence</h3>
                           <div class="box-tools pull-right">
                              <span class="label label-default" id="pl_compare_period_lbl">Comparison</span>
                           </div>
                        </div>
                        <div class="box-body">
                           <div class="row">
                              <div class="col-sm-3 pl-smart-metric">
                                 <div class="metric-lbl">Avg Order Value</div>
                                 <div class="metric-val" id="ins_aov"><?= $pl_zero_curr; ?></div>
                                 <div class="metric-sub">Avg Profit/Inv: <strong id="ins_avg_profit"><?= $pl_zero_curr; ?></strong></div>
                              </div>
                              <div class="col-sm-3 pl-smart-metric">
                                 <div class="metric-lbl">Cash Collection Rate</div>
                                 <div class="metric-val"><span id="ins_collection_pct">0%</span></div>
                                 <div class="progress progress-xxs" style="margin:5px 0 3px 0;">
                                    <div class="progress-bar progress-bar-green" id="ins_collection_bar" style="width:0%;"></div>
                                 </div>
                                 <div class="metric-sub">Paid: <span id="ins_paid_amt"><?= $pl_zero_curr; ?></span></div>
                              </div>
                              <div class="col-sm-3 pl-smart-metric">
                                 <div class="metric-lbl">COGS / Sales Ratio</div>
                                 <div class="metric-val"><span id="ins_cogs_ratio">0%</span></div>
                                 <div class="progress progress-xxs" style="margin:5px 0 3px 0;">
                                    <div class="progress-bar progress-bar-aqua" id="ins_cogs_bar" style="width:0%;"></div>
                                 </div>
                                 <div class="metric-sub">Profitable Inv: <strong class="text-green" id="ins_prof_inv">0</strong> / Loss: <strong class="text-red" id="ins_loss_inv">0</strong></div>
                              </div>
                              <div class="col-sm-3 pl-smart-metric">
                                 <div class="metric-lbl">Loss Leakage Detected</div>
                                 <div class="metric-val text-red" id="ins_loss_leakage"><?= $pl_zero_curr; ?></div>
                                 <div class="metric-sub">
                                    <span id="ins_loss_items_cnt">0</span> Loss Items &bull;
                                    <a href="#tab_smart_alerts" class="text-primary no-print" id="lnk_jump_alerts"><strong>Inspect &raquo;</strong></a>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-4">
                     <div class="box box-primary">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-trophy text-yellow"></i> Top Performers</h3>
                        </div>
                        <div class="box-body" style="padding:8px 14px;">
                           <ul class="pl-highlight-list">
                              <li>
                                 <span class="pl-highlight-name"><i class="fa fa-cube text-green"></i> Item: <span id="top_item_name">-</span></span>
                                 <span class="pl-highlight-val text-green" id="top_item_val">-</span>
                              </li>
                              <li>
                                 <span class="pl-highlight-name"><i class="fa fa-user text-blue"></i> Customer: <span id="top_cust_name">-</span></span>
                                 <span class="pl-highlight-val text-primary" id="top_cust_val">-</span>
                              </li>
                              <li>
                                 <span class="pl-highlight-name"><i class="fa fa-id-badge text-purple"></i> Salesman: <span id="top_user_name">-</span></span>
                                 <span class="pl-highlight-val text-purple" id="top_user_val">-</span>
                              </li>
                              <li>
                                 <span class="pl-highlight-name"><i class="fa fa-calendar-check-o text-aqua"></i> Peak: <span id="top_period_name">-</span></span>
                                 <span class="pl-highlight-val text-aqua" id="top_period_val">-</span>
                              </li>
                           </ul>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- ==================== ROW 4: CHARTS (Exact Dashboard Chart.js Style + Margin % & Payment Mode) ==================== -->
               <div class="row">
                  <div class="col-md-8">
                     <div class="box box-primary" id="box_trend_chart">
                        <div class="box-header with-border">
                           <h3 class="box-title"><i class="fa fa-bar-chart"></i> <span id="trend_chart_heading">Sales, Purchase Cost &amp; Gross Profit Trend</span> <small id="trend_granularity_lbl"></small></h3>
                           <div class="box-tools pull-right no-print">
                              <div class="btn-group">
                                 <button type="button" class="btn btn-xs btn-primary pl_chart_type" data-type="bar">Bar</button>
                                 <button type="button" class="btn btn-xs btn-default pl_chart_type" data-type="line">Line</button>
                                 <button type="button" class="btn btn-xs btn-default pl_chart_type" data-type="margin">Margin %</button>
                              </div>
                           </div>
                        </div>
                        <div class="box-body">
                           <div class="pl-chart-wrap">
                              <canvas id="pl_trend_canvas"></canvas>
                              <div class="pl-empty-chart" id="pl_trend_empty"><i class="fa fa-info-circle"></i> No sales records found for the selected filter.</div>
                           </div>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-4">
                     <div class="box box-primary" id="box_pie_chart">
                        <div class="box-header with-border">
                           <h3 class="box-title" id="pie_chart_title"><i class="fa fa-pie-chart"></i> Top Categories</h3>
                           <div class="box-tools pull-right no-print">
                              <div class="btn-group">
                                 <button type="button" class="btn btn-xs btn-primary pl_pie_mode" data-mode="category">Category</button>
                                 <button type="button" class="btn btn-xs btn-default pl_pie_mode" data-mode="payment_type">Method</button>
                                 <button type="button" class="btn btn-xs btn-default pl_pie_mode" data-mode="expense">Expense</button>
                              </div>
                           </div>
                        </div>
                        <div class="box-body">
                           <div class="pl-chart-wrap">
                              <canvas id="pl_doughnut_canvas"></canvas>
                              <div class="pl-empty-chart" id="pl_doughnut_empty"><i class="fa fa-info-circle"></i> No chart data available for this selection.</div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- ==================== ROW 5: TABBED DETAILED & SMART REPORTS ==================== -->
               <div class="row">
                  <div class="col-md-12">
                     <div class="nav-tabs-custom" id="pl_tabs_container">
                        <ul class="nav nav-tabs no-print">
                           <li class="active"><a href="#tab_payments" data-toggle="tab"><i class="fa fa-credit-card text-green"></i> Payment Collections <span class="badge bg-green" id="cnt_payments">0</span></a></li>
                           <li><a href="#tab_smart_alerts" data-toggle="tab"><i class="fa fa-bolt text-yellow"></i> Smart Insights &amp; Alerts <span class="badge bg-red" id="cnt_alerts">0</span></a></li>
                           <li><a href="#tab_statement" data-toggle="tab"><i class="fa fa-file-text-o"></i> Detailed P&amp;L Statement</a></li>
                           <li><a href="#tab_items" data-toggle="tab"><i class="fa fa-cubes"></i> <?= $this->lang->line('item_wise_profit'); ?> <span class="badge bg-aqua" id="cnt_items">0</span></a></li>
                           <li><a href="#tab_invoices" data-toggle="tab"><i class="fa fa-file-o"></i> <?= $this->lang->line('invoice_wise_profit'); ?> <span class="badge bg-aqua" id="cnt_invoices">0</span></a></li>
                           <li><a href="#tab_cat_brand" data-toggle="tab"><i class="fa fa-tags"></i> Category &amp; Brand</a></li>
                           <li><a href="#tab_customers" data-toggle="tab"><i class="fa fa-users"></i> Customer-Wise <span class="badge bg-aqua" id="cnt_customers">0</span></a></li>
                           <li><a href="#tab_users" data-toggle="tab"><i class="fa fa-user"></i> Salesman-Wise <span class="badge bg-aqua" id="cnt_users">0</span></a></li>
                        </ul>

                        <div class="tab-content">
                           <!-- TAB: PAYMENT COLLECTIONS & METHODS BREAKDOWN -->
                           <div class="tab-pane active" id="tab_payments">
                              <div class="row">
                                 <div class="col-md-5">
                                    <div class="box box-default">
                                       <div class="box-header with-border">
                                          <h3 class="box-title"><i class="fa fa-pie-chart text-green"></i> Collection by Payment Method</h3>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="tbl_pm_summary">
                                             <thead class="bg-gray">
                                                <tr>
                                                   <th>Payment Method</th>
                                                   <th class="text-right">Txn Count</th>
                                                   <th class="text-right">Total Amount</th>
                                                   <th class="text-right">Share %</th>
                                                </tr>
                                             </thead>
                                             <tbody><tr><td colspan="4" class="text-center text-muted">Loading...</td></tr></tbody>
                                          </table>
                                       </div>
                                    </div>
                                 </div>
                                 <div class="col-md-7">
                                    <div class="callout callout-info" style="margin-bottom:15px; padding:10px 14px;">
                                       <h4><i class="fa fa-info-circle"></i> Payment Collection Insights</h4>
                                       <p id="pm_callout_text">Tracking Cash, Bank transfers, Cheques, and outstanding balance in real time.</p>
                                    </div>
                                 </div>
                              </div>

                              <div class="row">
                                 <div class="col-md-12">
                                    <h4 class="text-bold" style="margin-top:5px;"><i class="fa fa-list text-primary"></i> Detailed Payment Transactions Log</h4>
                                    <div class="table-responsive">
                                       <table class="table table-bordered table-striped custom_hover" id="tbl_pl_payments" style="width:100%;">
                                          <thead class="bg-gray">
                                             <tr>
                                                <th>#</th>
                                                <th>Payment Code</th>
                                                <th>Payment Date</th>
                                                <th>Invoice No</th>
                                                <th><?= $this->lang->line('customer_name'); ?></th>
                                                <th>Mobile</th>
                                                <th>Method</th>
                                                <th class="text-right">Amount Paid</th>
                                                <th>Cheque / Note</th>
                                                <th>Received By</th>
                                             </tr>
                                          </thead>
                                          <tbody></tbody>
                                       </table>
                                    </div>
                                 </div>
                              </div>
                           </div>

                           <!-- TAB: SMART INSIGHTS, TOP WINNERS/LOSERS & LOSS LEAKAGE ALERTS -->
                           <div class="tab-pane" id="tab_smart_alerts">
                              <div class="row">
                                 <div class="col-md-6">
                                    <div class="box box-success box-solid">
                                       <div class="box-header with-border">
                                          <h3 class="box-title"><i class="fa fa-arrow-circle-up"></i> Top 5 Most Profitable Items</h3>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="tbl_top_winners">
                                             <thead class="bg-gray">
                                                <tr>
                                                   <th>#</th>
                                                   <th>Item Name</th>
                                                   <th class="text-right">Qty</th>
                                                   <th class="text-right">Sales</th>
                                                   <th class="text-right">Gross Profit</th>
                                                   <th class="text-right">Margin</th>
                                                </tr>
                                             </thead>
                                             <tbody><tr><td colspan="6" class="text-center text-muted">Loading...</td></tr></tbody>
                                          </table>
                                       </div>
                                    </div>
                                 </div>

                                 <div class="col-md-6">
                                    <div class="box box-danger box-solid">
                                       <div class="box-header with-border">
                                          <h3 class="box-title"><i class="fa fa-arrow-circle-down"></i> Top 5 Loss-Making Items (Below Cost)</h3>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="tbl_top_losers">
                                             <thead class="bg-gray">
                                                <tr>
                                                   <th>#</th>
                                                   <th>Item Name</th>
                                                   <th class="text-right">Qty</th>
                                                   <th class="text-right">Sales</th>
                                                   <th class="text-right">Loss Amt</th>
                                                   <th class="text-right">Margin</th>
                                                </tr>
                                             </thead>
                                             <tbody><tr><td colspan="6" class="text-center text-muted">Loading...</td></tr></tbody>
                                          </table>
                                       </div>
                                    </div>
                                 </div>
                              </div>

                              <div class="row">
                                 <div class="col-md-12">
                                    <h4 class="text-bold" style="margin-top:4px;">
                                       <i class="fa fa-exclamation-triangle text-red"></i>
                                       Profit Leakage &amp; Low-Margin Audit List
                                       <small>(Items sold below purchase cost or with less than 5% margin — <span id="ins_zero_cost_note"></span>)</small>
                                    </h4>
                                    <div class="table-responsive">
                                       <table class="table table-bordered table-striped custom_hover" id="tbl_pl_alerts" style="width:100%;">
                                          <thead class="bg-gray">
                                             <tr>
                                                <th>#</th>
                                                <th>Alert Type</th>
                                                <th>Item Code</th>
                                                <th>Item Name</th>
                                                <th>Category</th>
                                                <th class="text-right">Sold Qty</th>
                                                <th class="text-right">Sales Total</th>
                                                <th class="text-right">Purchase Cost</th>
                                                <th class="text-right">Profit / Loss</th>
                                                <th class="text-right">Margin %</th>
                                             </tr>
                                          </thead>
                                          <tbody></tbody>
                                       </table>
                                    </div>
                                 </div>
                              </div>
                           </div>

                           <!-- TAB: CLASSIC DETAILED ACCOUNTING STATEMENT -->
                           <div class="tab-pane" id="tab_statement">
                              <div id="pl_statement_notice" class="alert alert-info" style="display:none; padding:8px 14px; margin-bottom:12px;">
                                 <i class="fa fa-info-circle"></i> Note: The accounting statement below reflects store-wide totals for the selected <strong>Date Range</strong>. Use the <strong>Payment Collections, Smart Insights, Item, Invoice, Customer, or Salesman</strong> tabs for granular filtered breakdowns.
                              </div>
                              <div class="row">
                                 <div class="col-md-6">
                                    <div class="box box-default">
                                       <div class="box-header with-border">
                                          <h3 class="box-title">Profit Summary (Accounting)</h3>
                                          <?php $this->load->view('components/export_btn',array('tableId' => 'report-data-2'));?>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="report-data-2">
                                             <tr>
                                                <td><?= $this->lang->line('gross_profit'); ?></td>
                                                <td class="text-right text-bold gross_profit"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('net_profit'); ?></td>
                                                <td class="text-right text-bold tot_net_profit"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                          </table>
                                       </div>
                                    </div>
                                 </div>
                              </div>

                              <div class="row">
                                 <div class="col-md-6">
                                    <div class="box box-primary">
                                       <div class="box-header with-border">
                                          <h3 class="box-title">Opening Stock, Purchase &amp; Purchase Return</h3>
                                          <?php $this->load->view('components/export_btn',array('tableId' => 'report-data'));?>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="report-data">
                                             <tr>
                                                <td><?= $this->lang->line('opening_stock'); ?></td>
                                                <td class="text-right text-bold opening_stock_price"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td colspan="2" class="text-bold font-italic text-primary"><?= $this->lang->line('purchase'); ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_purchase'); ?></td>
                                                <td class="text-right text-bold pur_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_purchase_tax'); ?></td>
                                                <td class="text-right text-bold purchase_tax_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_other_charges_of_purchase'); ?></td>
                                                <td class="text-right text-bold pur_other_charges_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_discount_on_purchase'); ?></td>
                                                <td class="text-right text-bold purchase_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('paid_amount'); ?></td>
                                                <td class="text-right text-bold text-success purchase_paid_amount"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('purchase_due'); ?></td>
                                                <td class="text-right text-bold text-danger purchase_due_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td colspan="2">&nbsp;</td>
                                             </tr>
                                             <tr>
                                                <td colspan="2" class="text-bold font-italic text-primary"><?= $this->lang->line('purchase_return'); ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_purchase_return'); ?></td>
                                                <td class="text-right text-bold pur_return_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_purchase_return_tax'); ?></td>
                                                <td class="text-right text-bold purchase_return_tax_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_other_charges_of_purchase_return'); ?></td>
                                                <td class="text-right text-bold pur_return_other_charges_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_discount_on_purchase_return'); ?></td>
                                                <td class="text-right text-bold purchase_return_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('paid_amount'); ?></td>
                                                <td class="text-right text-bold text-success purchase_return_paid_amount"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('purchase_return_due'); ?></td>
                                                <td class="text-right text-bold text-danger purchase_return_due_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                          </table>
                                       </div>
                                    </div>
                                 </div>

                                 <div class="col-md-6">
                                    <div class="box box-primary">
                                       <div class="box-header with-border">
                                          <h3 class="box-title">Expense, Sales &amp; Sales Return</h3>
                                          <?php $this->load->view('components/export_btn',array('tableId' => 'report-data-4'));?>
                                       </div>
                                       <div class="box-body table-responsive no-padding">
                                          <table class="table table-bordered table-hover" id="report-data-4">
                                             <tr>
                                                <td><?= $this->lang->line('total_expense'); ?></td>
                                                <td class="text-right text-bold exp_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td colspan="2" class="text-bold font-italic text-primary"><?= $this->lang->line('sales'); ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('sales'); ?> (<?= $this->lang->line('before_tax'); ?>)</td>
                                                <td class="text-right text-bold sal_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_sales_tax'); ?></td>
                                                <td class="text-right text-bold sales_tax_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_other_charges_of_sales'); ?></td>
                                                <td class="text-right text-bold sal_other_charges_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_discount_on_sales'); ?></td>
                                                <td class="text-right text-bold sales_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('couponDiscount'); ?></td>
                                                <td class="text-right text-bold coupon_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_sales'); ?></td>
                                                <td class="text-right text-bold text-danger net_sales bg-gray"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('paid_amount'); ?></td>
                                                <td class="text-right text-bold text-success sales_paid_amount"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('sales_due'); ?></td>
                                                <td class="text-right text-bold text-danger sales_due_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td colspan="2" class="text-bold font-italic text-primary"><?= $this->lang->line('sales_return'); ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_sales_return'); ?></td>
                                                <td class="text-right text-bold sal_return_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_sales_return_tax'); ?></td>
                                                <td class="text-right text-bold sales_return_tax_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_other_charges_of_sales_return'); ?></td>
                                                <td class="text-right text-bold sal_return_other_charges_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('couponDiscount'); ?></td>
                                                <td class="text-right text-bold return_coupon_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('total_discount_on_sales_return'); ?></td>
                                                <td class="text-right text-bold sales_return_discount_amt"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('return_total'); ?></td>
                                                <td class="text-right text-bold text-success sales_return_total bg-gray"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('paid_amount'); ?></td>
                                                <td class="text-right text-bold text-success sales_return_paid_amount"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                             <tr>
                                                <td><?= $this->lang->line('sales_return_due'); ?></td>
                                                <td class="text-right text-bold text-danger sales_return_due_total"><?= $pl_zero_curr; ?></td>
                                             </tr>
                                          </table>
                                       </div>
                                    </div>
                                 </div>
                              </div>
                           </div>

                           <!-- TAB: ITEM-WISE PROFIT -->
                           <div class="tab-pane" id="tab_items">
                              <div class="table-responsive">
                                 <table class="table table-bordered table-striped custom_hover" id="tbl_pl_items" style="width:100%;">
                                    <thead class="bg-gray">
                                       <tr>
                                          <th>#</th>
                                          <th>Item Code</th>
                                          <th><?= $this->lang->line('item_name'); ?></th>
                                          <th><?= $this->lang->line('category'); ?></th>
                                          <th><?= $this->lang->line('brand'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('sales_quantity'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('sales_price'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('purchase_price'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('gross_profit'); ?></th>
                                          <th class="text-right">Margin %</th>
                                       </tr>
                                    </thead>
                                    <tbody></tbody>
                                 </table>
                              </div>
                           </div>

                           <!-- TAB: INVOICE-WISE PROFIT -->
                           <div class="tab-pane" id="tab_invoices">
                              <div class="table-responsive">
                                 <table class="table table-bordered table-striped custom_hover" id="tbl_pl_invoices" style="width:100%;">
                                    <thead class="bg-gray">
                                       <tr>
                                          <th>#</th>
                                          <th><?= $this->lang->line('invoice_no'); ?></th>
                                          <th><?= $this->lang->line('sales_date'); ?></th>
                                          <th><?= $this->lang->line('customer_name'); ?></th>
                                          <th>Salesman</th>
                                          <th>Status</th>
                                          <th class="text-right"><?= $this->lang->line('sales_price'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('purchase_price'); ?></th>
                                          <th class="text-right">Discount</th>
                                          <th class="text-right"><?= $this->lang->line('gross_profit'); ?></th>
                                          <th class="text-right">Margin %</th>
                                          <th class="text-right">Due</th>
                                       </tr>
                                    </thead>
                                    <tbody></tbody>
                                 </table>
                              </div>
                           </div>

                           <!-- TAB: CATEGORY & BRAND PROFIT -->
                           <div class="tab-pane" id="tab_cat_brand">
                              <div class="row">
                                 <div class="col-md-6">
                                    <h4 class="text-bold" style="margin-top:0;"><i class="fa fa-folder-open text-primary"></i> Category-Wise Profit</h4>
                                    <div class="table-responsive">
                                       <table class="table table-bordered table-striped custom_hover" id="tbl_pl_categories" style="width:100%;">
                                          <thead class="bg-gray">
                                             <tr>
                                                <th>#</th>
                                                <th><?= $this->lang->line('category'); ?></th>
                                                <th class="text-right">Qty</th>
                                                <th class="text-right">Sales</th>
                                                <th class="text-right">Cost</th>
                                                <th class="text-right">Gross Profit</th>
                                                <th class="text-right">Margin %</th>
                                             </tr>
                                          </thead>
                                          <tbody></tbody>
                                       </table>
                                    </div>
                                 </div>
                                 <div class="col-md-6">
                                    <h4 class="text-bold" style="margin-top:0;"><i class="fa fa-bookmark text-primary"></i> Brand-Wise Profit</h4>
                                    <div class="table-responsive">
                                       <table class="table table-bordered table-striped custom_hover" id="tbl_pl_brands" style="width:100%;">
                                          <thead class="bg-gray">
                                             <tr>
                                                <th>#</th>
                                                <th><?= $this->lang->line('brand'); ?></th>
                                                <th class="text-right">Qty</th>
                                                <th class="text-right">Sales</th>
                                                <th class="text-right">Cost</th>
                                                <th class="text-right">Gross Profit</th>
                                                <th class="text-right">Margin %</th>
                                             </tr>
                                          </thead>
                                          <tbody></tbody>
                                       </table>
                                    </div>
                                 </div>
                              </div>
                           </div>

                           <!-- TAB: CUSTOMER-WISE PROFIT & PAYMENT BREAKDOWN -->
                           <div class="tab-pane" id="tab_customers">
                              <div class="table-responsive">
                                 <table class="table table-bordered table-striped custom_hover" id="tbl_pl_customers" style="width:100%;">
                                    <thead class="bg-gray">
                                       <tr>
                                          <th>#</th>
                                          <th><?= $this->lang->line('customer_name'); ?></th>
                                          <th>Mobile</th>
                                          <th class="text-right">Invoices</th>
                                          <th class="text-right"><?= $this->lang->line('sales_price'); ?></th>
                                          <th class="text-right text-green">Cash Paid</th>
                                          <th class="text-right text-blue">Bank Paid</th>
                                          <th class="text-right text-purple">Cheque Paid</th>
                                          <th class="text-right text-red">Due Amount</th>
                                          <th class="text-right"><?= $this->lang->line('gross_profit'); ?></th>
                                          <th class="text-right">Margin %</th>
                                       </tr>
                                    </thead>
                                    <tbody></tbody>
                                 </table>
                              </div>
                           </div>

                           <!-- TAB: SALESMAN / USER-WISE PROFIT -->
                           <div class="tab-pane" id="tab_users">
                              <div class="table-responsive">
                                 <table class="table table-bordered table-striped custom_hover" id="tbl_pl_users" style="width:100%;">
                                    <thead class="bg-gray">
                                       <tr>
                                          <th>#</th>
                                          <th>Salesman / User</th>
                                          <th class="text-right">Invoices</th>
                                          <th class="text-right">Sold Qty</th>
                                          <th class="text-right"><?= $this->lang->line('sales_price'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('purchase_price'); ?></th>
                                          <th class="text-right"><?= $this->lang->line('gross_profit'); ?></th>
                                          <th class="text-right">Margin %</th>
                                       </tr>
                                    </thead>
                                    <tbody></tbody>
                                 </table>
                              </div>
                           </div>
                        </div>
                        <!-- /.tab-content -->
                     </div>
                     <!-- /.nav-tabs-custom -->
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
      <!-- TABLE EXPORT CODE -->
      <?php include"comman/code_js_export.php"; ?>
      <script src="<?php echo $theme_link; ?>js/sheetjs.js" type="text/javascript"></script>
      <!-- ChartJS (same library as Dashboard) -->
      <script src="<?php echo $theme_link; ?>plugins/chartjs/Chart.min.js"></script>

      <script>
      (function($) {
         'use strict';

         var base_url = $("#base_url").val();
         var VIEW_DATE_FMT = '<?php echo strtoupper($VIEW_DATE); ?>';
         var isAllTime = false;
         var trendChartInst = null;
         var doughnutChartInst = null;
         var currentTrendType = 'bar'; // 'bar', 'line', 'margin'
         var currentPieMode = 'category'; // 'category', 'payment_type', 'expense'
         var lastAnalyticsData = null;
         var dtInstances = {};

         // Exact Dashboard Chart Palette
         var CHART_COLORS = {
            blue: 'rgb(0, 0, 230)',
            red: 'rgb(255, 50, 10)',
            green: 'rgb(0, 179, 0)',
            purple: 'rgb(134, 0, 179)',
            pie: ['#00a65a', '#0073b7', '#605ca8', '#f39c12', '#d81b60', '#39cccc', '#001f3f', '#ff851b']
         };

         function escHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
               .replace(/&/g, '&amp;')
               .replace(/</g, '&lt;')
               .replace(/>/g, '&gt;')
               .replace(/"/g, '&quot;');
         }

         function formatMarginBadge(pct) {
            var num = parseFloat(pct) || 0;
            var cls = (num >= 15) ? 'label-success' : (num >= 0 ? 'label-warning' : 'label-danger');
            return '<span class="label ' + cls + '">' + num.toFixed(2) + '%</span>';
         }

         function formatStatusBadge(status) {
            var s = String(status || 'Unpaid');
            var cls = (s === 'Paid') ? 'label-success' : (s === 'Partial' ? 'label-warning' : 'label-danger');
            return '<span class="label ' + cls + '">' + escHtml(s) + '</span>';
         }

         function formatPaymentTypeBadge(pt) {
            var p = String(pt || 'Other').toUpperCase();
            var cls = 'label-default';
            if (p === 'CASH') cls = 'label-success';
            else if (p === 'BANK') cls = 'label-primary';
            else if (p === 'CHEQUE') cls = 'label-purple' || 'label-info';
            else if (p === 'DUE') cls = 'label-danger';
            return '<span class="label ' + cls + '">' + escHtml(p) + '</span>';
         }

         function setDeltaPill(selector, pctVal, prevLabel) {
            var $el = $(selector);
            if (pctVal === null || pctVal === undefined || isNaN(pctVal)) {
               $el.hide().text('');
               return;
            }
            var num = parseFloat(pctVal);
            var arrow = num > 0 ? '▲ +' : (num < 0 ? '▼ ' : '• ');
            $el.text(arrow + num.toFixed(1) + '%')
               .attr('title', 'Change vs previous period (' + prevLabel + ')')
               .show();
         }

         function setDateRangeLabel(start, end, labelOverride) {
            if (labelOverride) {
               $('#pl-daterange-btn span').html('<i class="fa fa-calendar"></i> ' + labelOverride);
            } else {
               $('#pl-daterange-btn span').html('<i class="fa fa-calendar"></i> ' + start.format(VIEW_DATE_FMT) + ' - ' + end.format(VIEW_DATE_FMT));
            }
         }

         function getFilterPayload() {
            var picker = $('#pl-daterange-btn').data('daterangepicker');
            var from_date = isAllTime ? moment('2000-01-01', 'YYYY-MM-DD').format(VIEW_DATE_FMT) : picker.startDate.format(VIEW_DATE_FMT);
            var to_date   = isAllTime ? moment().format(VIEW_DATE_FMT) : picker.endDate.format(VIEW_DATE_FMT);

            return {
               store_id:       $('#store_id').val() || '',
               from_date:      from_date,
               to_date:        to_date,
               all_time:       isAllTime ? '1' : '0',
               warehouse_id:   $('#warehouse_id').val() || '',
               category_id:    $('#category_id').val() || '',
               brand_id:       $('#brand_id').val() || '',
               customer_id:    $('#customer_id').val() || '',
               payment_type:   $('#payment_type').val() || '',
               created_by:     $('#created_by').val() || '',
               payment_status: $('#payment_status').val() || '',
               profit_filter:  $('#profit_filter').val() || ''
            };
         }

         function updateActiveFilterBadges(payload) {
            var badges = [];
            var periodTxt = isAllTime ? 'All Time' : (payload.from_date + ' to ' + payload.to_date);
            badges.push('<span class="label label-primary"><i class="fa fa-calendar"></i> ' + escHtml(periodTxt) + '</span>');

            var map = [
               { id: '#warehouse_id',   lbl: 'Warehouse' },
               { id: '#category_id',    lbl: 'Category' },
               { id: '#brand_id',       lbl: 'Brand' },
               { id: '#customer_id',    lbl: 'Customer' },
               { id: '#payment_type',   lbl: 'Payment Method' },
               { id: '#created_by',     lbl: 'User' },
               { id: '#payment_status', lbl: 'Status' },
               { id: '#profit_filter',  lbl: 'Profitability' }
            ];
            $.each(map, function(_, item) {
               var val = $(item.id).val();
               if (val) {
                  var txt = $(item.id + ' option:selected').text();
                  badges.push(
                     '<span class="label label-info">' + item.lbl + ': ' + escHtml(txt)
                     + ' <span class="pl-badge-remove" data-target="' + item.id + '" title="Remove filter">&times;</span></span>'
                  );
               }
            });
            $('#pl_active_badges').html(badges.join(' '));
            $('#pl_period_subtitle').text(periodTxt);
            $('#pl_print_meta').text('Period: ' + periodTxt + ' | Generated: ' + moment().format('DD-MM-YYYY HH:mm'));
         }

         function initOrReloadTable(tableId, rowsHtml, colCount) {
            if (dtInstances[tableId]) {
               dtInstances[tableId].destroy();
               delete dtInstances[tableId];
            }
            var $tbl = $('#' + tableId);
            $tbl.find('tbody').html(rowsHtml);

            var exportCols = [];
            for (var c = 0; c < colCount; c++) { exportCols.push(c); }

            dtInstances[tableId] = $tbl.DataTable({
               dom: '<"row margin-bottom-12"<"col-sm-12"<"pull-left"l><"pull-right"fr><"pull-right margin-left-10 "B>>>tip',
               buttons: {
                  buttons: [
                     { extend: 'copy',  className: 'btn bg-teal color-palette btn-flat btn-sm', exportOptions: { columns: exportCols } },
                     { extend: 'excel', className: 'btn bg-teal color-palette btn-flat btn-sm', exportOptions: { columns: exportCols } },
                     { extend: 'pdf',   className: 'btn bg-teal color-palette btn-flat btn-sm', exportOptions: { columns: exportCols }, orientation: 'landscape' },
                     { extend: 'print', className: 'btn bg-teal color-palette btn-flat btn-sm', exportOptions: { columns: exportCols } },
                     { extend: 'csv',   className: 'btn bg-teal color-palette btn-flat btn-sm', exportOptions: { columns: exportCols } },
                     { extend: 'colvis',className: 'btn bg-teal color-palette btn-flat btn-sm', text: 'Columns' }
                  ]
               },
               pageLength: 15,
               lengthMenu: [[10, 15, 25, 50, 100, -1], [10, 15, 25, 50, 100, 'All']],
               order: [],
               autoWidth: false
            });
         }

         function renderTrendChart(trend) {
            if (trendChartInst) {
               trendChartInst.destroy();
               trendChartInst = null;
            }
            var canvas = document.getElementById('pl_trend_canvas');
            if (!trend || !trend.labels || trend.labels.length === 0) {
               $(canvas).hide();
               $('#pl_trend_empty').show();
               $('#trend_granularity_lbl').text('');
               return;
            }
            $('#pl_trend_empty').hide();
            $(canvas).show();
            $('#trend_granularity_lbl').text(trend.granularity === 'day' ? '(Daily)' : '(Monthly)');

            var ctx = canvas.getContext('2d');
            if (currentTrendType === 'margin') {
               $('#trend_chart_heading').text('Gross Profit Margin % Trend');
               trendChartInst = new Chart(ctx, {
                  type: 'line',
                  data: {
                     labels: trend.labels,
                     datasets: [{
                        label: 'Gross Margin (%)',
                        data: trend.margin_pct || [],
                        backgroundColor: 'rgba(134, 0, 179, 0.14)',
                        borderColor: CHART_COLORS.purple,
                        borderWidth: 2,
                        pointRadius: 4,
                        fill: true
                     }]
                  },
                  options: {
                     responsive: true,
                     maintainAspectRatio: false,
                     legend: { display: true, position: 'top', labels: { fontColor: '#333', fontSize: 12 } },
                     tooltips: {
                        callbacks: {
                           label: function(item) {
                              return 'Gross Margin: ' + Number(item.yLabel || 0).toFixed(2) + '%';
                           }
                        }
                     },
                     scales: {
                        yAxes: [{
                           ticks: {
                              callback: function(value) { return value + '%'; }
                           }
                        }]
                     }
                  }
               });
               return;
            }

            $('#trend_chart_heading').text('Sales, Purchase Cost & Gross Profit Trend');
            var isLine = (currentTrendType === 'line');
            trendChartInst = new Chart(ctx, {
               type: currentTrendType,
               data: {
                  labels: trend.labels,
                  datasets: [
                     {
                        label: 'Sales',
                        data: trend.sales,
                        backgroundColor: isLine ? 'rgba(0, 0, 230, 0.12)' : CHART_COLORS.blue,
                        borderColor: CHART_COLORS.blue,
                        borderWidth: isLine ? 2 : 1,
                        fill: isLine
                     },
                     {
                        label: 'Purchase Cost (COGS)',
                        data: trend.cogs,
                        backgroundColor: isLine ? 'rgba(255, 50, 10, 0.10)' : CHART_COLORS.red,
                        borderColor: CHART_COLORS.red,
                        borderWidth: isLine ? 2 : 1,
                        fill: isLine
                     },
                     {
                        label: 'Gross Profit',
                        data: trend.profit,
                        backgroundColor: isLine ? 'rgba(0, 179, 0, 0.12)' : CHART_COLORS.green,
                        borderColor: CHART_COLORS.green,
                        borderWidth: isLine ? 2 : 1,
                        fill: isLine
                     }
                  ]
               },
               options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  legend: { display: true, position: 'top', labels: { fontColor: '#333', fontSize: 12 } },
                  tooltips: {
                     mode: 'index',
                     intersect: false,
                     callbacks: {
                        label: function(tooltipItem, data) {
                           var lbl = data.datasets[tooltipItem.datasetIndex].label || '';
                           var val = Number(tooltipItem.yLabel || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                           return lbl + ': ' + val;
                        }
                     }
                  },
                  scales: {
                     yAxes: [{
                        ticks: {
                           callback: function(value) { return Number(value).toLocaleString(); }
                        }
                     }]
                  }
               }
            });
         }

         function renderDoughnutChart(data) {
            if (doughnutChartInst) {
               doughnutChartInst.destroy();
               doughnutChartInst = null;
            }
            var canvas = document.getElementById('pl_doughnut_canvas');
            var labels = [];
            var values = [];

            if (currentPieMode === 'expense') {
               $('#pie_chart_title').html('<i class="fa fa-pie-chart"></i> Expense Breakdown');
               labels = (data.expense_chart && data.expense_chart.labels) ? data.expense_chart.labels : [];
               values = (data.expense_chart && data.expense_chart.values) ? data.expense_chart.values : [];
            } else if (currentPieMode === 'payment_type') {
               $('#pie_chart_title').html('<i class="fa fa-pie-chart"></i> Collection by Payment Method');
               labels = (data.pm_chart && data.pm_chart.labels) ? data.pm_chart.labels : [];
               values = (data.pm_chart && data.pm_chart.values) ? data.pm_chart.values : [];
            } else {
               $('#pie_chart_title').html('<i class="fa fa-pie-chart"></i> Top Categories (Sales)');
               labels = (data.category_chart && data.category_chart.labels) ? data.category_chart.labels : [];
               values = (data.category_chart && data.category_chart.sales) ? data.category_chart.sales : [];
            }

            if (!labels.length) {
               $(canvas).hide();
               $('#pl_doughnut_empty').show();
               return;
            }
            $('#pl_doughnut_empty').hide();
            $(canvas).show();

            var ctx = canvas.getContext('2d');
            doughnutChartInst = new Chart(ctx, {
               type: 'doughnut',
               data: {
                  labels: labels,
                  datasets: [{
                     data: values,
                     backgroundColor: CHART_COLORS.pie.slice(0, labels.length)
                  }]
               },
               options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  legend: { display: true, position: 'bottom', labels: { fontColor: '#333', fontSize: 11, boxWidth: 12 } },
                  tooltips: {
                     callbacks: {
                        label: function(tooltipItem, chartData) {
                           var lbl = chartData.labels[tooltipItem.index] || '';
                           var val = Number(chartData.datasets[0].data[tooltipItem.index] || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                           return lbl + ': ' + val;
                        }
                     }
                  }
               }
            });
         }

         function renderCustomerProfile(data) {
            var cp = data.customer_profile;
            var s = data.summary || {};
            if (cp && cp.id) {
               $('#cp_name').text(cp.customer_name);
               $('#cp_code').text(cp.customer_code || 'Customer');
               $('#cp_mobile').text(cp.mobile || '-');
               $('#cp_address').text(cp.city + (cp.address && cp.address !== '-' ? ', ' + cp.address : ''));
               $('#cp_period_sales').text(s.total_sales_fmt || '৳ 0.00');
               $('#cp_period_profit').text(s.gross_profit_fmt || '৳ 0.00');
               $('#cp_margin').text((Number(s.gross_margin_pct || 0)).toFixed(2) + '%');
               $('#cp_total_paid').text(s.sales_paid_fmt || '৳ 0.00');
               $('#cp_cash_paid').text(s.pm_cash_fmt || '৳ 0.00');
               $('#cp_bank_paid').text(s.pm_bank_fmt || '৳ 0.00');
               $('#cp_global_due').text(cp.global_due_fmt || '৳ 0.00');
               $('#cp_period_due').text(s.sales_due_fmt || '৳ 0.00');
               $('#pl_cust_profile_box').slideDown(200);
            } else {
               $('#pl_cust_profile_box').slideUp(150);
            }
         }

         function renderPaymentCollections(data) {
            var pms = data.payment_methods_summary || [];
            var totalCollected = (data.summary && data.summary.total_pm_collected) ? data.summary.total_pm_collected : 0;
            var hSummary = '';

            if (!pms.length) {
               hSummary = '<tr><td colspan="4" class="text-center text-muted">No payment records found.</td></tr>';
            } else {
               $.each(pms, function(i, pm) {
                  var pct = (totalCollected > 0) ? ((pm.total_amount / totalCollected) * 100).toFixed(1) : 0;
                  hSummary += '<tr>'
                     + '<td><strong>' + formatPaymentTypeBadge(pm.payment_type) + '</strong></td>'
                     + '<td class="text-right">' + pm.payment_count + '</td>'
                     + '<td class="text-right text-bold">' + escHtml(pm.amount_fmt) + '</td>'
                     + '<td class="text-right"><span class="badge bg-aqua">' + pct + '%</span></td>'
                     + '</tr>';
               });
               hSummary += '<tr class="bg-gray text-bold">'
                  + '<td>Total Payments Collected</td>'
                  + '<td class="text-right">-</td>'
                  + '<td class="text-right">' + (data.summary.total_pm_collected_fmt || '৳ 0.00') + '</td>'
                  + '<td class="text-right"><span class="badge bg-green">100%</span></td>'
                  + '</tr>';
            }
            $('#tbl_pm_summary tbody').html(hSummary);

            // Update Callout text
            var cashFmt = (data.summary && data.summary.pm_cash_fmt) ? data.summary.pm_cash_fmt : '৳ 0.00';
            var bankFmt = (data.summary && data.summary.pm_bank_fmt) ? data.summary.pm_bank_fmt : '৳ 0.00';
            var dueFmt  = (data.summary && data.summary.sales_due_fmt) ? data.summary.sales_due_fmt : '৳ 0.00';
            $('#pm_callout_text').html(
               'In this selection, <strong>' + cashFmt + '</strong> was collected via Cash and <strong>' + bankFmt
               + '</strong> via Bank transfer. Current period sales due is <strong>' + dueFmt + '</strong>.'
            );

            // Payment Transactions Table
            var payments = data.payment_history || [];
            $('#cnt_payments').text(payments.length);
            var hPayments = '';
            $.each(payments, function(idx, p) {
               var invUrl = base_url + 'sales/invoice/' + p.sales_id;
               var note = p.cheque_number ? ('Cheque: ' + escHtml(p.cheque_number)) : (p.payment_note ? escHtml(p.payment_note) : '-');
               hPayments += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td><strong>' + escHtml(p.payment_code) + '</strong></td>'
                  + '<td>' + escHtml(p.payment_date) + '</td>'
                  + '<td><a href="' + invUrl + '" target="_blank" class="text-bold">' + escHtml(p.sales_code) + '</a></td>'
                  + '<td>' + escHtml(p.customer_name) + '</td>'
                  + '<td>' + escHtml(p.mobile) + '</td>'
                  + '<td>' + formatPaymentTypeBadge(p.payment_type) + '</td>'
                  + '<td class="text-right text-bold text-green" data-order="' + p.payment_amt + '">' + escHtml(p.payment_fmt) + '</td>'
                  + '<td>' + note + '</td>'
                  + '<td>' + escHtml(p.created_by) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_payments', hPayments, 10);
         }

         function renderSmartInsights(data) {
            var s = data.summary || {};
            var ins = data.insights || {};
            var cmp = data.comparison || {};

            // Period-over-Period Growth Pills
            if (cmp.enabled) {
               $('#pl_compare_period_lbl').text('vs ' + cmp.prev_label).show();
               setDeltaPill('#delta_sales', cmp.sales_change_pct, cmp.prev_label);
               setDeltaPill('#delta_gross', cmp.gross_profit_change_pct, cmp.prev_label);
               setDeltaPill('#delta_expense', cmp.expense_change_pct, cmp.prev_label);
               setDeltaPill('#delta_net', cmp.net_profit_change_pct, cmp.prev_label);
            } else {
               $('#pl_compare_period_lbl').text('All-Time View').show();
               $('#delta_sales, #delta_gross, #delta_expense, #delta_net').hide();
            }

            // Executive Intelligence Metrics
            $('#ins_aov').text(ins.avg_order_value_fmt || '0.00').attr('title', ins.avg_order_value_fmt || '');
            $('#ins_avg_profit').text(ins.avg_profit_per_invoice_fmt || '0.00');

            var colPct = parseFloat(ins.collection_rate_pct || 0);
            $('#ins_collection_pct').text(colPct.toFixed(1) + '%');
            $('#ins_collection_bar')
               .css('width', Math.min(100, Math.max(0, colPct)) + '%')
               .removeClass('progress-bar-green progress-bar-yellow progress-bar-red')
               .addClass(colPct >= 80 ? 'progress-bar-green' : (colPct >= 50 ? 'progress-bar-yellow' : 'progress-bar-red'));
            $('#ins_paid_amt').text(s.sales_paid_fmt || '0.00');

            var cogsPct = parseFloat(ins.cogs_ratio_pct || 0);
            $('#ins_cogs_ratio').text(cogsPct.toFixed(1) + '%');
            $('#ins_cogs_bar').css('width', Math.min(100, Math.max(0, cogsPct)) + '%');
            $('#ins_prof_inv').text(ins.profitable_invoices || 0);
            $('#ins_loss_inv').text(ins.loss_invoices || 0);

            $('#ins_loss_leakage').text(ins.total_loss_leakage_fmt || '0.00').attr('title', ins.total_loss_leakage_fmt || '');
            $('#ins_loss_items_cnt').text(ins.loss_items_count || 0);
            $('#ins_zero_cost_note').text((ins.zero_cost_rows || 0) + ' line(s) had zero purchase cost');

            // Top Performers
            var ti = ins.top_item || {};
            $('#top_item_name').text(ti.name || '-').attr('title', ti.name || '');
            $('#top_item_val').text(ti.profit_fmt ? (ti.profit_fmt + ' (' + (ti.margin_pct || 0) + '%)') : '-');

            var tc = ins.top_customer || {};
            $('#top_cust_name').text(tc.name || '-').attr('title', tc.name || '');
            $('#top_cust_val').text(tc.sales_fmt || '-');

            var tu = ins.top_salesman || {};
            $('#top_user_name').text(tu.name || '-').attr('title', tu.name || '');
            $('#top_user_val').text(tu.sales_fmt ? (tu.sales_fmt + ' (' + (tu.invoice_count || 0) + ')') : '-');

            var bp = ins.best_period || {};
            $('#top_period_name').text(bp.label || '-');
            $('#top_period_val').text(bp.sales_fmt || '-');

            // Top 5 Winners Table
            var winners = data.top_profitable_items || [];
            var hWin = '';
            if (!winners.length) {
               hWin = '<tr><td colspan="6" class="text-center text-muted">No profitable items in this selection.</td></tr>';
            } else {
               $.each(winners, function(i, r) {
                  hWin += '<tr>'
                     + '<td>' + (i + 1) + '</td>'
                     + '<td><strong>' + escHtml(r.item_name) + '</strong></td>'
                     + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                     + '<td class="text-right">' + escHtml(r.sales_fmt) + '</td>'
                     + '<td class="text-right pl-profit-pos">' + escHtml(r.profit_fmt) + '</td>'
                     + '<td class="text-right">' + formatMarginBadge(r.margin_pct) + '</td>'
                     + '</tr>';
               });
            }
            $('#tbl_top_winners tbody').html(hWin);

            // Top 5 Loss-Making Items Table
            var losers = data.top_loss_items || [];
            var hLose = '';
            if (!losers.length) {
               hLose = '<tr><td colspan="6" class="text-center text-success"><i class="fa fa-check-circle"></i> Great! No loss-making items detected.</td></tr>';
            } else {
               $.each(losers, function(i, r) {
                  hLose += '<tr>'
                     + '<td>' + (i + 1) + '</td>'
                     + '<td><strong>' + escHtml(r.item_name) + '</strong></td>'
                     + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                     + '<td class="text-right">' + escHtml(r.sales_fmt) + '</td>'
                     + '<td class="text-right pl-profit-neg">' + escHtml(r.profit_fmt) + '</td>'
                     + '<td class="text-right">' + formatMarginBadge(r.margin_pct) + '</td>'
                     + '</tr>';
               });
            }
            $('#tbl_top_losers tbody').html(hLose);

            // Loss & Low-Margin Audit Table
            var alerts = data.loss_alerts || [];
            $('#cnt_alerts').text(alerts.length);
            var hAlerts = '';
            $.each(alerts, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               var badgeCls = (r.alert_level === 'danger') ? 'label-danger' : 'label-warning';
               hAlerts += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td><span class="label ' + badgeCls + '">' + escHtml(r.alert_type) + '</span></td>'
                  + '<td>' + escHtml(r.item_code) + '</td>'
                  + '<td>' + escHtml(r.item_name) + '</td>'
                  + '<td>' + escHtml(r.category_name) + '</td>'
                  + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_alerts', hAlerts, 10);
         }

         function renderAllTables(data) {
            // 1. Items
            var items = data.by_item || [];
            $('#cnt_items').text(items.length);
            var hItems = '';
            $.each(items, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               hItems += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td>' + escHtml(r.item_code) + '</td>'
                  + '<td>' + escHtml(r.item_name) + '</td>'
                  + '<td>' + escHtml(r.category_name) + '</td>'
                  + '<td>' + escHtml(r.brand_name) + '</td>'
                  + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_items', hItems, 10);

            // 2. Invoices
            var invoices = data.by_invoice || [];
            $('#cnt_invoices').text(invoices.length);
            var hInv = '';
            $.each(invoices, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               var invUrl = base_url + 'sales/invoice/' + r.sales_id;
               hInv += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td><a href="' + invUrl + '" target="_blank" class="text-bold">' + escHtml(r.sales_code) + '</a></td>'
                  + '<td>' + escHtml(r.sales_date) + '</td>'
                  + '<td>' + escHtml(r.customer_name) + '</td>'
                  + '<td>' + escHtml(r.created_by) + '</td>'
                  + '<td>' + formatStatusBadge(r.payment_status) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.discount_amt + '">' + escHtml(r.discount_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '<td class="text-right">' + escHtml(r.due_fmt) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_invoices', hInv, 12);

            // 3. Categories
            var cats = data.by_category || [];
            var hCats = '';
            $.each(cats, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               hCats += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td>' + escHtml(r.category_name) + '</td>'
                  + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_categories', hCats, 7);

            // 4. Brands
            var brands = data.by_brand || [];
            var hBrands = '';
            $.each(brands, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               hBrands += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td>' + escHtml(r.brand_name) + '</td>'
                  + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_brands', hBrands, 7);

            // 5. Customers with Payment Breakdown (Cash, Bank, Cheque, Due)
            var custs = data.by_customer || [];
            $('#cnt_customers').text(custs.length);
            var hCusts = '';
            $.each(custs, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               hCusts += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td><a href="javascript:void(0);" class="pl-quick-cust-filter text-bold" data-id="' + r.customer_id + '">' + escHtml(r.customer_name) + '</a></td>'
                  + '<td>' + escHtml(r.mobile) + '</td>'
                  + '<td class="text-right">' + r.invoice_count + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right text-green" data-order="' + (r.cash_paid || 0) + '">' + escHtml(r.cash_paid_fmt || '৳ 0.00') + '</td>'
                  + '<td class="text-right text-blue" data-order="' + (r.bank_paid || 0) + '">' + escHtml(r.bank_paid_fmt || '৳ 0.00') + '</td>'
                  + '<td class="text-right text-purple" data-order="' + (r.cheque_paid || 0) + '">' + escHtml(r.cheque_paid_fmt || '৳ 0.00') + '</td>'
                  + '<td class="text-right text-red" data-order="' + (r.due_amount || 0) + '">' + escHtml(r.due_fmt || '৳ 0.00') + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_customers', hCusts, 11);

            // 6. Salesman / Users
            var users = data.by_user || [];
            $('#cnt_users').text(users.length);
            var hUsers = '';
            $.each(users, function(idx, r) {
               var pCls = r.gross_profit >= 0 ? 'pl-profit-pos' : 'pl-profit-neg';
               hUsers += '<tr>'
                  + '<td>' + (idx + 1) + '</td>'
                  + '<td><strong>' + escHtml(r.username) + '</strong></td>'
                  + '<td class="text-right">' + r.invoice_count + '</td>'
                  + '<td class="text-right">' + escHtml(r.sold_qty_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.sales_total + '">' + escHtml(r.sales_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.cogs + '">' + escHtml(r.cogs_fmt) + '</td>'
                  + '<td class="text-right ' + pCls + '" data-order="' + r.gross_profit + '">' + escHtml(r.profit_fmt) + '</td>'
                  + '<td class="text-right" data-order="' + r.margin_pct + '">' + formatMarginBadge(r.margin_pct) + '</td>'
                  + '</tr>';
            });
            initOrReloadTable('tbl_pl_users', hUsers, 8);
         }

         function loadAllReports() {
            var payload = getFilterPayload();
            updateActiveFilterBadges(payload);

            $('#box_trend_chart, #box_pie_chart').append('<div class="overlay pl-loader"><i class="fa fa-refresh fa-spin"></i></div>');

            // 1. Classic Accounting Statement (preserves 100% original fields)
            $.post(base_url + 'reports/get_profit_loss_report', {
               store_id:     payload.store_id,
               warehouse_id: payload.warehouse_id,
               from_date:    payload.from_date,
               to_date:      payload.to_date
            }, function(result) {
               try {
                  var data = (typeof result === 'string') ? jQuery.parseJSON(result) : result;
                  $.each(data, function(index, element) {
                     $('.' + index).html(element);
                  });
               } catch (e) {}
            });

            // 2. Modern Multi-Filter Smart Analytics
            $.post(base_url + 'reports/get_modern_profit_loss', payload, function(res) {
               $('.pl-loader').remove();
               var data = (typeof res === 'string') ? jQuery.parseJSON(res) : res;
               lastAnalyticsData = data;

               var s = data.summary || {};
               $('#kpi_total_sales').text(s.total_sales_fmt || '0.00').attr('title', s.total_sales_fmt || '');
               $('#kpi_invoice_count').text(s.invoice_count || 0);
               $('#kpi_total_qty').text(s.total_qty_fmt || '0');

               $('#kpi_gross_profit').text(s.gross_profit_fmt || '0.00').attr('title', s.gross_profit_fmt || '');
               $('#kpi_gross_margin').text((Number(s.gross_margin_pct || 0)).toFixed(2) + '%');

               $('#kpi_total_expense').text(s.total_expense_fmt || '0.00').attr('title', s.total_expense_fmt || '');
               $('#kpi_expense_count').text(s.expense_count || 0);
               $('#kpi_net_tax').text(s.net_tax_fmt || '0.00');

               $('#kpi_net_profit').text(s.net_profit_fmt || '0.00').attr('title', s.net_profit_fmt || '');
               $('#kpi_net_margin').text((Number(s.net_margin_pct || 0)).toFixed(2) + '%');
               $('#kpi_net_label').text((Number(s.net_profit || 0) < 0) ? 'Net Loss' : '<?= $this->lang->line('net_profit'); ?>');

               $('#kpi_total_cogs').text(s.total_cogs_fmt || '0.00').attr('title', s.total_cogs_fmt || '');
               $('#kpi_sales_return').text(s.sales_return_fmt || '0.00').attr('title', s.sales_return_fmt || '');
               $('#kpi_return_count').text(s.sales_return_count || 0);
               $('#kpi_sales_due').text(s.sales_due_fmt || '0.00').attr('title', s.sales_due_fmt || '');
               $('#kpi_purchase_due').text(s.purchase_due_fmt || '0.00').attr('title', s.purchase_due_fmt || '');

               // Payment Method Collection KPIs
               $('#kpi_pm_cash').text(s.pm_cash_fmt || '৳ 0.00');
               $('#kpi_pm_bank').text(s.pm_bank_fmt || '৳ 0.00');
               $('#kpi_pm_cheque').text(s.pm_cheque_fmt || '৳ 0.00');
               $('#kpi_total_due_display').text(s.sales_due_fmt || '৳ 0.00');

               if (s.has_narrow_filter) {
                  $('#pl_statement_notice').show();
               } else {
                  $('#pl_statement_notice').hide();
               }

               if (Number(s.invoice_count || 0) === 0) {
                  $('#pl_empty_filter_alert').show();
               } else {
                  $('#pl_empty_filter_alert').hide();
               }

               renderCustomerProfile(data);
               renderPaymentCollections(data);
               renderSmartInsights(data);
               renderTrendChart(data.trend);
               renderDoughnutChart(data);
               renderAllTables(data);
            }).fail(function() {
               $('.pl-loader').remove();
               if (typeof toastr !== 'undefined') {
                  toastr.error('Failed to load Profit & Loss analytics.');
               }
            });
         }

         function applyQuickPeriod(period) {
            var picker = $('#pl-daterange-btn').data('daterangepicker');
            var start = moment().startOf('year');
            var end   = moment();
            isAllTime = false;

            if (period === 'today') {
               start = moment();
               end   = moment();
            } else if (period === 'last7') {
               start = moment().subtract(6, 'days');
               end   = moment();
            } else if (period === 'this_month') {
               start = moment().startOf('month');
               end   = moment().endOf('month');
            } else if (period === 'last_month') {
               start = moment().subtract(1, 'month').startOf('month');
               end   = moment().subtract(1, 'month').endOf('month');
            } else if (period === 'this_year') {
               start = moment().startOf('year');
               end   = moment();
            } else if (period === 'all') {
               isAllTime = true;
               start = moment('2000-01-01', 'YYYY-MM-DD');
               end   = moment();
            }

            picker.setStartDate(start);
            picker.setEndDate(end);
            setDateRangeLabel(start, end, isAllTime ? 'All Time' : null);

            $('.pl_period_btn').removeClass('active');
            $('.pl_period_btn[data-period="' + period + '"]').addClass('active');
            loadAllReports();
         }

         function clearNarrowFilters() {
            $('#warehouse_id, #category_id, #brand_id, #customer_id, #payment_type, #created_by, #payment_status, #profit_filter')
               .val('')
               .trigger('change.select2');
            loadAllReports();
         }

         $(document).ready(function() {
            var initStart = moment().startOf('year');
            var initEnd   = moment();

            $('#pl-daterange-btn').daterangepicker({
               ranges: {
                  'Today':        [moment(), moment()],
                  'Yesterday':    [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                  'Last 7 Days':  [moment().subtract(6, 'days'), moment()],
                  'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                  'This Month':   [moment().startOf('month'), moment().endOf('month')],
                  'Last Month':   [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                  'This Year':    [moment().startOf('year'), moment()],
                  'Last Year':    [moment().subtract(1, 'year').startOf('year'), moment().subtract(1, 'year').endOf('year')]
               },
               startDate: initStart,
               endDate:   initEnd
            }, function(start, end) {
               isAllTime = false;
               $('.pl_period_btn').removeClass('active');
               setDateRangeLabel(start, end);
            });

            setDateRangeLabel(initStart, initEnd);

            $('#pl-daterange-btn').on('apply.daterangepicker', function(ev, picker) {
               isAllTime = false;
               $('.pl_period_btn').removeClass('active');
               setDateRangeLabel(picker.startDate, picker.endDate);
               loadAllReports();
            });

            $('.pl_period_btn').on('click', function() {
               applyQuickPeriod($(this).data('period'));
            });

            $('#btn_apply_filter').on('click', function() {
               loadAllReports();
            });

            $('#warehouse_id, #category_id, #brand_id, #customer_id, #payment_type, #created_by, #payment_status, #profit_filter, #store_id').on('change', function() {
               loadAllReports();
            });

            // Quick click on customer in table sets the customer filter
            $(document).on('click', '.pl-quick-cust-filter', function(e) {
               e.preventDefault();
               var cid = $(this).data('id');
               if (cid) {
                  $('#customer_id').val(cid).trigger('change.select2');
                  $('html, body').animate({ scrollTop: $('#pl_cust_profile_box').offset().top - 70 }, 250);
               }
            });

            $('#btn_clear_cust_profile').on('click', function() {
               $('#customer_id').val('').trigger('change.select2');
            });

            // Remove individual filter badge on × click
            $(document).on('click', '.pl-badge-remove', function() {
               var target = $(this).data('target');
               if (target) {
                  $(target).val('').trigger('change.select2');
                  loadAllReports();
               }
            });

            $('#btn_clear_narrow_inline').on('click', function() {
               clearNarrowFilters();
            });

            $('#btn_quick_this_year').on('click', function() {
               clearNarrowFilters();
               applyQuickPeriod('this_year');
            });

            $('#btn_reset_filter').on('click', function() {
               $('#warehouse_id, #category_id, #brand_id, #customer_id, #payment_type, #created_by, #payment_status, #profit_filter')
                  .val('')
                  .trigger('change.select2');
               applyQuickPeriod('this_year');
            });

            $('#btn_print_pl').on('click', function() {
               window.print();
            });

            $('#lnk_jump_alerts').on('click', function(e) {
               e.preventDefault();
               $('a[href="#tab_smart_alerts"]').tab('show');
               $('html, body').animate({ scrollTop: $('#pl_tabs_container').offset().top - 60 }, 250);
            });

            $('.pl_chart_type').on('click', function() {
               currentTrendType = $(this).data('type');
               $('.pl_chart_type').removeClass('btn-primary').addClass('btn-default');
               $(this).removeClass('btn-default').addClass('btn-primary');
               if (lastAnalyticsData) {
                  renderTrendChart(lastAnalyticsData.trend);
               }
            });

            $('.pl_pie_mode').on('click', function() {
               currentPieMode = $(this).data('mode');
               $('.pl_pie_mode').removeClass('btn-primary').addClass('btn-default');
               $(this).removeClass('btn-default').addClass('btn-primary');
               if (lastAnalyticsData) {
                  renderDoughnutChart(lastAnalyticsData);
               }
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
               $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });

            // Initial load with This Year (shows live 2026 data immediately)
            loadAllReports();
         });
      })(jQuery);
      </script>
      <!-- Make sidebar menu highlighter/selector -->
      <script>$(".<?php echo basename(__FILE__,'.php');?>-active-li , .reports-menu").addClass("active");</script>
   </body>
</html>
