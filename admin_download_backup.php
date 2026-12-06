<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Security;
use App\Services\AdminAuthService;
use App\Services\BackupService;
use App\Services\SecurityService;

Security::sendHeaders();
$admin = AdminAuthService::requireSuperAdmin();

$file = (string)($_GET['file'] ?? '');
$path = BackupService::resolveSafePath($file);
if ($path === null) {
    http_response_code(404);
    exit('Backup file not found.');
}

SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Backup Downloaded', 'backup', basename($path), 'Downloaded SQL backup.');

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
