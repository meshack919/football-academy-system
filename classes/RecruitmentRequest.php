<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../interfaces/Crudable.php';

/**
 * RecruitmentRequest
 *
 * Represents a scout/manager's interest in a player, and the player's
 * (or academy's) response. This is the core "Scouting and Recruitment
 * Management" module referenced in the assignment brief.
 */
class RecruitmentRequest implements Crudable
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        $this->db->run(
            'INSERT INTO recruitment_requests (player_id, requester_id, message, status)
             VALUES (?, ?, ?, "pending")',
            [$data['player_id'], $data['requester_id'], $data['message'] ?? null]
        );
        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        return $this->db->run(
            'SELECT rr.*, u.username AS requester_username, u.email AS requester_email, r.role_name AS requester_role
             FROM recruitment_requests rr
             JOIN users u ON u.user_id = rr.requester_id
             JOIN roles r ON r.role_id = u.role_id
             WHERE rr.request_id = ?',
            [$id]
        )->fetch() ?: null;
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->run(
            'UPDATE recruitment_requests SET status = ?, response_note = ?, responded_at = NOW() WHERE request_id = ?',
            [$data['status'], $data['response_note'] ?? null, $id]
        )->rowCount() >= 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->run('DELETE FROM recruitment_requests WHERE request_id = ?', [$id])->rowCount() > 0;
    }

    public function all(int $limit = 50, int $offset = 0): array
    {
        return $this->db->run(
            'SELECT rr.*, u.username AS requester_username FROM recruitment_requests rr
             JOIN users u ON u.user_id = rr.requester_id
             ORDER BY rr.requested_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll();
    }

    /** Requests sent by a given scout/manager (their own outbox). */
    public function byRequester(int $requesterId): array
    {
        return $this->db->run(
            'SELECT rr.*, p.playing_position, p.full_name_enc, p.player_id
             FROM recruitment_requests rr
             JOIN players p ON p.player_id = rr.player_id
             WHERE rr.requester_id = ?
             ORDER BY rr.requested_at DESC',
            [$requesterId]
        )->fetchAll();
    }

    /** Requests received for a given player (their inbox). */
    public function byPlayer(int $playerId): array
    {
        return $this->db->run(
            'SELECT rr.*, u.username AS requester_username, r.role_name AS requester_role
             FROM recruitment_requests rr
             JOIN users u ON u.user_id = rr.requester_id
             JOIN roles r ON r.role_id = u.role_id
             WHERE rr.player_id = ?
             ORDER BY rr.requested_at DESC',
            [$playerId]
        )->fetchAll();
    }

    public function withdraw(int $id, int $requesterId): bool
    {
        // requester_id check prevents one user from withdrawing another user's request (IDOR protection).
        return $this->db->run(
            'UPDATE recruitment_requests SET status = "withdrawn" WHERE request_id = ? AND requester_id = ?',
            [$id, $requesterId]
        )->rowCount() > 0;
    }
}
