-- ==========================================================================
-- Football Academy Graduate Management and Recruitment System
-- Database Schema (Third Normal Form - 3NF)
-- Engine: MySQL 8.0+
-- ==========================================================================
-- Design notes:
--  * Every non-key column depends only on the whole primary key (2NF) and
--    only on the primary key, not on other non-key columns (3NF).
--  * Repeating groups (skills, achievements, videos, career history,
--    performance records) are extracted into their own child tables rather
--    than stored as comma separated columns.
--  * Sensitive personal columns (marked ENC) store ciphertext produced by
--    core/Encryption.php (AES-256-CBC). See docs/documentation.md section 7
--    "Encryption & Key Management" for the full explanation.
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS football_academy_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE football_academy_system;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------------------------
-- 1. ROLES  (lookup table -> removes repeated role strings from users)
-- --------------------------------------------------------------------------
CREATE TABLE roles (
    role_id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name   VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO roles (role_name) VALUES
    ('player'), ('academy_admin'), ('scout'), ('team_manager'), ('super_admin');

-- --------------------------------------------------------------------------
-- 2. USERS  (authentication + identity, one row per account)
-- --------------------------------------------------------------------------
CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    email          VARCHAR(120) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role_id        TINYINT UNSIGNED NOT NULL,
    status         ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
    last_login_at  DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 3. ACADEMIES
-- --------------------------------------------------------------------------
CREATE TABLE academies (
    academy_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(150) NOT NULL,
    location         VARCHAR(150) NOT NULL,
    contact_email    VARCHAR(120) NOT NULL,
    contact_phone_enc VARCHAR(255) NULL,          -- ENC
    established_year YEAR NULL,
    description      TEXT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 4. ACADEMY ADMINS  (1-to-1 extension of users, staff of one academy)
-- --------------------------------------------------------------------------
CREATE TABLE academy_admins (
    admin_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL UNIQUE,
    academy_id  INT UNSIGNED NOT NULL,
    position    VARCHAR(100) NULL,
    CONSTRAINT fk_admin_user    FOREIGN KEY (user_id)    REFERENCES users(user_id)    ON DELETE CASCADE,
    CONSTRAINT fk_admin_academy FOREIGN KEY (academy_id) REFERENCES academies(academy_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 5. PLAYERS  (1-to-1 extension of users -> graduate profile)
-- --------------------------------------------------------------------------
CREATE TABLE players (
    player_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL UNIQUE,
    academy_id        INT UNSIGNED NULL,
    full_name_enc     VARCHAR(255) NOT NULL,   -- ENC
    national_id_enc   VARCHAR(255) NULL,       -- ENC
    phone_enc         VARCHAR(255) NULL,       -- ENC
    date_of_birth     DATE NOT NULL,
    gender            ENUM('male','female') NOT NULL DEFAULT 'male',
    nationality        VARCHAR(60) NULL,
    playing_position  VARCHAR(40) NOT NULL,
    preferred_foot    ENUM('left','right','both') NOT NULL DEFAULT 'right',
    height_cm         DECIMAL(5,2) NULL,
    weight_kg         DECIMAL(5,2) NULL,
    bio               TEXT NULL,
    profile_photo     VARCHAR(255) NULL,
    availability      ENUM('available','contracted','not_available') NOT NULL DEFAULT 'available',
    graduation_year   YEAR NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_player_user    FOREIGN KEY (user_id)    REFERENCES users(user_id)    ON DELETE CASCADE,
    CONSTRAINT fk_player_academy FOREIGN KEY (academy_id) REFERENCES academies(academy_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 6. SCOUTS  (1-to-1 extension of users)
-- --------------------------------------------------------------------------
CREATE TABLE scouts (
    scout_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL UNIQUE,
    organization VARCHAR(150) NULL,
    phone_enc    VARCHAR(255) NULL,   -- ENC
    CONSTRAINT fk_scout_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 7. TEAM MANAGERS (1-to-1 extension of users)
-- --------------------------------------------------------------------------
CREATE TABLE team_managers (
    manager_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL UNIQUE,
    club_name   VARCHAR(150) NOT NULL,
    phone_enc   VARCHAR(255) NULL,   -- ENC
    CONSTRAINT fk_manager_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 8. PLAYER SKILLS (many rows per player -> 1NF/3NF compliant, no CSV column)
-- --------------------------------------------------------------------------
CREATE TABLE player_skills (
    skill_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id   INT UNSIGNED NOT NULL,
    skill_name  VARCHAR(60) NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 100),
    CONSTRAINT fk_skill_player FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    UNIQUE KEY uq_player_skill (player_id, skill_name)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 9. PERFORMANCE RECORDS (match-by-match stats)
-- --------------------------------------------------------------------------
CREATE TABLE performance_records (
    record_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id       INT UNSIGNED NOT NULL,
    match_date      DATE NOT NULL,
    opponent        VARCHAR(120) NULL,
    competition     VARCHAR(120) NULL,
    minutes_played  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    goals           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    assists         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    yellow_cards    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    red_cards       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    match_rating    DECIMAL(3,1) NULL,
    notes           TEXT NULL,
    CONSTRAINT fk_perf_player FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 10. ACHIEVEMENTS
-- --------------------------------------------------------------------------
CREATE TABLE achievements (
    achievement_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id       INT UNSIGNED NOT NULL,
    title           VARCHAR(150) NOT NULL,
    issuing_body    VARCHAR(150) NULL,
    date_achieved   DATE NULL,
    description     TEXT NULL,
    CONSTRAINT fk_ach_player FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 11. CAREER HISTORY
-- --------------------------------------------------------------------------
CREATE TABLE career_history (
    history_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id       INT UNSIGNED NOT NULL,
    club_or_academy VARCHAR(150) NOT NULL,
    role_position   VARCHAR(60) NULL,
    start_date      DATE NOT NULL,
    end_date        DATE NULL,
    CONSTRAINT fk_hist_player FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 12. PLAYER VIDEOS (highlight reels)
-- --------------------------------------------------------------------------
CREATE TABLE player_videos (
    video_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id    INT UNSIGNED NOT NULL,
    title        VARCHAR(150) NOT NULL,
    video_url    VARCHAR(255) NOT NULL,
    uploaded_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_video_player FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 13. RECRUITMENT REQUESTS (scout/manager -> player)
-- --------------------------------------------------------------------------
CREATE TABLE recruitment_requests (
    request_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id     INT UNSIGNED NOT NULL,
    requester_id  INT UNSIGNED NOT NULL,      -- users.user_id of scout/manager
    status        ENUM('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
    message       TEXT NULL,
    response_note TEXT NULL,
    requested_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at  DATETIME NULL,
    CONSTRAINT fk_req_player    FOREIGN KEY (player_id)    REFERENCES players(player_id) ON DELETE CASCADE,
    CONSTRAINT fk_req_requester FOREIGN KEY (requester_id) REFERENCES users(user_id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 14. REPORTS (generated performance / evaluation reports)
-- --------------------------------------------------------------------------
CREATE TABLE reports (
    report_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_id     INT UNSIGNED NOT NULL,
    generated_by  INT UNSIGNED NOT NULL,      -- users.user_id
    report_type   ENUM('performance','evaluation','summary') NOT NULL DEFAULT 'performance',
    content       TEXT NOT NULL,
    generated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_player FOREIGN KEY (player_id)    REFERENCES players(player_id) ON DELETE CASCADE,
    CONSTRAINT fk_report_author FOREIGN KEY (generated_by) REFERENCES users(user_id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- 15. AUDIT LOG (basic security trail for logins & sensitive actions)
-- --------------------------------------------------------------------------
CREATE TABLE audit_log (
    log_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    action       VARCHAR(100) NOT NULL,
    details      VARCHAR(255) NULL,
    ip_address   VARCHAR(45) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Helpful indexes for search & filter performance
-- --------------------------------------------------------------------------
CREATE INDEX idx_players_position    ON players(playing_position);
CREATE INDEX idx_players_availability ON players(availability);
CREATE INDEX idx_players_academy     ON players(academy_id);
CREATE INDEX idx_requests_status     ON recruitment_requests(status);
CREATE INDEX idx_requests_player     ON recruitment_requests(player_id);

SET FOREIGN_KEY_CHECKS = 1;
