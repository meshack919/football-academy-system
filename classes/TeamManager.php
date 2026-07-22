<?php

require_once __DIR__ . '/Person.php';
require_once __DIR__ . '/../core/Encryption.php';

/**
 * TeamManager
 *
 * Represents a professional club's team manager who recruits graduates.
 * Same base as Scout but a distinct role with its own club affiliation
 * and dashboard metrics - another example of polymorphism over Person.
 */
class TeamManager extends Person
{
    public function getRoleLabel(): string
    {
        return 'Team Manager';
    }

    public function createProfile(array $data): int
    {
        $this->db->run(
            'INSERT INTO team_managers (user_id, club_name, phone_enc) VALUES (?, ?, ?)',
            [$this->userId, $data['club_name'], Encryption::encrypt($data['phone'] ?? null)]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getProfile(): ?array
    {
        $row = $this->db->run('SELECT * FROM team_managers WHERE user_id = ?', [$this->userId])->fetch();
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

        $pending = $this->db->run(
            'SELECT COUNT(*) c FROM recruitment_requests WHERE requester_id = ? AND status = "pending"',
            [$this->userId]
        )->fetch();

        return [
            'requests_sent'    => (int) $sent['c'],
            'requests_pending' => (int) $pending['c'],
        ];
    }
}
