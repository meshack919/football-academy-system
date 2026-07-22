<?php

require_once __DIR__ . '/Person.php';
require_once __DIR__ . '/../interfaces/Crudable.php';
require_once __DIR__ . '/../interfaces/Searchable.php';
require_once __DIR__ . '/../core/Encryption.php';

/**
 * Player
 *
 * Represents a football academy graduate's profile plus all related child
 * records (skills, performance, achievements, career history, videos).
 *
 * Inheritance: extends Person (shared user-account behaviour).
 * Polymorphism: implements getRoleLabel()/getDashboardSummary() differently
 *   from Scout/TeamManager/AcademyAdmin.
 * Abstraction: implements Crudable + Searchable so controllers work against
 *   those contracts.
 * Encapsulation: sensitive fields (full name, national id, phone) are
 *   encrypted/decrypted internally; callers only ever see plaintext arrays.
 */
class Player extends Person implements Crudable, Searchable
{
    public function getRoleLabel(): string
    {
        return 'Player';
    }

    public function getDashboardSummary(): array
    {
        $profile = $this->findByUserId($this->userId);
        if (!$profile) {
            return ['profile_complete' => false];
        }
        $playerId = $profile['player_id'];

        $requests = $this->db->run(
            'SELECT COUNT(*) c FROM recruitment_requests WHERE player_id = ? AND status = "pending"',
            [$playerId]
        )->fetch();

        $matches = $this->db->run(
            'SELECT COUNT(*) c FROM performance_records WHERE player_id = ?',
            [$playerId]
        )->fetch();

        return [
            'profile_complete'   => true,
            'profile'            => $profile,
            'pending_requests'   => (int) $requests['c'],
            'matches_logged'     => (int) $matches['c'],
        ];
    }

    // ---------------------------------------------------------------- CRUD

    public function create(array $data): int
    {
        $sql = 'INSERT INTO players
                (user_id, academy_id, full_name_enc, national_id_enc, phone_enc, date_of_birth,
                 gender, nationality, playing_position, preferred_foot, height_cm, weight_kg,
                 bio, profile_photo, availability, graduation_year)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $this->db->run($sql, [
            $data['user_id'],
            $data['academy_id'] ?: null,
            Encryption::encrypt($data['full_name']),
            Encryption::encrypt($data['national_id'] ?? null),
            Encryption::encrypt($data['phone'] ?? null),
            $data['date_of_birth'],
            $data['gender'] ?? 'male',
            $data['nationality'] ?? null,
            $data['playing_position'],
            $data['preferred_foot'] ?? 'right',
            $data['height_cm'] ?: null,
            $data['weight_kg'] ?: null,
            $data['bio'] ?? null,
            $data['profile_photo'] ?? null,
            $data['availability'] ?? 'available',
            $data['graduation_year'] ?: null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = $this->db->run(
            'SELECT p.*, a.name AS academy_name, u.email, u.username
             FROM players p
             LEFT JOIN academies a ON a.academy_id = p.academy_id
             JOIN users u ON u.user_id = p.user_id
             WHERE p.player_id = ?',
            [$id]
        )->fetch();

        return $row ? $this->decorate($row) : null;
    }

    public function findByUserId(int $userId): ?array
    {
        $row = $this->db->run(
            'SELECT p.*, a.name AS academy_name, u.email, u.username
             FROM players p
             LEFT JOIN academies a ON a.academy_id = p.academy_id
             JOIN users u ON u.user_id = p.user_id
             WHERE p.user_id = ?',
            [$userId]
        )->fetch();

        return $row ? $this->decorate($row) : null;
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE players SET
                    academy_id = ?, full_name_enc = ?, national_id_enc = ?, phone_enc = ?,
                    date_of_birth = ?, gender = ?, nationality = ?, playing_position = ?,
                    preferred_foot = ?, height_cm = ?, weight_kg = ?, bio = ?,
                    availability = ?, graduation_year = ?
                WHERE player_id = ?';

        $stmt = $this->db->run($sql, [
            $data['academy_id'] ?: null,
            Encryption::encrypt($data['full_name']),
            Encryption::encrypt($data['national_id'] ?? null),
            Encryption::encrypt($data['phone'] ?? null),
            $data['date_of_birth'],
            $data['gender'] ?? 'male',
            $data['nationality'] ?? null,
            $data['playing_position'],
            $data['preferred_foot'] ?? 'right',
            $data['height_cm'] ?: null,
            $data['weight_kg'] ?: null,
            $data['bio'] ?? null,
            $data['availability'] ?? 'available',
            $data['graduation_year'] ?: null,
            $id,
        ]);

        return $stmt->rowCount() >= 0;
    }

    public function updatePhoto(int $id, string $photoPath): bool
    {
        return $this->db->run('UPDATE players SET profile_photo = ? WHERE player_id = ?', [$photoPath, $id])
            ->rowCount() >= 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->run('DELETE FROM players WHERE player_id = ?', [$id])->rowCount() > 0;
    }

    public function all(int $limit = 50, int $offset = 0): array
    {
        $rows = $this->db->run(
            'SELECT p.*, a.name AS academy_name FROM players p
             LEFT JOIN academies a ON a.academy_id = p.academy_id
             ORDER BY p.created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll();

        return array_map([$this, 'decorate'], $rows);
    }

    // ------------------------------------------------------------ Search

    public function search(array $filters, int $limit = 50, int $offset = 0): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['position'])) {
            $where[] = 'p.playing_position = ?';
            $params[] = $filters['position'];
        }
        if (!empty($filters['availability'])) {
            $where[] = 'p.availability = ?';
            $params[] = $filters['availability'];
        }
        if (!empty($filters['academy_id'])) {
            $where[] = 'p.academy_id = ?';
            $params[] = $filters['academy_id'];
        }
        if (!empty($filters['preferred_foot'])) {
            $where[] = 'p.preferred_foot = ?';
            $params[] = $filters['preferred_foot'];
        }
        if (!empty($filters['min_age'])) {
            $where[] = 'p.date_of_birth <= DATE_SUB(CURDATE(), INTERVAL ? YEAR)';
            $params[] = (int) $filters['min_age'];
        }
        if (!empty($filters['max_age'])) {
            $where[] = 'p.date_of_birth >= DATE_SUB(CURDATE(), INTERVAL ? YEAR)';
            $params[] = (int) $filters['max_age'];
        }
        if (!empty($filters['keyword'])) {
            $where[] = '(p.playing_position LIKE ? OR p.nationality LIKE ? OR p.bio LIKE ?)';
            $like = '%' . $filters['keyword'] . '%';
            array_push($params, $like, $like, $like);
        }

        $sql = 'SELECT p.*, a.name AS academy_name FROM players p
                LEFT JOIN academies a ON a.academy_id = p.academy_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $rows = $this->db->run($sql, $params)->fetchAll();
        return array_map([$this, 'decorate'], $rows);
    }

    // ----------------------------------------------------- Child records

    public function getSkills(int $playerId): array
    {
        return $this->db->run('SELECT * FROM player_skills WHERE player_id = ? ORDER BY rating DESC', [$playerId])->fetchAll();
    }

    public function addSkill(int $playerId, string $name, int $rating): void
    {
        $this->db->run(
            'INSERT INTO player_skills (player_id, skill_name, rating) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating)',
            [$playerId, $name, $rating]
        );
    }

    public function getPerformanceRecords(int $playerId): array
    {
        return $this->db->run('SELECT * FROM performance_records WHERE player_id = ? ORDER BY match_date DESC', [$playerId])->fetchAll();
    }

    public function addPerformanceRecord(int $playerId, array $r): int
    {
        $this->db->run(
            'INSERT INTO performance_records
             (player_id, match_date, opponent, competition, minutes_played, goals, assists, yellow_cards, red_cards, match_rating, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $playerId, $r['match_date'], $r['opponent'] ?? null, $r['competition'] ?? null,
                $r['minutes_played'] ?? 0, $r['goals'] ?? 0, $r['assists'] ?? 0,
                $r['yellow_cards'] ?? 0, $r['red_cards'] ?? 0, $r['match_rating'] ?: null, $r['notes'] ?? null,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getAchievements(int $playerId): array
    {
        return $this->db->run('SELECT * FROM achievements WHERE player_id = ? ORDER BY date_achieved DESC', [$playerId])->fetchAll();
    }

    public function addAchievement(int $playerId, array $a): int
    {
        $this->db->run(
            'INSERT INTO achievements (player_id, title, issuing_body, date_achieved, description) VALUES (?, ?, ?, ?, ?)',
            [$playerId, $a['title'], $a['issuing_body'] ?? null, $a['date_achieved'] ?: null, $a['description'] ?? null]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getCareerHistory(int $playerId): array
    {
        return $this->db->run('SELECT * FROM career_history WHERE player_id = ? ORDER BY start_date DESC', [$playerId])->fetchAll();
    }

    public function addCareerHistory(int $playerId, array $h): int
    {
        $this->db->run(
            'INSERT INTO career_history (player_id, club_or_academy, role_position, start_date, end_date) VALUES (?, ?, ?, ?, ?)',
            [$playerId, $h['club_or_academy'], $h['role_position'] ?? null, $h['start_date'], $h['end_date'] ?: null]
        );
        return (int) $this->db->lastInsertId();
    }

    public function getVideos(int $playerId): array
    {
        return $this->db->run('SELECT * FROM player_videos WHERE player_id = ? ORDER BY uploaded_at DESC', [$playerId])->fetchAll();
    }

    public function addVideo(int $playerId, string $title, string $url): int
    {
        $this->db->run(
            'INSERT INTO player_videos (player_id, title, video_url) VALUES (?, ?, ?)',
            [$playerId, $title, $url]
        );
        return (int) $this->db->lastInsertId();
    }

    public function deleteChildRecord(string $table, string $idColumn, int $id, int $playerId): bool
    {
        $allowed = ['player_skills' => 'skill_id', 'performance_records' => 'record_id',
                    'achievements' => 'achievement_id', 'career_history' => 'history_id',
                    'player_videos' => 'video_id'];
        if (!isset($allowed[$table]) || $allowed[$table] !== $idColumn) {
            throw new InvalidArgumentException('Invalid child table.');
        }
        // player_id check defends against IDOR (deleting another player's record).
        return $this->db->run("DELETE FROM {$table} WHERE {$idColumn} = ? AND player_id = ?", [$id, $playerId])
            ->rowCount() > 0;
    }

    // ------------------------------------------------------------- Utils

    public static function calculateAge(string $dob): int
    {
        $birth = new DateTime($dob);
        $today = new DateTime('today');
        return (int) $birth->diff($today)->y;
    }

    /** Decrypt sensitive columns and add computed fields before returning to callers. */
    private function decorate(array $row): array
    {
        $row['full_name']   = Encryption::decrypt($row['full_name_enc'] ?? null);
        $row['national_id'] = Encryption::decrypt($row['national_id_enc'] ?? null);
        $row['phone']       = Encryption::decrypt($row['phone_enc'] ?? null);
        $row['age']         = isset($row['date_of_birth']) ? self::calculateAge($row['date_of_birth']) : null;
        unset($row['full_name_enc'], $row['national_id_enc'], $row['phone_enc']);
        return $row;
    }
}
