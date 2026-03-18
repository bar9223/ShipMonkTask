<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Repository;

use ShipMonk\SortedLinkedList\Entity\SortedList;
use ShipMonk\SortedLinkedList\SortedLinkedList;
use ShipMonk\SortedLinkedList\ValueType;

interface SortedListRepositoryInterface
{

    /**
     * @param SortedLinkedList<int>|SortedLinkedList<string> $list
     */
    public function save(string $name, SortedLinkedList $list): void;

    /**
     * @return SortedLinkedList<int>|SortedLinkedList<string>|null
     */
    public function load(string $name): ?SortedLinkedList;

    public function delete(string $name): void;

    public function exists(string $name): bool;

    /** @return list<SortedList> */
    public function findAll(): array;

    public function findByName(string $name): ?SortedList;

    public function createEntity(string $name, ValueType $valueType): void;

}
