<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ContentRepository
{
    public function getActiveBanners(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT id, placement, title, subtitle, cta_label, cta_href, image_path
             FROM banners
             WHERE is_active = 1
             ORDER BY sort_order ASC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllBanners(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT * FROM banners ORDER BY placement ASC, sort_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllSettings(): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public function upsertSetting(string $key, string $value): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $stmt->execute([$key, $value]);
    }

    public function createEnquiry(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO enquiries
             (enquiry_type, business_name, contact_name, email, phone, country, subject, required_products, estimated_quantity, message)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['enquiry_type'],
            $data['business_name'] ?? null,
            $data['contact_name'],
            $data['email'],
            $data['phone'] ?? null,
            $data['country'] ?? null,
            $data['subject'] ?? null,
            $data['required_products'] ?? null,
            $data['estimated_quantity'] ?? null,
            $data['message'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function getEnquiries(?string $type = null): array
    {
        $pdo = Database::connection();
        if ($type !== null && $type !== '') {
            $stmt = $pdo->prepare('SELECT * FROM enquiries WHERE enquiry_type = ? ORDER BY created_at DESC');
            $stmt->execute([$type]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    }
}
