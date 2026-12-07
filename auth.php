<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Services\AuthService;

Security::sendHeaders();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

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

$action = (string)($input['action'] ?? '');

if ($action === 'google_signin') {
    $res = AuthService::handleGoogleSignIn((string)($input['credential'] ?? ''));
    http_response_code($res['ok'] ? 200 : 401);
    echo json_encode($res);
    exit;
}

if ($action === 'resend_verification') {
    $res = AuthService::resendVerification((string)($input['email'] ?? ''));
    http_response_code($res['ok'] ? 200 : 429);
    echo json_encode($res);
    exit;
}

if ($action === 'student_login') {
    $res = AuthService::loginWithEmail((string)($input['email'] ?? ''), (string)($input['password'] ?? ''));
    http_response_code($res['ok'] ? 200 : 401);
    echo json_encode($res);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unsupported action.']);
