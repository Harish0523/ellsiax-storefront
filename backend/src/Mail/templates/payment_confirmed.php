<h2>Payment Confirmed — <?= e($orderNumber ?? '') ?></h2>
<p>Dear <?= e($customerName ?? 'Customer') ?>,</p>
<p>Your payment of <strong>CHF <?= e($totalChf ?? '0.00') ?></strong> for order <strong><?= e($orderNumber ?? '') ?></strong> has been confirmed.</p>
<p>Regards,<br>Ellsiax Technologies (Pvt) Ltd</p>
