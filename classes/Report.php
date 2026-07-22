<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Player.php';

/**
 * Report
 *
 * Builds and stores performance/evaluation reports on a player, and
 * provides the aggregate numbers used by the dashboard analytics module.
 */
class Report
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function generatePerformanceSummary(int $playerId): array
    {
        $agg = $this->db->run(
            'SELECT COUNT(*) AS matches, COALESCE(SUM(goals),0) AS goals,
                    COALESCE(SUM(assists),0) AS assists,
                    COALESCE(AVG(match_rating),0) AS avg_rating,
                    COALESCE(SUM(minutes_played),0) AS minutes
             FROM performance_records WHERE player_id = ?',
            [$playerId]
        )->fetch();

        $agg['avg_rating'] = round((float) $agg['avg_rating'], 2);
        return $agg;
    }

    public function save(int $playerId, int $generatedBy, string $type, string $content): int
    {
        $this->db->run(
            'INSERT INTO reports (player_id, generated_by, report_type, content) VALUES (?, ?, ?, ?)',
            [$playerId, $generatedBy, $type, $content]
        );
        return (int) $this->db->lastInsertId();
    }

    public function forPlayer(int $playerId): array
    {
        return $this->db->run(
            'SELECT r.*, u.username AS author FROM reports r
             JOIN users u ON u.user_id = r.generated_by
             WHERE r.player_id = ? ORDER BY r.generated_at DESC',
            [$playerId]
        )->fetchAll();
    }

    /** System-wide analytics used on the super_admin / academy_admin dashboards. */
    public function systemAnalytics(): array
    {
        $totals = $this->db->run(
            'SELECT
                (SELECT COUNT(*) FROM players) AS total_players,
                (SELECT COUNT(*) FROM academies) AS total_academies,
                (SELECT COUNT(*) FROM users WHERE role_id = (SELECT role_id FROM roles WHERE role_name = "scout")) AS total_scouts,
                (SELECT COUNT(*) FROM users WHERE role_id = (SELECT role_id FROM roles WHERE role_name = "team_manager")) AS total_managers,
                (SELECT COUNT(*) FROM recruitment_requests) AS total_requests,
                (SELECT COUNT(*) FROM recruitment_requests WHERE status = "accepted") AS accepted_requests
            '
        )->fetch();

        $byPosition = $this->db->run(
            'SELECT playing_position, COUNT(*) AS total FROM players GROUP BY playing_position ORDER BY total DESC'
        )->fetchAll();

        return ['totals' => $totals, 'by_position' => $byPosition];
    }
}
