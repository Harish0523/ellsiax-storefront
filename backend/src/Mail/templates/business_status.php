<h2>Business Account Update — <?= e($status ?? '') ?></h2>
<p>Dear Partner (<?= e($businessName ?? '') ?>),</p>
<p>Your business customer account status has been updated to: <strong><?= e($status ?? '') ?></strong>.</p>
<?php if (!empty($notes)): ?>
<p>Notes: <?= e($notes) ?></p>
<?php endif; ?>
<p>Regards,<br>Ellsiax Technologies (Pvt) Ltd</p>
