<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class DepartmentService
{
    public static function getAll(?string $search = null, ?int $universityId = null, ?string $status = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($search !== null && $search !== '') {
            $where[] = '(d.name LIKE ? OR d.code LIKE ? OR u.name LIKE ?)';
            $q = '%' . $search . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        if ($universityId !== null && $universityId > 0) {
            $where[] = 'd.university_id = ?';
            $params[] = $universityId;
        }
        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }
        $sql = 'SELECT d.*, u.name AS university_name, u.code AS university_code,
                (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS student_count
                FROM departments d
                INNER JOIN universities u ON u.id = d.university_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.name ASC, d.name ASC';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getActiveByUniversity(int $universityId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT d.id, d.name, d.code
             FROM departments d
             INNER JOIN universities u ON u.id = d.university_id
             WHERE d.university_id = ? AND d.status = 'active' AND u.status = 'active'
             ORDER BY d.name ASC"
        );
        $stmt->execute([$universityId]);
        return $stmt->fetchAll();
    }

    public static function belongsToActiveUniversity(int $departmentId, int $universityId): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT d.id FROM departments d
             INNER JOIN universities u ON u.id = d.university_id
             WHERE d.id = ? AND d.university_id = ? AND d.status = 'active' AND u.status = 'active'
             LIMIT 1"
        );
        $stmt->execute([$departmentId, $universityId]);
        return (bool)$stmt->fetch();
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, u.name AS university_name,
             (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS student_count
             FROM departments d
             INNER JOIN universities u ON u.id = d.university_id
             WHERE d.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): array
    {
        $universityId = (int)($data['university_id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($universityId <= 0 || $name === '' || $code === '') {
            return ['ok' => false, 'error' => 'University, department name, and code are required.'];
        }
        if (!UniversityService::findById($universityId)) {
            return ['ok' => false, 'error' => 'Selected university does not exist.'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM departments WHERE university_id = ? AND (name = ? OR code = ?) LIMIT 1');
        $dup->execute([$universityId, $name, $code]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'A department with this name or code already exists in the selected university.'];
        }

        $stmt = $pdo->prepare('INSERT INTO departments (university_id, name, code, description, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$universityId, $name, $code, $description ?: null, $status]);
        return ['ok' => true, 'id' => (int)$pdo->lastInsertId()];
    }

    public static function update(int $id, array $data): array
    {
        $universityId = (int)($data['university_id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($universityId <= 0 || $name === '' || $code === '') {
            return ['ok' => false, 'error' => 'University, department name, and code are required.'];
        }
        if (!UniversityService::findById($universityId)) {
            return ['ok' => false, 'error' => 'Selected university does not exist.'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM departments WHERE university_id = ? AND (name = ? OR code = ?) AND id != ? LIMIT 1');
        $dup->execute([$universityId, $name, $code, $id]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'Another department with this name or code already exists in the selected university.'];
        }

        $stmt = $pdo->prepare('UPDATE departments SET university_id = ?, name = ?, code = ?, description = ?, status = ? WHERE id = ?');
        $stmt->execute([$universityId, $name, $code, $description ?: null, $status, $id]);
        return ['ok' => true];
    }

    public static function toggleStatus(int $id, string $status): bool
    {
        $status = $status === 'inactive' ? 'inactive' : 'active';
        $stmt = Database::getConnection()->prepare('UPDATE departments SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }

    public static function safeDelete(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Invalid department ID.'];
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $delStu = $pdo->prepare('DELETE FROM students WHERE department_id = ?');
            $delStu->execute([$id]);

            $delDept = $pdo->prepare('DELETE FROM departments WHERE id = ?');
            $delDept->execute([$id]);

            if ($delDept->rowCount() === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Department not found.'];
            }

            $pdo->commit();
            return ['ok' => true, 'deleted_students' => $delStu->rowCount()];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Department delete error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Failed to delete department.'];
        }
    }
}
