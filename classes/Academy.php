<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Encryption.php';
require_once __DIR__ . '/../interfaces/Crudable.php';

/**
 * Academy
 *
 * Manages academy records and exposes the roster of graduates linked to
 * each academy. Implements Crudable directly (it has no user account of
 * its own, so it does not extend Person).
 */
class Academy implements Crudable
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        $this->db->run(
            'INSERT INTO academies (name, location, contact_email, contact_phone_enc, established_year, description)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $data['name'], $data['location'], $data['contact_email'],
                Encryption::encrypt($data['contact_phone'] ?? null),
                $data['established_year'] ?: null,
                $data['description'] ?? null,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = $this->db->run('SELECT * FROM academies WHERE academy_id = ?', [$id])->fetch();
        return $row ? $this->decorate($row) : null;
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->run(
            'UPDATE academies SET name = ?, location = ?, contact_email = ?, contact_phone_enc = ?,
             established_year = ?, description = ? WHERE academy_id = ?',
            [
                $data['name'], $data['location'], $data['contact_email'],
                Encryption::encrypt($data['contact_phone'] ?? null),
                $data['established_year'] ?: null,
                $data['description'] ?? null,
                $id,
            ]
        )->rowCount() >= 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->run('DELETE FROM academies WHERE academy_id = ?', [$id])->rowCount() > 0;
    }

    public function all(int $limit = 100, int $offset = 0): array
    {
        $rows = $this->db->run('SELECT * FROM academies ORDER BY name ASC LIMIT ? OFFSET ?', [$limit, $offset])->fetchAll();
        return array_map([$this, 'decorate'], $rows);
    }

    public function graduateCount(int $academyId): int
    {
        $row = $this->db->run('SELECT COUNT(*) c FROM players WHERE academy_id = ?', [$academyId])->fetch();
        return (int) $row['c'];
    }

    private function decorate(array $row): array
    {
        $row['contact_phone'] = Encryption::decrypt($row['contact_phone_enc'] ?? null);
        unset($row['contact_phone_enc']);
        return $row;
    }
}
