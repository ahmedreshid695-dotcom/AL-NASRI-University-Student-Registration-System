<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Core\Security;
use App\Services\AdminAuthService;
use App\Services\SecurityService;
use App\Services\StudentService;

Security::sendHeaders();

$admin = AdminAuthService::currentAdmin();
if (!$admin || !AdminAuthService::hasPermission($admin, 'reports.view')) {
    http_response_code(403);
    exit('Access denied.');
}

$filters = [
    'search'        => trim((string)($_GET['search'] ?? '')),
    'university_id' => (int)($_GET['university_id'] ?? 0),
    'department_id' => (int)($_GET['department_id'] ?? 0),
    'gender'        => (string)($_GET['gender'] ?? ''),
];

$format = ($_GET['format'] ?? 'csv') === 'excel' ? 'excel' : 'csv';
$students = StudentService::listFiltered($filters);
SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Students Exported (' . strtoupper($format) . ')', 'report', null, 'Exported ' . count($students) . ' student records.');

// Neutralize spreadsheet formula injection
$safeCell = static function (?string $val): string {
    $str = (string)$val;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
};

if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="alnasri_students_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF";
    echo "<table border='1'><thead><tr>";
    foreach (['ID', 'Full Name', 'University', 'Department', 'Gender', 'Phone Number', 'Registered At'] as $h) {
        echo '<th>' . e($h) . '</th>';
    }
    echo "</tr></thead><tbody>";
    foreach ($students as $idx => $s) {
        echo '<tr>';
        echo '<td>' . ($idx + 1) . '</td>';
        echo '<td>' . e($safeCell($s['full_name'])) . '</td>';
        echo '<td>' . e($safeCell($s['university_name'])) . '</td>';
        echo '<td>' . e($safeCell($s['department_name'])) . '</td>';
        echo '<td>' . e($safeCell($s['gender'])) . '</td>';
        echo '<td>' . e($safeCell($s['phone'])) . '</td>';
        echo '<td>' . e($s['created_at']) . '</td>';
        echo '</tr>';
    }
    echo "</tbody></table>";
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="alnasri_students_' . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['ID', 'Full Name', 'University', 'Department', 'Gender', 'Phone Number', 'Registered At']);
foreach ($students as $idx => $s) {
    fputcsv($out, [
        $idx + 1,
        $safeCell($s['full_name']),
        $safeCell($s['university_name']),
        $safeCell($s['department_name']),
        $safeCell($s['gender']),
        $safeCell($s['phone']),
        $s['created_at'],
    ]);
}
fclose($out);
