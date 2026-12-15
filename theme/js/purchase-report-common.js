function initPurchaseReportPage(cfg) {
  var endpoint = cfg.endpoint;
  var hasPayable = !!cfg.hasPayable;
  var entityParam = cfg.entityParam || 'supplier_id';
  var entitySelector = cfg.entitySelector || '#supplier_id';
  var dueParam = cfg.dueParam || (hasPayable ? 'show_account_payble' : '');
  var dueSelector = cfg.dueSelector || (hasPayable ? '#show_account_payble' : '');
  var hasUserFilter = !!cfg.hasUserFilter;
  var currentViewAll = 'yes';

  function loadReport() {
    var base_url = $("#base_url").val();
    var from_date = $("#from_date").val();
    var to_date = $("#to_date").val();
    var entity_id = $(entitySelector).val() || '';
    var warehouse_id = $("#warehouse_id").val() || '';
    var store_id = $("#store_id").val() || '';
    var payment_status = $("#payment_status").val() || '';
    var item_id = $("#filter_item_id").val() || '';
    var item_search = $.trim($("#pur_invoice_search").val() || '');
    var csrf_val = $('input[name="csrf_test_name"]').val() || '';
    var urlParams = new URLSearchParams(window.location.search);
    var seg_id = urlParams.get('segment_id') || '';

    if (currentViewAll === 'no') {
      if (!from_date) {
        toastr["warning"]("Select From Date!");
        $("#from_date").focus();
        return;
      }
      if (!to_date) {
        toastr["warning"]("Select To Date!");
        $("#to_date").focus();
        return;
      }
    }

    var payload = {
      item_id: item_id,
      view_all: currentViewAll,
      from_date: from_date,
      to_date: to_date,
      store_id: store_id,
      warehouse_id: warehouse_id,
      payment_status: payment_status,
      item_search: item_search,
      response_type: 'json'
    };
    payload[entityParam] = entity_id;
    if (csrf_val) { payload.csrf_test_name = csrf_val; }
    if (seg_id) { payload.segment_id = seg_id; }
    if (dueParam && dueSelector) {
      payload[dueParam] = $(dueSelector).prop("checked") ? 1 : 0;
    }
    if (hasUserFilter) {
      payload.created_by = $("#created_by").val() || '';
    }

    $(".box").append('<div class="overlay"><i class="fa fa-refresh fa-spin"></i></div>');
    $.post(base_url + endpoint, payload, function (res) {
      if (res && typeof res === 'object' && res.kpi) {
        $("#kpi_invoices").text(res.kpi.invoice_count);
        $("#kpi_qty").text(res.kpi.total_qty);
        $("#kpi_total").text(res.kpi.total_amount);
        $("#kpi_paid").text(res.kpi.total_paid);
        $("#kpi_due").text(res.kpi.total_due);
        $("#tbodyid").empty().append(res.tbody || '');
      } else {
        $("#tbodyid").empty().append(res);
      }
      $(".overlay").remove();
    }).fail(function () {
      $(".overlay").remove();
      toastr["error"]("Failed to load report data.");
    });
  }

  $(document).on("click", ".pur-preset-btn", function () {
    $(".pur-preset-btn").removeClass("active");
    $(this).addClass("active");
    var p = $(this).data("preset");
    $("#from_date").val($(this).data("from"));
    $("#to_date").val($(this).data("to"));
    currentViewAll = (p === 'all') ? 'yes' : 'no';
    loadReport();
  });

  $("#from_date, #to_date").on("change", function () {
    currentViewAll = 'no';
    $(".pur-preset-btn").removeClass("active");
  });

  $("#view").on("click", function () {
    if (!$(".pur-preset-btn[data-preset='all']").hasClass("active")) {
      currentViewAll = 'no';
    }
    loadReport();
  });

  var changeSelectors = "#payment_status, #warehouse_id, #filter_item_id, " + entitySelector;
  if (hasUserFilter) { changeSelectors += ", #created_by"; }
  $(changeSelectors).on("change", function () {
    loadReport();
  });

  if (dueSelector) {
    $(dueSelector).on("change ifChanged", function () {
      loadReport();
    });
  }

  $("#pur_invoice_search").on("keyup", function (e) {
    if (e.keyCode === 13) {
      loadReport();
    }
  });

  $("#reset_filters").on("click", function () {
    $("#warehouse_id").val('').trigger('change.select2');
    $(entitySelector).val(null).trigger('change.select2');
    $("#filter_item_id").val(null).trigger('change.select2');
    $("#payment_status").val('');
    if (hasUserFilter) { $("#created_by").val('').trigger('change.select2'); }
    $("#pur_invoice_search").val('');
    if (dueSelector) {
      $(dueSelector).prop('checked', false);
      if (typeof $(dueSelector).iCheck === 'function') {
        $(dueSelector).iCheck('uncheck');
      }
    }
    var $allBtn = $(".pur-preset-btn[data-preset='all']");
    $(".pur-preset-btn").removeClass("active");
    $allBtn.addClass("active");
    $("#from_date").val($allBtn.data("from"));
    $("#to_date").val($allBtn.data("to"));
    currentViewAll = 'yes';
    loadReport();
  });

  $(document).ready(function () {
    var $allBtn = $(".pur-preset-btn[data-preset='all']");
    if ($allBtn.length) {
      $("#from_date").val($allBtn.data("from"));
      $("#to_date").val($allBtn.data("to"));
    }
    currentViewAll = 'yes';
    loadReport();
  });
}
