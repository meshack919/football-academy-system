<?php

require_once __DIR__ . '/../core/Database.php';

/**
 * Person (abstract)
 *
 * Common base for every profile type that extends a `users` account:
 * Player, Scout, TeamManager, AcademyAdmin. Declares shared, protected
 * state (encapsulation) and an abstract method that each subclass must
 * provide its own implementation of (polymorphism) — each role's
 * dashboard summary is completely different in content but is called
 * the same way by dashboard.php regardless of which subclass it is.
 *
 * OOP concepts demonstrated here: abstraction (cannot be instantiated
 * directly), inheritance (shared constructor + protected $db/$userId),
 * polymorphism (getDashboardSummary() / getRoleLabel() overridden per role).
 */
abstract class Person
{
    protected Database $db;
    protected int $userId;
    protected array $userRow = [];

   public function __construct(?int $userId = null)
{
    $this->db = Database::getInstance();

    if ($userId !== null) {
        $this->userId = $userId;
        $this->loadUser();
    }
} 

    private function loadUser(): void
    {
        $row = $this->db->run('SELECT * FROM users WHERE user_id = ?', [$this->userId])->fetch();
        if (!$row) {
            throw new RuntimeException('User account not found.');
        }
        $this->userRow = $row;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getUsername(): string
    {
        return $this->userRow['username'];
    }

    public function getEmail(): string
    {
        return $this->userRow['email'];
    }

    /** Each concrete role returns a human readable label ("Player", "Scout", ...). */
    abstract public function getRoleLabel(): string;

    /** Each concrete role returns the key metrics shown on its dashboard. */
    abstract public function getDashboardSummary(): array;
}
