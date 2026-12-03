<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Uploader
{
    public static function storePublicImage(array $file, string $subDir = 'products'): string
    {
        $cfg = app_config('security')['uploads'];
        $maxBytes = (int) ($cfg['max_image_bytes'] ?? 4194304);
        $allowedMimes = $cfg['allowed_image_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png'];

        [$ext, $tmpPath] = self::validateUpload($file, $maxBytes, $allowedMimes);
        $baseDir = app_config('app')['paths']['uploads_public'];
        $safeSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'misc';
        $destDir = rtrim($baseDir, '/') . '/' . $safeSub;
        if (!is_dir($destDir) && !mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            throw new RuntimeException('Unable to prepare image upload directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $destDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('Failed to store uploaded image.');
        }

        return '/uploads/' . $safeSub . '/' . $filename;
    }

    public static function storeBusinessDocument(array $file): array
    {
        $cfg = app_config('security')['uploads'];
        $maxBytes = (int) ($cfg['max_doc_bytes'] ?? 5242880);
        $allowedMimes = $cfg['allowed_doc_mimes'] ?? ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

        [$ext, $tmpPath, $mime, $size] = self::validateUpload($file, $maxBytes, $allowedMimes);
        $destDir = app_config('app')['paths']['business_docs'];
        if (!is_dir($destDir) && !mkdir($destDir, 0750, true) && !is_dir($destDir)) {
            throw new RuntimeException('Unable to prepare document storage directory.');
        }

        $storedName = bin2hex(random_bytes(20)) . '.' . $ext;
        $destPath = rtrim($destDir, '/') . '/' . $storedName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('Failed to store uploaded document.');
        }

        $original = basename((string) ($file['name'] ?? 'document.' . $ext));
        $original = preg_replace('/[^\w.\- ]+/', '_', $original) ?: ('document.' . $ext);

        return [
            'stored_filename' => $storedName,
            'original_name' => mb_substr($original, 0, 240),
            'mime_type' => $mime,
            'file_size' => $size,
        ];
    }

    private static function validateUpload(array $file, int $maxBytes, array $allowedMimes): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed with error code ' . $error . '.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Invalid upload source.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Uploaded file exceeds the allowed size limit.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!isset($allowedMimes[$mime])) {
            throw new RuntimeException('Unsupported file type uploaded.');
        }

        $expectedExt = $allowedMimes[$mime];
        $clientExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $normalizedClient = $clientExt === 'jpeg' ? 'jpg' : $clientExt;
        if ($normalizedClient !== '' && $normalizedClient !== $expectedExt) {
            throw new RuntimeException('File extension does not match its detected content.');
        }

        return [$expectedExt, $tmpPath, $mime, $size];
    }
}
