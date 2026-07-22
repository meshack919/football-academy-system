<?php

require_once __DIR__ . '/Person.php';
require_once __DIR__ . '/../core/Encryption.php';

/**
 * Scout
 *
 * Represents an independent talent scout. Overrides Person's abstract
 * methods with scout-specific behaviour (polymorphism).
 */
class Scout extends Person
{
    public function getRoleLabel(): string
    {
        return 'Scout';
    }

    public function createProfile(array $data): int
    {
        $this->db->run(
            'INSERT INTO scouts (user_id, organization, phone_enc) VALUES (?, ?, ?)',
            [$this->userId, $data['organization'] ?? null, Encryption::encrypt($data['phone'] ?? null)]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getProfile(): ?array
    {
        $row = $this->db->run('SELECT * FROM scouts WHERE user_id = ?', [$this->userId])->fetch();
        if (!$row) {
            return null;
        }
        $row['phone'] = Encryption::decrypt($row['phone_enc'] ?? null);
        unset($row['phone_enc']);
        return $row;
    }

    public function getDashboardSummary(): array
    {
        $sent = $this->db->run(
            'SELECT COUNT(*) c FROM recruitment_requests WHERE requester_id = ?',
            [$this->userId]
        )->fetch();

        $accepted = $this->db->run(
            'SELECT COUNT(*) c FROM recruitment_requests WHERE requester_id = ? AND status = "accepted"',
            [$this->userId]
        )->fetch();

        return [
            'requests_sent'     => (int) $sent['c'],
            'requests_accepted' => (int) $accepted['c'],
        ];
    }
}
