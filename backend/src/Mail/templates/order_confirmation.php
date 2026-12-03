<h2>Order Confirmation — <?= e($orderNumber ?? '') ?></h2>
<p>Dear <?= e($customerName ?? 'Customer') ?>,</p>
<p>Thank you for your order with Ellsiax Technologies (Pvt) Ltd. Your order total is <strong>CHF <?= e($totalChf ?? '0.00') ?></strong>.</p>
<ul>
<?php foreach (($items ?? []) as $item): ?>
  <li><?= e($item['quantity']) ?> &times; <?= e($item['name_snapshot']) ?> — CHF <?= e(number_format((float) $item['line_total_chf'], 2, '.', '')) ?></li>
<?php endforeach; ?>
</ul>
<p>Regards,<br>Ellsiax Technologies (Pvt) Ltd</p>
