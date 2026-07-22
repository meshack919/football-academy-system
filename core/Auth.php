<?php

require_once __DIR__ . '/Database.php';

/**
 * Auth
 *
 * Handles registration, login, logout, session management and role based
 * access control (RBAC) guards used by every protected page.
 *
 * OOP concepts: encapsulation of session/password logic; this class is
 * composed into pages rather than inherited from, favouring composition.
 */
class Auth
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->startSession();
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                // 'secure' => true, // enable once served over HTTPS on AWS
            ]);
            session_start();
        }
    }

    /** Register a new user account. Returns the new user_id. */
    public function register(string $username, string $email, string $password, string $roleName): int
    {
        $username = trim($username);
        $email = strtolower(trim($email));

        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            throw new InvalidArgumentException('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        $existing = $this->db->run(
            'SELECT user_id FROM users WHERE username = ? OR email = ?',
            [$username, $email]
        )->fetch();
        if ($existing) {
            throw new RuntimeException('Username or email is already registered.');
        }

        $role = $this->db->run('SELECT role_id FROM roles WHERE role_name = ?', [$roleName])->fetch();
        if (!$role) {
            throw new InvalidArgumentException('Unknown role.');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT); // secure, salted hash

        $this->db->run(
            'INSERT INTO users (username, email, password_hash, role_id, status) VALUES (?, ?, ?, ?, ?)',
            [$username, $email, $hash, $role['role_id'], 'active']
        );

        $userId = (int) $this->db->lastInsertId();
        $this->log($userId, 'register', 'New account created as ' . $roleName);
        return $userId;
    }

    /** Attempt login. Returns the user row (without password_hash) on success. */
    public function loginUser(string $usernameOrEmail, string $password): array
    {
        $usernameOrEmail = trim($usernameOrEmail);

        $user = $this->db->run(
            'SELECT u.*, r.role_name FROM users u
             JOIN roles r ON r.role_id = u.role_id
             WHERE u.username = ? OR u.email = ?
             LIMIT 1',
            [$usernameOrEmail, strtolower($usernameOrEmail)]
        )->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->log($user['user_id'] ?? null, 'login_failed', 'Bad credentials for "' . $usernameOrEmail . '"');
            throw new RuntimeException('Invalid username/email or password.');
        }

        if ($user['status'] !== 'active') {
            throw new RuntimeException('This account is not active. Contact an administrator.');
        }

        // Regenerate the session id on privilege change to prevent session fixation.
        session_regenerate_id(true);

        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role_name'];
        $_SESSION['login_at'] = time();

        $this->db->run('UPDATE users SET last_login_at = NOW() WHERE user_id = ?', [$user['user_id']]);
        $this->log((int) $user['user_id'], 'login_success', null);

        unset($user['password_hash']);
        return $user;
    }

    public function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->log((int) $_SESSION['user_id'], 'logout', null);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path']);
        }
        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }

    public function currentUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function currentRole(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public function currentUsername(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    /** Redirect to login unless the user is authenticated. */
    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }
    }

    /** Redirect (403 page) unless the current user's role is in $roles. Role based access control. */
    public function requireRole(array $roles): void
    {
        $this->requireLogin();
        if (!in_array($this->currentRole(), $roles, true)) {
            http_response_code(403);
            require APP_ROOT . '/includes/403.php';
            exit;
        }
    }

    public function log(?int $userId, string $action, ?string $details): void
    {
        $this->db->run(
            'INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)',
            [$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? null]
        );
    }
}
