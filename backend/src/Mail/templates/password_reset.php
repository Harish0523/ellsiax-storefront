<h2>Password Reset Request</h2>
<p>Hello <?= e($contactPerson ?? 'Partner') ?>,</p>
<p>Use the link below within <?= e((string) ($ttlMinutes ?? 60)) ?> minutes to reset your password:</p>
<p><a href="<?= e($resetUrl ?? '#') ?>">Reset Password</a></p>
<p>If you did not request this, you may safely ignore this email.</p>
