<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Core\Security;
use App\Services\DepartmentService;

Security::sendHeaders();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$universityId = (int)($_GET['university_id'] ?? 0);
if ($universityId <= 0) {
    echo json_encode(['ok' => true, 'departments' => []]);
    exit;
}

echo json_encode([
    'ok' => true,
    'departments' => DepartmentService::getActiveByUniversity($universityId),
]);
