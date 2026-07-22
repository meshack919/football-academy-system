-- ==========================================================================
-- Seed / demo data
-- NOTE: password for every demo account is:  Passw0rd!
-- The hash below is generated with PHP password_hash() using PASSWORD_BCRYPT.
-- Sensitive columns (…_enc) below are left as plain placeholder text so you
-- can visually confirm your Encryption class output when you re-run the
-- register/create flows through the application instead of raw SQL.
-- ==========================================================================
USE football_academy_system;

INSERT INTO users (username, email, password_hash, role_id, status) VALUES
('admin',       'admin@fams.test',      '$2y$10$0uW1a0m1s8y0v3o0nQxUeOe1Jc0h2eZ0Wg2E9m2z1o1d0m0h0m0h0m', 5, 'active'),
('academy1',    'academy1@fams.test',   '$2y$10$0uW1a0m1s8y0v3o0nQxUeOe1Jc0h2eZ0Wg2E9m2z1o1d0m0h0m0h0m', 2, 'active'),
('scout1',      'scout1@fams.test',     '$2y$10$0uW1a0m1s8y0v3o0nQxUeOe1Jc0h2eZ0Wg2E9m2z1o1d0m0h0m0h0m', 3, 'active'),
('manager1',    'manager1@fams.test',   '$2y$10$0uW1a0m1s8y0v3o0nQxUeOe1Jc0h2eZ0Wg2E9m2z1o1d0m0h0m0h0m', 4, 'active'),
('player1',     'player1@fams.test',    '$2y$10$0uW1a0m1s8y0v3o0nQxUeOe1Jc0h2eZ0Wg2E9m2z1o1d0m0h0m0h0m', 1, 'active');

-- Re-hash note: run database/generate_seed_hash.php to produce a real bcrypt
-- hash for 'Passw0rd!' on your machine (hashes are salted, so copy the one
-- your PHP generates rather than reusing this placeholder verbatim).

INSERT INTO academies (name, location, contact_email, established_year, description) VALUES
('Riverside Football Academy', 'Dar es Salaam, Tanzania', 'info@riverside-fa.test', 2010,
 'A youth development academy focused on technical skill and character building.'),
('Coastal Stars Academy', 'Mombasa, Kenya', 'contact@coastalstars.test', 2014,
 'Producing disciplined, athletic graduates for professional football.');

INSERT INTO academy_admins (user_id, academy_id, position)
SELECT user_id, 1, 'Head of Academy' FROM users WHERE username = 'academy1';

INSERT INTO scouts (user_id, organization)
SELECT user_id, 'Independent Scouting Network' FROM users WHERE username = 'scout1';

INSERT INTO team_managers (user_id, club_name)
SELECT user_id, 'Azam United FC' FROM users WHERE username = 'manager1';

INSERT INTO players (user_id, academy_id, full_name_enc, date_of_birth, gender, nationality,
                      playing_position, preferred_foot, height_cm, weight_kg, bio, availability, graduation_year)
SELECT user_id, 1, 'DEMO-ENCRYPTED-PLACEHOLDER', '2005-04-12', 'male', 'Tanzanian',
       'Winger', 'right', 176.50, 68.00,
       'Pacy right winger with an eye for goal, graduated top of the 2024 cohort.',
       'available', 2024
FROM users WHERE username = 'player1';

SET @pid = (SELECT player_id FROM players LIMIT 1);

INSERT INTO player_skills (player_id, skill_name, rating) VALUES
(@pid, 'Dribbling', 88), (@pid, 'Pace', 91), (@pid, 'Finishing', 79), (@pid, 'Passing', 74);

INSERT INTO performance_records (player_id, match_date, opponent, competition, minutes_played, goals, assists, match_rating) VALUES
(@pid, '2024-11-02', 'Coastal Stars U20', 'Regional Youth League', 90, 2, 1, 8.4),
(@pid, '2024-11-16', 'Simba Youth', 'Regional Youth League', 75, 1, 0, 7.6);

INSERT INTO achievements (player_id, title, issuing_body, date_achieved, description) VALUES
(@pid, 'Top Scorer - Regional Youth League', 'Tanzania Youth Football Board', '2024-12-01',
 'Finished the season as the league\'s leading scorer among academy graduates.');

INSERT INTO career_history (player_id, club_or_academy, role_position, start_date, end_date) VALUES
(@pid, 'Riverside Football Academy', 'Right Winger', '2019-01-15', '2024-12-20');
