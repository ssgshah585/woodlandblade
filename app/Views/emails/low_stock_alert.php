<p><strong>Inventory Low-Stock Alert</strong></p>
<p>Product: <strong><?= e($product['name']) ?></strong> (SKU: <?= e($product['sku']) ?>)<br>
Available Stock Remaining: <strong><?= (int) $available ?></strong> (Threshold: <?= (int) $product['low_stock_threshold'] ?>)</p>

