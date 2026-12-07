<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class StudentService
{
    public static function generateStudentId(): string
    {
        $pdo = Database::getConnection();
        $year = date('Y');
        $prefix = "ALN-{$year}-";
        $stmt = $pdo->prepare('SELECT student_id FROM students WHERE student_id LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        $next = 1;
        if ($last && preg_match('/ALN-\d{4}-(\d+)/', (string)$last, $m)) {
            $next = ((int)$m[1]) + 1;
        }
        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }

    public static function findById(int $id): ?array
    {
        $sql = 'SELECT s.*, u.name AS university_name, u.code AS university_code,
                       d.name AS department_name, d.code AS department_code
                FROM students s
                INNER JOIN universities u ON u.id = s.university_id
                INNER JOIN departments d ON d.id = s.department_id
                WHERE s.id = ? LIMIT 1';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getRegistrationStats(): array
    {
        $pdo = Database::getConnection();
        return [
            'total_students'     => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'male_students'      => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE gender = 'Male'")->fetchColumn(),
            'female_students'    => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE gender = 'Female'")->fetchColumn(),
            'total_universities' => (int)$pdo->query('SELECT COUNT(*) FROM universities')->fetchColumn(),
            'total_departments'  => (int)$pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn(),
        ];
    }

    public static function registerPublic(array $data): array
    {
        $fullName = \App\Core\Validator::clean((string)($data['full_name'] ?? ''));
        $universityName = \App\Core\Validator::clean((string)($data['university'] ?? ''));
        $departmentName = \App\Core\Validator::clean((string)($data['department'] ?? ''));
        $universityId = (int)($data['university_id'] ?? 0);
        $departmentId = (int)($data['department_id'] ?? 0);
        $gender = (string)($data['gender'] ?? '');
        $phone = \App\Core\Validator::normalizePhone((string)($data['phone'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
            return ['ok' => false, 'error' => 'Full Name is required (2–150 characters).'];
        }

        $usingTextInputs = ($universityName !== '' || $departmentName !== '' || ($universityId <= 0 && $departmentId <= 0));
        if ($usingTextInputs) {
            if ($universityName === '' || mb_strlen($universityName) < 2 || mb_strlen($universityName) > 200) {
                return ['ok' => false, 'error' => 'University name is required (2–200 characters).'];
            }
            if ($departmentName === '' || mb_strlen($departmentName) < 2 || mb_strlen($departmentName) > 200) {
                return ['ok' => false, 'error' => 'Department name is required (2–200 characters).'];
            }
        } else {
            if ($universityId <= 0 || $departmentId <= 0) {
                return ['ok' => false, 'error' => 'Please select both University and Department.'];
            }
            if (!DepartmentService::belongsToActiveUniversity($departmentId, $universityId)) {
                return ['ok' => false, 'error' => 'Selected department does not belong to the selected active university.'];
            }
        }

        if (!\App\Core\Validator::isValidGender($gender)) {
            return ['ok' => false, 'error' => 'Please select Gender (Male or Female).'];
        }
        if (!\App\Core\Validator::isValidPhone($phone)) {
            return ['ok' => false, 'error' => 'Please enter a valid Phone Number (e.g. 0912345678 or +251912345678).'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            if ($usingTextInputs) {
                // Find or create university by name (case-insensitive)
                $uStmt = $pdo->prepare('SELECT id FROM universities WHERE LOWER(name) = LOWER(?) LIMIT 1');
                $uStmt->execute([$universityName]);
                $universityId = (int)($uStmt->fetchColumn() ?: 0);
                if ($universityId <= 0) {
                    $uCode = 'U-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                    $insU = $pdo->prepare("INSERT INTO universities (name, code, status) VALUES (?, ?, 'active')");
                    $insU->execute([$universityName, $uCode]);
                    $universityId = (int)$pdo->lastInsertId();
                }

                // Find or create department under that university
                $dStmt = $pdo->prepare('SELECT id FROM departments WHERE university_id = ? AND LOWER(name) = LOWER(?) LIMIT 1');
                $dStmt->execute([$universityId, $departmentName]);
                $departmentId = (int)($dStmt->fetchColumn() ?: 0);
                if ($departmentId <= 0) {
                    $dCode = 'D-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                    $insD = $pdo->prepare("INSERT INTO departments (university_id, name, code, status) VALUES (?, ?, ?, 'active')");
                    $insD->execute([$universityId, $departmentName, $dCode]);
                    $departmentId = (int)$pdo->lastInsertId();
                }
            }

            // Prevent accidental duplicate submission
            $dup = $pdo->prepare('SELECT id FROM students WHERE phone = ? AND full_name = ? AND university_id = ? AND department_id = ? LIMIT 1');
            $dup->execute([$phone, $fullName, $universityId, $departmentId]);
            if ($dup->fetch()) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'This student registration has already been submitted.'];
            }

            $studentCode = self::generateStudentId();
            $stmt = $pdo->prepare(
                "INSERT INTO students (student_id, full_name, email, password_hash, phone, gender, university_id, department_id, auth_provider, email_verified, account_status)
                 VALUES (?, ?, NULL, NULL, ?, ?, ?, ?, 'email', 0, 'active')"
            );
            $stmt->execute([$studentCode, $fullName, $phone, $gender, $universityId, $departmentId]);
            $id = (int)$pdo->lastInsertId();
            $pdo->commit();
            return ['ok' => true, 'id' => $id, 'student_id' => $studentCode];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Public student registration error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Failed to save student registration. Please try again.'];
        }
    }

    public static function listPaginated(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(s.full_name LIKE ? OR s.phone LIKE ? OR s.student_id LIKE ?)';
            $q = '%' . $filters['search'] . '%';
            array_push($params, $q, $q, $q);
        }
        if (!empty($filters['university_id'])) {
            $where[] = 's.university_id = ?';
            $params[] = (int)$filters['university_id'];
        }
        if (!empty($filters['department_id'])) {
            $where[] = 's.department_id = ?';
            $params[] = (int)$filters['department_id'];
        }
        if (!empty($filters['gender']) && in_array($filters['gender'], ['Male', 'Female'], true)) {
            $where[] = 's.gender = ?';
            $params[] = $filters['gender'];
        }

        $whereSql = implode(' AND ', $where);
        $pdo = Database::getConnection();

        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM students s WHERE {$whereSql}");
        $cStmt->execute($params);
        $total = (int)$cStmt->fetchColumn();

        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT s.id, s.student_id, s.full_name, s.phone, s.gender,
                       s.university_id, s.department_id, s.created_at,
                       u.name AS university_name, u.code AS university_code,
                       d.name AS department_name, d.code AS department_code
                FROM students s
                INNER JOIN universities u ON u.id = s.university_id
                INNER JOIN departments d ON d.id = s.department_id
                WHERE {$whereSql}
                ORDER BY s.id ASC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
        ];
    }

    public static function getDashboardStats(): array
    {
        $pdo = Database::getConnection();
        return [
            'total_students'     => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'verified_students'  => (int)$pdo->query('SELECT COUNT(*) FROM students WHERE email_verified = 1')->fetchColumn(),
            'pending_students'   => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE account_status = 'pending'")->fetchColumn(),
            'active_students'    => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE account_status = 'active'")->fetchColumn(),
            'suspended_students' => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE account_status = 'suspended'")->fetchColumn(),
            'total_universities' => (int)$pdo->query('SELECT COUNT(*) FROM universities')->fetchColumn(),
            'total_departments'  => (int)$pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn(),
        ];
    }

    public static function getRecentRegistrations(int $limit = 8): array
    {
        $sql = 'SELECT s.id, s.student_id, s.full_name, s.phone, s.email, s.gender, s.email_verified, s.account_status, s.created_at,
                       u.name AS university_name, d.name AS department_name
                FROM students s
                INNER JOIN universities u ON u.id = s.university_id
                INNER JOIN departments d ON d.id = s.department_id
                ORDER BY s.id ASC LIMIT ?';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getUniversityDistribution(int $limit = 8): array
    {
        $sql = 'SELECT u.name, COUNT(s.id) AS total
                FROM universities u
                LEFT JOIN students s ON s.university_id = u.id
                GROUP BY u.id, u.name
                ORDER BY total DESC, u.name ASC
                LIMIT ?';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getDepartmentDistribution(int $limit = 8): array
    {
        $sql = 'SELECT d.name, COUNT(s.id) AS total
                FROM departments d
                LEFT JOIN students s ON s.department_id = d.id
                GROUP BY d.id, d.name
                ORDER BY total DESC, d.name ASC
                LIMIT ?';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function listFiltered(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(s.full_name LIKE ? OR s.email LIKE ? OR s.student_id LIKE ? OR s.phone LIKE ?)';
            $q = '%' . $filters['search'] . '%';
            array_push($params, $q, $q, $q, $q);
        }
        if (!empty($filters['university_id'])) {
            $where[] = 's.university_id = ?';
            $params[] = (int)$filters['university_id'];
        }
        if (!empty($filters['department_id'])) {
            $where[] = 's.department_id = ?';
            $params[] = (int)$filters['department_id'];
        }
        if (!empty($filters['gender']) && in_array($filters['gender'], ['Male', 'Female'], true)) {
            $where[] = 's.gender = ?';
            $params[] = $filters['gender'];
        }
        if (isset($filters['verified']) && $filters['verified'] !== '') {
            $where[] = 's.email_verified = ?';
            $params[] = $filters['verified'] === '1' ? 1 : 0;
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'active', 'suspended'], true)) {
            $where[] = 's.account_status = ?';
            $params[] = $filters['status'];
        }

        $sql = 'SELECT s.id, s.student_id, s.full_name, s.email, s.phone, s.gender,
                       s.university_id, s.department_id, s.auth_provider,
                       s.email_verified, s.account_status, s.created_at,
                       u.name AS university_name, d.name AS department_name
                FROM students s
                INNER JOIN universities u ON u.id = s.university_id
                INNER JOIN departments d ON d.id = s.department_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY s.id ASC';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function adminUpdateStudent(int $id, array $data): array
    {
        $fullName = trim((string)($data['full_name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $gender = (string)($data['gender'] ?? '');
        $universityId = (int)($data['university_id'] ?? 0);
        $departmentId = (int)($data['department_id'] ?? 0);
        $status = (string)($data['account_status'] ?? 'active');

        if ($fullName === '' || $phone === '' || !\App\Core\Validator::isValidPhone($phone)) {
            return ['ok' => false, 'error' => 'Valid full name and phone number are required.'];
        }
        if (!\App\Core\Validator::isValidGender($gender)) {
            return ['ok' => false, 'error' => 'Invalid gender selection.'];
        }
        if (!DepartmentService::belongsToActiveUniversity($departmentId, $universityId)) {
            return ['ok' => false, 'error' => 'Selected department does not belong to the selected active university.'];
        }
        if (!in_array($status, ['pending', 'active', 'suspended'], true)) {
            return ['ok' => false, 'error' => 'Invalid account status.'];
        }

        $stmt = Database::getConnection()->prepare(
            'UPDATE students SET full_name = ?, phone = ?, gender = ?, university_id = ?, department_id = ?, account_status = ? WHERE id = ?'
        );
        $stmt->execute([$fullName, $phone, $gender, $universityId, $departmentId, $status, $id]);
        return ['ok' => true];
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'active', 'suspended'], true)) {
            return false;
        }
        $stmt = Database::getConnection()->prepare('UPDATE students SET account_status = ? WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }

    public static function deleteStudent(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM students WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
