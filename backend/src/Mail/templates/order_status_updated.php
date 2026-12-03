<h3>Order Status Updated — <?= e($orderNumber ?? '') ?></h3>
<p>Dear <?= e($customerName ?? 'Customer') ?>,</p>
<p>Order <strong><?= e($orderNumber ?? '') ?></strong> status is now: <strong><?= e($orderStatus ?? '') ?></strong> (Payment: <?= e($paymentStatus ?? '') ?>).</p>
