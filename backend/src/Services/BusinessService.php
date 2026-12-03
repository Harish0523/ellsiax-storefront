<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use App\Core\Uploader;
use App\Repositories\BusinessRepository;
use PDO;
use RuntimeException;

final class BusinessService
{
    private BusinessRepository $repo;
    private MailService $mail;

    public function __construct(?BusinessRepository $repo = null, ?MailService $mail = null)
    {
        $this->repo = $repo ?? new BusinessRepository();
        $this->mail = $mail ?? new MailService();
    }

    public function register(array $data, ?array $documentFile = null): array
    {
        $email = strtolower(trim((string) $data['email']));
        $regNo = trim((string) $data['registrationNumber']);

        if ($this->repo->findByEmail($email)) {
            throw new RuntimeException('A business account with this email already exists.');
        }
        if ($this->repo->findByRegistrationNumber($regNo)) {
            throw new RuntimeException('A business account with this registration number already exists.');
        }

        $docMeta = null;
        if ($documentFile !== null && (int) ($documentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $docMeta = Uploader::storeBusinessDocument($documentFile);
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO business_customers
                 (business_name, registration_number, contact_person, email, phone, country, address_line, city, postal_code, business_type, password_hash, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending")'
            );
            $stmt->execute([
                trim((string) $data['businessName']),
                $regNo,
                trim((string) $data['contactPerson']),
                $email,
                trim((string) $data['phone']),
                trim((string) $data['country']),
                trim((string) $data['address']),
                trim((string) $data['city']),
                trim((string) $data['postalCode']),
                trim((string) $data['businessType']),
                password_hash((string) $data['password'], PASSWORD_DEFAULT),
            ]);
            $customerId = (int) $pdo->lastInsertId();

            if ($docMeta !== null) {
                $docStmt = $pdo->prepare(
                    'INSERT INTO business_documents (business_customer_id, stored_filename, original_name, mime_type, file_size)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $docStmt->execute([
                    $customerId,
                    $docMeta['stored_filename'],
                    $docMeta['original_name'],
                    $docMeta['mime_type'],
                    $docMeta['file_size'],
                ]);
            }

            $pdo->commit();

            $this->mail->sendTemplate($email, 'Business Registration Received — Ellsiax Technologies', 'business_registered', [
                'businessName' => trim((string) $data['businessName']),
                'contactPerson' => trim((string) $data['contactPerson']),
            ]);
            $this->mail->notifyAdmin('New Business Registration Pending Approval', 'admin_new_business', [
                'businessName' => trim((string) $data['businessName']),
                'email' => $email,
            ]);

            return [
                'status' => 'Pending',
                'message' => 'Registration received. Your business account is pending administrator approval.',
            ];
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public function login(string $email, string $password): array
    {
        $customer = $this->repo->findByEmail($email);
        $pdo = Database::connection();

        if ($customer && !empty($customer['locked_until']) && strtotime((string) $customer['locked_until']) > time()) {
            throw new RuntimeException('Account temporarily locked due to repeated failed attempts. Please try again later.');
        }

        if (!$customer || !password_verify($password, (string) $customer['password_hash'])) {
            if ($customer) {
                $attempts = (int) $customer['failed_attempts'] + 1;
                $lockSql = $attempts >= 5 ? 'DATE_ADD(NOW(), INTERVAL 15 MINUTE)' : 'NULL';
                $upd = $pdo->prepare("UPDATE business_customers SET failed_attempts = ?, locked_until = {$lockSql} WHERE id = ?");
                $upd->execute([$attempts, $customer['id']]);
            }
            Logger::security('Failed business login attempt', ['email' => $email]);
            throw new RuntimeException('Invalid email or password.');
        }

        $reset = $pdo->prepare('UPDATE business_customers SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?');
        $reset->execute([$customer['id']]);

        Session::start('public');
        Session::regenerate();
        $_SESSION['business_customer_id'] = (int) $customer['id'];

        return [
            'authenticated' => true,
            'accountStatus' => $customer['status'],
            'businessName' => $customer['business_name'],
        ];
    }

    public function requestPasswordReset(string $email): void
    {
        $customer = $this->repo->findByEmail($email);
        if (!$customer) {
            return;
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $ttl = (int) (app_config('security')['password_reset_ttl_minutes'] ?? 60);

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO password_resets (business_customer_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))'
        );
        $stmt->execute([$customer['id'], $tokenHash, $ttl]);

        $baseUrl = app_config('app')['base_url'] ?? '';
        $resetUrl = $baseUrl . '/pages/reset-password.html?token=' . urlencode($plainToken) . '&email=' . urlencode($customer['email']);
        $this->mail->sendTemplate($customer['email'], 'Password Reset — Ellsiax Technologies', 'password_reset', [
            'contactPerson' => $customer['contact_person'],
            'resetUrl' => $resetUrl,
            'ttlMinutes' => $ttl,
        ]);
    }

    public function completePasswordReset(string $email, string $plainToken, string $newPassword): void
    {
        $customer = $this->repo->findByEmail($email);
        if (!$customer) {
            throw new RuntimeException('Invalid or expired password reset token.');
        }

        $tokenHash = hash('sha256', trim($plainToken));
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM password_resets
             WHERE business_customer_id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([$customer['id'], $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException('Invalid or expired password reset token.');
        }

        $pdo->beginTransaction();
        try {
            $updUser = $pdo->prepare('UPDATE business_customers SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?');
            $updUser->execute([password_hash($newPassword, PASSWORD_DEFAULT), $customer['id']]);

            $markUsed = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
            $markUsed->execute([$row['id']]);
            $pdo->commit();
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public function adminChangeStatus(int $customerId, string $newStatus, ?int $priceGroupId, string $country, string $notes, int $adminId): void
    {
        $allowed = ['Pending', 'Approved', 'Rejected', 'Suspended'];
        if (!in_array($newStatus, $allowed, true)) {
            throw new RuntimeException('Invalid status.');
        }

        $customer = $this->repo->findByIdWithGroup($customerId);
        if (!$customer) {
            throw new RuntimeException('Business customer not found.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE business_customers SET status = ?, status_reason = ?, country = ? WHERE id = ?');
            $upd->execute([$newStatus, $notes !== '' ? $notes : null, $country !== '' ? $country : $customer['country'], $customerId]);

            if ($priceGroupId !== null && $priceGroupId > 0) {
                $cpg = $pdo->prepare(
                    'INSERT INTO customer_price_groups (business_customer_id, price_group_id, assigned_by_admin_id)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE price_group_id = VALUES(price_group_id), assigned_by_admin_id = VALUES(assigned_by_admin_id)'
                );
                $cpg->execute([$customerId, $priceGroupId, $adminId]);
            }

            $log = $pdo->prepare(
                'INSERT INTO business_approvals (business_customer_id, admin_id, previous_status, new_status, notes)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $log->execute([$customerId, $adminId, $customer['status'], $newStatus, $notes !== '' ? $notes : null]);

            $pdo->commit();

            if ($newStatus === 'Approved') {
                $this->mail->sendTemplate($customer['email'], 'Business Account Approved — Ellsiax Technologies', 'business_status', [
                    'businessName' => $customer['business_name'],
                    'status' => 'Approved',
                    'notes' => $notes,
                ]);
            } elseif ($newStatus === 'Rejected' || $newStatus === 'Suspended') {
                $this->mail->sendTemplate($customer['email'], "Business Account Update ({$newStatus})", 'business_status', [
                    'businessName' => $customer['business_name'],
                    'status' => $newStatus,
                    'notes' => $notes,
                ]);
            }
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}
