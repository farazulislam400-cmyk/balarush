<table border="1">
  <tr>
    <th colspan="<?= ((int)$segment_id === 1) ? 13 : 11; ?>" style="background:#06296e;color:#ffffff;font-size:14px;">
      <?= htmlspecialchars($segment_name); ?> - Owner Monthly Sheet (<?= date('d M Y', strtotime($from_date)); ?> to <?= date('d M Y', strtotime($to_date)); ?>)
    </th>
  </tr>
  <tr style="background:#eef2f7;font-weight:bold;">
    <th>Invoice No.</th>
    <th>Sales Date</th>
    <th>Customer Name</th>
    <?php if ((int)$segment_id === 1): ?>
      <th>48</th>
      <th>54</th>
      <th>60</th>
      <th>SP</th>
    <?php else: ?>
      <th>Items / Model</th>
      <th>Qty</th>
    <?php endif; ?>
    <th>Paid</th>
    <th>Due</th>
    <th>Cash</th>
    <th>Bank</th>
    <th>Bank Amount</th>
    <th>Commission</th>
  </tr>
  <?php
  $tot_48 = 0; $tot_54 = 0; $tot_60 = 0; $tot_sp = 0; $tot_qty_all = 0;
  $tot_paid = 0; $tot_due = 0; $tot_cash = 0; $tot_bank = 0; $tot_comm = 0;
  foreach ($sheet['invoices'] as $inv):
    $tot_48 += $inv->qty_48; $tot_54 += $inv->qty_54; $tot_60 += $inv->qty_60; $tot_sp += $inv->qty_sp;
    $tot_qty_all += $inv->total_qty;
    $tot_paid += (float)$inv->paid_amount; $tot_due += (float)$inv->due_amount;
    $tot_cash += (float)$inv->cash_amount; $tot_bank += (float)$inv->bank_amount; $tot_comm += (float)$inv->commission_amt;
  ?>
  <tr>
    <td><?= htmlspecialchars($inv->sales_code); ?></td>
    <td><?= date('d-m-Y', strtotime($inv->sales_date)); ?></td>
    <td><?= htmlspecialchars($inv->customer_name); ?></td>
    <?php if ((int)$segment_id === 1): ?>
      <td><?= $inv->qty_48 > 0 ? $inv->qty_48 : ''; ?></td>
      <td><?= $inv->qty_54 > 0 ? $inv->qty_54 : ''; ?></td>
      <td><?= $inv->qty_60 > 0 ? $inv->qty_60 : ''; ?></td>
      <td><?= $inv->qty_sp > 0 ? $inv->qty_sp : ''; ?></td>
    <?php else: ?>
      <td><?= htmlspecialchars($inv->items_summary); ?></td>
      <td><?= $inv->total_qty; ?></td>
    <?php endif; ?>
    <td><?= number_format((float)$inv->paid_amount, 2, '.', ''); ?></td>
    <td><?= number_format((float)$inv->due_amount, 2, '.', ''); ?></td>
    <td><?= number_format((float)$inv->cash_amount, 2, '.', ''); ?></td>
    <td><?= htmlspecialchars($inv->bank_names); ?></td>
    <td><?= number_format((float)$inv->bank_amount, 2, '.', ''); ?></td>
    <td><?= number_format((float)$inv->commission_amt, 2, '.', ''); ?></td>
  </tr>
  <?php endforeach; ?>
  <tr style="background:#e2e8f0;font-weight:bold;">
    <td colspan="3">TOTAL</td>
    <?php if ((int)$segment_id === 1): ?>
      <td><?= $tot_48; ?></td><td><?= $tot_54; ?></td><td><?= $tot_60; ?></td><td><?= $tot_sp; ?></td>
    <?php else: ?>
      <td></td><td><?= $tot_qty_all; ?></td>
    <?php endif; ?>
    <td><?= number_format($tot_paid, 2, '.', ''); ?></td>
    <td><?= number_format($tot_due, 2, '.', ''); ?></td>
    <td><?= number_format($tot_cash, 2, '.', ''); ?></td>
    <td></td>
    <td><?= number_format($tot_bank, 2, '.', ''); ?></td>
    <td><?= number_format($tot_comm, 2, '.', ''); ?></td>
  </tr>
</table>
<br>
<table border="1">
  <tr style="background:#334155;color:#ffffff;"><th colspan="3">Customer Due &amp; Collection (As of <?= date('d-m-Y', strtotime($to_date)); ?>)</th></tr>
  <tr style="background:#eef2f7;font-weight:bold;"><th>Customer Name</th><th>Due</th><th>Due Collection</th></tr>
  <?php $sd=0; $sc=0; foreach ($sheet['due_rows'] as $dr): $sd += $dr->due_amount; $sc += $dr->due_collection; ?>
  <tr><td><?= htmlspecialchars($dr->customer_name); ?></td><td><?= number_format($dr->due_amount,2,'.',''); ?></td><td><?= number_format($dr->due_collection,2,'.',''); ?></td></tr>
  <?php endforeach; ?>
  <tr style="font-weight:bold;"><td>DUE TOTAL</td><td><?= number_format($sd,2,'.',''); ?></td><td><?= number_format($sc,2,'.',''); ?></td></tr>
</table>
<br>
<table border="1">
  <tr style="background:#334155;color:#ffffff;"><th colspan="5"><?= htmlspecialchars($segment_name); ?> Stock Summary</th></tr>
  <tr style="background:#eef2f7;font-weight:bold;"><th>Model / Group</th><th>Old Stock</th><th>Add</th><th>Sold</th><th>Current Stock</th></tr>
  <?php foreach ($sheet['stock_rows'] as $sr): ?>
  <tr><td><?= htmlspecialchars($sr->stock_group); ?></td><td><?= $sr->old_stock; ?></td><td><?= $sr->added_qty; ?></td><td><?= $sr->sold_qty; ?></td><td><?= $sr->end_stock; ?></td></tr>
  <?php endforeach; ?>
</table>
