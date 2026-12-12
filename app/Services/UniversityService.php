<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class UniversityService
{
    public static function getAll(?string $search = null, ?string $status = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($search !== null && $search !== '') {
            $where[] = '(u.name LIKE ? OR u.code LIKE ? OR u.city LIKE ?)';
            $q = '%' . $search . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        if ($status !== null && in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        $sql = 'SELECT u.*,
                (SELECT COUNT(*) FROM departments d WHERE d.university_id = u.id) AS department_count,
                (SELECT COUNT(*) FROM students s WHERE s.university_id = u.id) AS student_count
                FROM universities u
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.name ASC';
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getActiveList(): array
    {
        return Database::getConnection()
            ->query("SELECT id, name, code, city FROM universities WHERE status = 'active' ORDER BY name ASC")
            ->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT u.*,
            (SELECT COUNT(*) FROM departments d WHERE d.university_id = u.id) AS department_count,
            (SELECT COUNT(*) FROM students s WHERE s.university_id = u.id) AS student_count
            FROM universities u WHERE u.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $city = trim((string)($data['city'] ?? ''));
        $website = trim((string)($data['website'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '' || $code === '') {
            return ['ok' => false, 'error' => 'University name and code are required.'];
        }
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Invalid website URL format.'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM universities WHERE name = ? OR code = ? LIMIT 1');
        $dup->execute([$name, $code]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'A university with this name or code already exists.'];
        }

        $stmt = $pdo->prepare('INSERT INTO universities (name, code, city, website, description, status) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $code, $city ?: null, $website ?: null, $description ?: null, $status]);
        return ['ok' => true, 'id' => (int)$pdo->lastInsertId()];
    }

    public static function update(int $id, array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $city = trim((string)($data['city'] ?? ''));
        $website = trim((string)($data['website'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '' || $code === '') {
            return ['ok' => false, 'error' => 'University name and code are required.'];
        }
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Invalid website URL format.'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM universities WHERE (name = ? OR code = ?) AND id != ? LIMIT 1');
        $dup->execute([$name, $code, $id]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'Another university with this name or code already exists.'];
        }

        $stmt = $pdo->prepare('UPDATE universities SET name = ?, code = ?, city = ?, website = ?, description = ?, status = ? WHERE id = ?');
        $stmt->execute([$name, $code, $city ?: null, $website ?: null, $description ?: null, $status, $id]);
        return ['ok' => true];
    }

    public static function toggleStatus(int $id, string $status): bool
    {
        $status = $status === 'inactive' ? 'inactive' : 'active';
        $stmt = Database::getConnection()->prepare('UPDATE universities SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }

    public static function safeDelete(int $id): array
    {
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Invalid university ID.'];
        }
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $delStu = $pdo->prepare('DELETE FROM students WHERE university_id = ? OR department_id IN (SELECT id FROM departments WHERE university_id = ?)');
            $delStu->execute([$id, $id]);

            $delDept = $pdo->prepare('DELETE FROM departments WHERE university_id = ?');
            $delDept->execute([$id]);

            $delUni = $pdo->prepare('DELETE FROM universities WHERE id = ?');
            $delUni->execute([$id]);

            if ($delUni->rowCount() === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'University not found.'];
            }

            $pdo->commit();
            return [
                'ok' => true,
                'deleted_departments' => $delDept->rowCount(),
                'deleted_students' => $delStu->rowCount(),
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('University delete error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Failed to delete university.'];
        }
    }
}
