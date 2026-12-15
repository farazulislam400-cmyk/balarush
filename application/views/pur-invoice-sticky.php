<?php
require_once FCPATH . 'auth_guard.php';
$mysqli = pos_db_connect();

$brand_result = $mysqli->query("SELECT id, brand_name FROM db_brands ORDER BY brand_name");
$brands = [];
if ($brand_result) {
    while ($b = $brand_result->fetch_assoc()) {
        $brands[] = $b;
    }
    $brand_result->free();
}

$category_result = $mysqli->query("SELECT id, category_name FROM db_category ORDER BY category_name");
$categories = [];
if ($category_result) {
    while ($c = $category_result->fetch_assoc()) {
        $categories[] = $c;
    }
    $category_result->free();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? floatval($_GET['max_price']) : 9999999999;
$brand = isset($_GET['brand']) && $_GET['brand'] !== '' ? intval($_GET['brand']) : '';
$category = isset($_GET['category']) && $_GET['category'] !== '' ? intval($_GET['category']) : '';

$sql = "
SELECT 
    i.id,
    i.item_code, 
    i.item_name, 
    i.sku, 
    i.mrp, 
    i.stock AS current_stock,
    COALESCE(p.purchase_qty, 0) AS purchase_qty,
    COALESCE(s.sold_qty, 0) AS sold_qty,
    COALESCE(r.return_qty, 0) AS return_qty,
    b.brand_name, 
    c.category_name, 
    i.description
FROM db_items i
LEFT JOIN db_brands b ON i.brand_id = b.id
LEFT JOIN db_category c ON i.category_id = c.id
LEFT JOIN (
    SELECT item_id, SUM(purchase_qty) AS purchase_qty
    FROM db_purchaseitems
    GROUP BY item_id
) p ON i.id = p.item_id
LEFT JOIN (
    SELECT item_id, SUM(sales_qty) AS sold_qty
    FROM db_salesitems
    GROUP BY item_id
) s ON i.id = s.item_id
LEFT JOIN (
    SELECT item_id, SUM(return_qty) AS return_qty
    FROM db_salesitemsreturn
    GROUP BY item_id
) r ON i.id = r.item_id
WHERE i.mrp BETWEEN $min_price AND $max_price
";

if ($search !== '') {
    $search_words = explode(' ', $mysqli->real_escape_string($search));
    $search_clauses = [];
    foreach ($search_words as $word) {
        $word = trim($word);
        if ($word !== '') {
            $word_esc = $mysqli->real_escape_string($word);
            $search_clauses[] = "(i.item_code LIKE '%$word_esc%' OR i.item_name LIKE '%$word_esc%' OR i.sku LIKE '%$word_esc%')";
        }
    }
    if (count($search_clauses) > 0) {
        $sql .= " AND (" . implode(' AND ', $search_clauses) . ")";
    }
}
if ($brand !== '') {
    $sql .= " AND i.brand_id = $brand";
}
if ($category !== '') {
    $sql .= " AND i.category_id = $category";
}
$sql .= " ORDER BY i.item_code ASC LIMIT 100";

$result = $mysqli->query($sql);
if (!$result) {
    die("Error executing query: " . $mysqli->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Advanced Item Search</title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 20px;
      background: #f9f9f9;
    }
    #header-box {
      position: sticky;
      top: 0;
      background: white;
      padding: 15px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
      z-index: 999;
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
      max-width: 900px;
    }
    .form-row {
      display: flex;
      gap: 15px;
    }
    .form-row > div {
      flex: 1;
    }
    input[type="text"],
    input[type="number"],
    select {
      width: 100%;
      padding: 6px 8px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 14px;
      box-sizing: border-box;
    }
    button {
      background-color: #0073e6;
      border: none;
      color: white;
      padding: 10px 16px;
      font-size: 15px;
      border-radius: 5px;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }
    button:hover {
      background-color: #005bb5;
    }
    .pdf-button {
      margin-top: 10px;
    }

    table {
      border-collapse: collapse;
      width: 100%;
      margin-top: 25px;
      background: white;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    th, td {
      border: 1px solid #bbb;
      padding: 8px 12px;
      font-size: 14px;
      text-align: left;
    }
    th {
      background-color: #0073e6;
      color: white;
    }
    tr:nth-child(even) {
      background-color: #f0f8ff;
    }
    tr:hover {
      background-color: #d1e7ff;
    }
    td.right {
      text-align: right;
    }
    .no-results {
      text-align: center;
      padding: 20px;
      font-style: italic;
      color: #555;
    }
  </style>
</head>
<body>

<h1>Advanced Item Search</h1>

<div id="header-box">
  <form method="get" action="">
    <div class="form-row">
      <div>
        <label for="search">Search Keyword</label>
        <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Item code, name, SKU..." />
      </div>
      <div>
        <label for="min_price">Min Price</label>
        <input type="number" id="min_price" name="min_price" min="0" step="0.01" value="<?= htmlspecialchars($min_price) ?>" />
      </div>
      <div>
        <label for="max_price">Max Price</label>
        <input type="number" id="max_price" name="max_price" min="0" step="0.01" value="<?= htmlspecialchars($max_price) ?>" />
      </div>
    </div>

    <div class="form-row">
      <div>
        <label for="brand">Brand</label>
        <select id="brand" name="brand">
          <option value="">-- All Brands --</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>" <?= ($brand == $b['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($b['brand_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="category">Category</label>
        <select id="category" name="category">
          <option value="">-- All Categories --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($category == $c['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="align-self: flex-end;">
        <button type="submit">Search</button>
      </div>
    </div>
    <div class="pdf-button">
      <button type="button" onclick="downloadPDF()">Download PDF</button>
    </div>
  </form>
</div>

<?php if ($result->num_rows > 0): ?>
<table id="result-table">
  <thead>
    <tr>
      <th>Item Code</th>
      <th>Item Name</th>
      <th>SKU</th>
      <th>MRP</th>
      <th>Current Stock</th>
      <th>Purchase Qty</th>
      <th>Sold Qty</th>
      <th>Return Qty</th>
      <th>Brand</th>
      <th>Category</th>
      <th>Description</th>
    </tr>
  </thead>
  <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($row['item_code']) ?></td>
        <td><?= htmlspecialchars($row['item_name']) ?></td>
        <td><?= htmlspecialchars($row['sku']) ?></td>
        <td class="right"><?= number_format($row['mrp'], 2) ?></td>
        <td class="right"><?= number_format($row['current_stock'], 2) ?></td>
        <td class="right"><?= number_format($row['purchase_qty'], 2) ?></td>
        <td class="right"><?= number_format($row['sold_qty'], 2) ?></td>
        <td class="right"><?= number_format($row['return_qty'], 2) ?></td>
