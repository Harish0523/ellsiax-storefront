<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class BusinessRepository
{
    public function findByEmail(string $email): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM business_customers WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByRegistrationNumber(string $regNumber): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM business_customers WHERE registration_number = ? LIMIT 1');
        $stmt->execute([trim($regNumber)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByIdWithGroup(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT bc.*, cpg.price_group_id, pg.code AS price_group_code, pg.name AS price_group_name
             FROM business_customers bc
             LEFT JOIN customer_price_groups cpg ON cpg.business_customer_id = bc.id
             LEFT JOIN price_groups pg ON pg.id = cpg.price_group_id
             WHERE bc.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function listAllForAdmin(?string $statusFilter = null): array
    {
        $pdo = Database::connection();
        $where = '1=1';
        $params = [];
        if ($statusFilter !== null && $statusFilter !== '') {
            $where = 'bc.status = ?';
            $params[] = $statusFilter;
        }
        $stmt = $pdo->prepare(
            "SELECT bc.*, pg.name AS price_group_name, pg.id AS price_group_id,
                    (SELECT COUNT(*) FROM business_documents bd WHERE bd.business_customer_id = bc.id) AS doc_count
             FROM business_customers bc
             LEFT JOIN customer_price_groups cpg ON cpg.business_customer_id = bc.id
             LEFT JOIN price_groups pg ON pg.id = cpg.price_group_id
             WHERE {$where}
             ORDER BY bc.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDocuments(int $customerId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM business_documents WHERE business_customer_id = ? ORDER BY uploaded_at DESC');
        $stmt->execute([$customerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findDocumentById(int $docId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM business_documents WHERE id = ? LIMIT 1');
        $stmt->execute([$docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateProfile(int $customerId, array $data): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE business_customers
             SET business_name = ?, contact_person = ?, phone = ?, country = ?, city = ?, postal_code = ?, address_line = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['business_name'],
            $data['contact_person'],
            $data['phone'],
            $data['country'],
            $data['city'],
            $data['postal_code'],
            $data['address_line'],
            $customerId,
        ]);
    }
}
