<?php

/**
 * Crudable
 *
 * Contract that every persistent domain entity (Player, Academy,
 * RecruitmentRequest, ...) implements. This is the "abstraction" OOP pillar
 * in practice: calling code (controllers/pages) depends on this interface,
 * not on the concrete class, so storage details stay hidden behind it.
 */
interface Crudable
{
    public function create(array $data): int;
    public function find(int $id): ?array;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function all(int $limit = 50, int $offset = 0): array;
}
