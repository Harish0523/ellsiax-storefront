<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Response;
use App\Middleware\AuthGuard;
use App\Repositories\BusinessRepository;

AuthGuard::requireAdmin('business.manage');
Response::sendSecurityHeaders();

$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Missing document ID.');
}

$doc = (new BusinessRepository())->findDocumentById($docId);
if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

$baseDir = realpath((string) app_config('app')['paths']['business_docs']);
if ($baseDir === false) {
    http_response_code(404);
    exit('Document storage directory is missing.');
}

$safeFile = basename((string) $doc['stored_filename']);
$targetPath = realpath($baseDir . DIRECTORY_SEPARATOR . $safeFile);
if ($targetPath === false || !str_starts_with($targetPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($targetPath)) {
    http_response_code(404);
    exit('Document file missing on disk.');
}

$downloadName = preg_replace('/[^\w.\- ]+/', '_', (string) $doc['original_name']) ?: $safeFile;
$mime = (string) ($doc['mime_type'] ?: 'application/octet-stream');

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($targetPath));
readfile($targetPath);
exit;
