<?php

require_once __DIR__ . '/Person.php';

/**
 * AcademyAdmin
 *
 * Staff member who manages one academy's information and its graduates.
 * A fourth polymorphic implementation of Person's abstract contract.
 */
class AcademyAdmin extends Person
{
    public function getRoleLabel(): string
    {
        return 'Academy Administrator';
    }

    public function createProfile(int $academyId, ?string $position = null): int
    {
        $this->db->run(
            'INSERT INTO academy_admins (user_id, academy_id, position) VALUES (?, ?, ?)',
            [$this->userId, $academyId, $position]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getProfile(): ?array
    {
        return $this->db->run(
            'SELECT aa.*, a.name AS academy_name FROM academy_admins aa
             JOIN academies a ON a.academy_id = aa.academy_id
             WHERE aa.user_id = ?',
            [$this->userId]
        )->fetch() ?: null;
    }

    public function getManagedAcademyId(): ?int
    {
        $profile = $this->getProfile();
        return $profile ? (int) $profile['academy_id'] : null;
    }

    public function getDashboardSummary(): array
    {
        $academyId = $this->getManagedAcademyId();
        if (!$academyId) {
            return ['academy_linked' => false];
        }

        $graduates = $this->db->run('SELECT COUNT(*) c FROM players WHERE academy_id = ?', [$academyId])->fetch();
        $requests = $this->db->run(
            'SELECT COUNT(*) c FROM recruitment_requests rr
             JOIN players p ON p.player_id = rr.player_id
             WHERE p.academy_id = ? AND rr.status = "pending"',
            [$academyId]
        )->fetch();

        return [
            'academy_linked'   => true,
            'academy_id'       => $academyId,
            'graduate_count'   => (int) $graduates['c'],
            'pending_requests' => (int) $requests['c'],
        ];
    }
}
