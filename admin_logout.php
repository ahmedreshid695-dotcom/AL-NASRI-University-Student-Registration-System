<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Security;
use App\Services\AdminAuthService;

Security::sendHeaders();
AdminAuthService::logout();
Security::redirect('admin_login.php');
