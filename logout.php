<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Security;
use App\Core\Session;

Security::sendHeaders();
Session::start();
unset($_SESSION['student_id'], $_SESSION['student_auth_at'], $_SESSION['pending_google_reg']);
Session::regenerate();
Session::setFlash('success', 'You have been logged out.');
Security::redirect('login.php');
