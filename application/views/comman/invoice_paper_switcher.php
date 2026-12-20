<?php
$paper_size = (isset($paper_size) && $paper_size === 'half_a4') ? 'half_a4' : 'a4';
$is_pdf = !empty($is_pdf);
$sales_id = isset($sales_id) ? (int)$sales_id : 0;
$pdf_url_a4 = isset($pdf_url_a4) ? $pdf_url_a4 : (($sales_id > 0) ? base_url('pdf/sales/' . $sales_id . '?paper=a4') : '');
$pdf_url_half = isset($pdf_url_half) ? $pdf_url_half : (($sales_id > 0) ? base_url('pdf/sales/' . $sales_id . '?paper=half_a4') : '');
$part = isset($part) ? $part : 'head';

if ($part === 'head') :
?>
<style id="dynamic-page-size">
<?php if ($paper_size === 'half_a4') : ?>
  <?php if ($is_pdf) : ?>
  @page { margin: 8px 14px; }
  <?php else : ?>
  @page { size: A4 portrait; margin: 5mm 8mm; }
  <?php endif; ?>
<?php else : ?>
  <?php if ($is_pdf) : ?>
  @page { margin: 10px 18px; }
  <?php else : ?>
  @page { size: A4 portrait; margin: 6mm 10mm; }
  <?php endif; ?>
<?php endif; ?>
</style>
<style>
  .inv-paper-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: #1e293b;
    color: #f8fafc;
    padding: 8px 14px;
    margin: 0 auto 10px auto;
    border-radius: 6px;
    font-family: Arial, sans-serif;
    font-size: 12px;
    max-width: 210mm;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
  }
  .inv-paper-toolbar .inv-pt-group {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .inv-paper-toolbar .inv-pt-btn {
    border: 1px solid #475569;
    background: #334155;
    color: #e2e8f0;
    padding: 5px 11px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    line-height: 1.2;
  }
  .inv-paper-toolbar .inv-pt-btn:hover { background: #475569; color: #fff; }
  .inv-paper-toolbar .inv-pt-btn.active {
    background: #16a34a;
    border-color: #22c55e;
    color: #fff;
  }
  .inv-paper-toolbar .inv-pt-btn.btn-print {
    background: #0284c7;
    border-color: #38bdf8;
    color: #fff;
  }
  .inv-paper-toolbar .inv-pt-btn.btn-pdf {
    background: #dc2626;
    border-color: #f87171;
    color: #fff;
  }
  @media screen {
    body.paper-full-a4 #mytable,
    body.paper-full-a4 .invoice-sheet-wrap,
    body.paper-half-a4 #mytable,
    body.paper-half-a4 .invoice-sheet-wrap {
      max-width: 210mm;
      margin-left: auto;
      margin-right: auto;
    }
  }
  /* Both Full A4 and Half A4 grow dynamically with item rows — no empty page stretch */
  html, body.paper-full-a4, body.paper-half-a4 {
    height: auto !important;
    min-height: 0 !important;
  }
  #mytable, #mytable table {
    height: auto !important;
  }
  /* Circular logo without red background, bigger and centered */
  body.paper-full-a4 thead img,
  body.paper-half-a4 thead img {
    border-radius: 50%;
    object-fit: contain;
    display: block;
    margin: 0 auto;
    background: transparent !important;
  }
  body.paper-full-a4 thead img {
    width: 82px !important;
    height: 82px !important;
    max-height: 82px !important;
  }
  /* Full A4 (210mm x 297mm) Portrait — comfortably fits 20+ items on 1 page */
  body.paper-full-a4 {
    font-size: 9.5px !important;
    margin: 4px 8px !important;
    line-height: 1.2 !important;
  }
  body.paper-full-a4 caption span {
    font-size: 15px !important;
  }
  body.paper-full-a4 th,
  body.paper-full-a4 td {
    padding: 2px 4px !important;
    font-size: 9.5px !important;
    line-height: 1.2 !important;
  }
  body.paper-full-a4 span[style*="font-size: 25px"],
  body.paper-full-a4 span[style*="font-size:25px"],
  body.paper-full-a4 .inv-store-name {
    font-size: 17px !important;
    font-weight: 700;
    line-height: 1.2;
  }
  body.paper-full-a4 .inv-store-info-td {
    padding-left: 6px !important;
  }
  body.paper-full-a4 td[style*="height:50px"],
  body.paper-full-a4 td[style*="height:80px"] {
    height: 28px !important;
  }
  body.paper-full-a4 .amt-in-word,
  body.paper-full-a4 .amt-in-word i {
    font-size: 9px !important;
  }
  /* Half A4 (Portrait Top Half of A4) Compact Dynamic Layout */
  body.paper-half-a4 {
    font-size: 9.5px !important;
    margin: 4px 8px !important;
    line-height: 1.25 !important;
  }
  body.paper-half-a4 caption span {
    font-size: 14px !important;
  }
  body.paper-half-a4 th,
  body.paper-half-a4 td {
    padding: 2px 4px !important;
    font-size: 9.5px !important;
    line-height: 1.25 !important;
    height: auto !important;
  }
  body.paper-half-a4 thead img {
    width: 86px !important;
    height: 86px !important;
    max-height: 86px !important;
  }
  body.paper-half-a4 span[style*="font-size: 25px"],
  body.paper-half-a4 span[style*="font-size:25px"],
  body.paper-half-a4 .inv-store-name {
    font-size: 16px !important;
    font-weight: 700;
    line-height: 1.2;
  }
  body.paper-half-a4 .inv-store-info-td {
    padding-left: 6px !important;
  }
  body.paper-half-a4 td[style*="height:50px"],
  body.paper-half-a4 td[style*="height:80px"] {
    height: 28px !important;
  }
  body.paper-half-a4 .amt-in-word,
  body.paper-half-a4 .amt-in-word i {
    font-size: 9px !important;
  }
  @media print {
    .no-print, .inv-paper-toolbar { display: none !important; }
    body.paper-half-a4, body.paper-full-a4 { margin: 0 !important; }
    body.paper-half-a4 #mytable,
    body.paper-half-a4 .invoice-sheet-wrap,
    body.paper-full-a4 #mytable,
    body.paper-full-a4 .invoice-sheet-wrap {
      max-width: 100% !important;
      border-bottom: none !important;
    }
  }
</style>
<?php elseif ($part === 'toolbar' && !$is_pdf) : ?>
<div class="inv-paper-toolbar no-print" id="inv_paper_toolbar">
  <div class="inv-pt-group">
    <span style="font-weight:700; color:#cbd5e1; margin-right:4px;">Paper Size:</span>
    <button type="button" id="btn_paper_a4" class="inv-pt-btn <?= ($paper_size === 'a4') ? 'active' : ''; ?>" onclick="setInvoicePaperSize('a4')">
      Full A4 (Portrait)
    </button>
    <button type="button" id="btn_paper_half" class="inv-pt-btn <?= ($paper_size === 'half_a4') ? 'active' : ''; ?>" onclick="setInvoicePaperSize('half_a4')">
      Half A4 (অর্ধেক A4 - Portrait)
    </button>
    <span id="inv_paper_hint" style="font-size:11px; color:#94a3b8; margin-left:6px;">
      <?= ($paper_size === 'half_a4') ? 'Half A4 (Portrait Top-Half)' : 'Full A4 (Portrait 210&times;297mm)'; ?>
    </span>
  </div>
  <div class="inv-pt-group">
    <?php if (!empty($pdf_url_a4) && !empty($pdf_url_half)) : ?>
    <a href="<?= ($paper_size === 'half_a4') ? $pdf_url_half : $pdf_url_a4; ?>" id="btn_invoice_pdf_dl" data-a4="<?= htmlspecialchars($pdf_url_a4); ?>" data-half="<?= htmlspecialchars($pdf_url_half); ?>" target="_blank" class="inv-pt-btn btn-pdf">
      Download PDF
    </a>
    <?php endif; ?>
    <button type="button" class="inv-pt-btn btn-print" onclick="window.print()">
      Print Invoice
    </button>
  </div>
</div>
<script>
function setInvoicePaperSize(size) {
  var isHalf = (size === 'half_a4');
  document.body.classList.remove('paper-full-a4', 'paper-half-a4');
  document.body.classList.add(isHalf ? 'paper-half-a4' : 'paper-full-a4');
  document.documentElement.style.height = 'auto';
  document.documentElement.style.minHeight = '0';

  var tbl = document.getElementById('mytable');
  if (tbl) {
    tbl.setAttribute('height', 'auto');
    tbl.style.height = 'auto';
  }

  var styleEl = document.getElementById('dynamic-page-size');
  if (styleEl) {
    styleEl.textContent = isHalf
      ? '@page { size: A4 portrait; margin: 5mm 8mm; }'
      : '@page { size: A4 portrait; margin: 6mm 10mm; }';
  }

  var btnA4 = document.getElementById('btn_paper_a4');
  var btnHalf = document.getElementById('btn_paper_half');
  var hint = document.getElementById('inv_paper_hint');
  var pdfBtn = document.getElementById('btn_invoice_pdf_dl');
  if (btnA4) btnA4.classList.toggle('active', !isHalf);
  if (btnHalf) btnHalf.classList.toggle('active', isHalf);
  if (hint) hint.textContent = isHalf ? 'Half A4 (Portrait Top-Half)' : 'Full A4 (Portrait 210×297mm)';
  if (pdfBtn) {
    pdfBtn.href = isHalf ? pdfBtn.getAttribute('data-half') : pdfBtn.getAttribute('data-a4');
  }

  try {
    if (window.history && window.history.replaceState) {
      var u = new URL(window.location.href);
      u.searchParams.set('paper', isHalf ? 'half_a4' : 'a4');
      window.history.replaceState({}, '', u.toString());
    }
  } catch (e) {}
}
</script>
<?php endif; ?>
