<?php

/**
 * Searchable
 *
 * Implemented by classes that support the advanced search/filter feature
 * (currently Player). Keeping this as a separate interface from Crudable
 * follows interface segregation: not every entity needs to be searchable.
 */
interface Searchable
{
    /**
     * @param array $filters e.g. ['position' => 'Winger', 'min_age' => 16, 'max_age' => 21]
     */
    public function search(array $filters, int $limit = 50, int $offset = 0): array;
}
