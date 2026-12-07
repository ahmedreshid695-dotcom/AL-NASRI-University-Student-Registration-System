<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Services\AuthService;

Security::sendHeaders();
header('Content-Type: application/json; charset=utf-8');

$student = AuthService::currentStudent();
if (!$student) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    unset($student['password_hash'], $student['google_sub']);
    echo json_encode(['ok' => true, 'student' => $student]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) {
        $input = $_POST;
    }
    $csrf = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!Csrf::verify(is_string($csrf) ? $csrf : null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }
    $res = AuthService::updateStudentProfile((int)$student['id'], $input);
    http_response_code($res['ok'] ? 200 : 422);
    echo json_encode($res);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
