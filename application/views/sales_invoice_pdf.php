<!-- application/views/sales_invoice_pdf.php -->
<!DOCTYPE html>
<html>
<head>
    <style>
      body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
      table { width: 100%; border-collapse: collapse; margin-top: 20px; }
      th, td { border: 1px solid #000; padding: 5px; }
      th { background: #eee; }
      .text-right { text-align: right; }
      .text-center { text-align: center; }
      h2, h3 { margin: 0; }
    </style>
</head>
<body>

<h2>Invoice #<?= $sales_info->sales_code ?></h2>
<p>Date: <?= date('d-m-Y', strtotime($sales_info->sales_date)) ?></p>

<h3>Customer Info</h3>
<p>
  <?= htmlspecialchars($sales_info->customer_name) ?><br>
  <?= nl2br(htmlspecialchars($sales_info->address)) ?><br>
  <?= htmlspecialchars($sales_info->mobile) ?><br>
  <?= htmlspecialchars($sales_info->email) ?>
</p>

<table>
  <thead>
    <tr>
      <th>#</th>
      <th>Item Code</th>
      <th>Item Name</th>
      <th>Unit Price</th>
      <th>Quantity</th>
      <th>Total</th>
    </tr>
  </thead>
  <tbody>
    <?php $i=1; foreach($sales_items as $item): ?>
    <tr>
      <td class="text-center"><?= $i++ ?></td>
      <td><?= htmlspecialchars($item->item_code) ?></td>
      <td><?= htmlspecialchars($item->item_name) ?></td>
      <td class="text-right"><?= number_format($item->price_per_unit,2) ?></td>
      <td class="text-center"><?= number_format($item->sales_qty,2) ?></td>
      <td class="text-right"><?= number_format($item->total_cost,2) ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<h3>Summary</h3>
<p>Subtotal: <?= number_format($sales_info->subtotal,2) ?></p>
<p>Discount: <?= number_format($sales_info->tot_discount_to_all_amt,2) ?></p>
<p>Grand Total: <?= number_format($sales_info->grand_total,2) ?></p>

</body>
</html>
