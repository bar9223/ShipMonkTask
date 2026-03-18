<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Service;

use ShipMonk\SortedLinkedList\Dto\ListDetail;
use ShipMonk\SortedLinkedList\Dto\ListSummary;
use ShipMonk\SortedLinkedList\Entity\SortedList;
use ShipMonk\SortedLinkedList\Exception\DuplicateListException;
use ShipMonk\SortedLinkedList\Exception\InvalidValueException;
use ShipMonk\SortedLinkedList\Exception\ListNotFoundException;
use ShipMonk\SortedLinkedList\Repository\SortedListRepositoryInterface;
use ShipMonk\SortedLinkedList\SortedLinkedList;
use ShipMonk\SortedLinkedList\ValueType;
use function array_map;
use function filter_var;
use function is_int;
use function is_string;

final class SortedListService
{

    public function __construct(private readonly SortedListRepositoryInterface $repository)
    {
    }

    /** @return list<ListSummary> */
    public function getAll(): array
    {
        return array_map(
            static fn (SortedList $entity): ListSummary => new ListSummary(
                name: $entity->getName(),
                valueType: $entity->getValueType()->value,
                itemCount: $entity->getItems()->count()
            ),
            $this->repository->findAll()
        );
    }

    public function create(string $name, ValueType $valueType): ListSummary
    {
        if ($this->repository->exists($name)) {
            throw DuplicateListException::create($name);
        }

        $this->repository->createEntity($name, $valueType);

        return new ListSummary(name: $name, valueType: $valueType->value, itemCount: 0);
    }

    public function getDetail(string $name): ListDetail
    {
        $entity = $this->findEntityOrFail($name);
        $list = $this->loadListOrFail($name);

        return new ListDetail(
            name: $entity->getName(),
            valueType: $entity->getValueType()->value,
            items: $list->toArray()
        );
    }

    /** @return list<int|string> */
    public function addItem(string $name, mixed $rawValue): array
    {
        $entity = $this->findEntityOrFail($name);
        $list = $this->loadListOrFail($name);

        $typedValue = $this->castValue($entity->getValueType(), $rawValue);
        $list->add($typedValue);
        $this->repository->save($name, $list);

        return $list->toArray();
    }

    /** @return list<int|string>|null null when value was not found in the list */
    public function removeItem(string $name, string $rawValue): ?array
    {
        $entity = $this->findEntityOrFail($name);
        $list = $this->loadListOrFail($name);

        $typedValue = $this->castValue($entity->getValueType(), $rawValue);

        if (!$list->remove($typedValue)) {
            return null;
        }

        $this->repository->save($name, $list);

        return $list->toArray();
    }

    public function delete(string $name): void
    {
        if (!$this->repository->exists($name)) {
            throw ListNotFoundException::create($name);
        }

        $this->repository->delete($name);
    }

    private function findEntityOrFail(string $name): SortedList
    {
        $entity = $this->repository->findByName($name);

        if ($entity === null) {
            throw ListNotFoundException::create($name);
        }

        return $entity;
    }

    /** @return SortedLinkedList<int>|SortedLinkedList<string> */
    private function loadListOrFail(string $name): SortedLinkedList
    {
        $list = $this->repository->load($name);

        if ($list === null) {
            throw ListNotFoundException::create($name);
        }

        return $list;
    }

    private function castValue(ValueType $type, mixed $value): int|string
    {
        if ($type === ValueType::Integer) {
            return $this->castToInteger($value);
        }

        if (!is_string($value)) {
            throw InvalidValueException::notString();
        }

        return $value;
    }

    private function castToInteger(mixed $value): int
    {
        if (is_int($value)) {
            $this->validateIntegerRange($value);

            return $value;
        }

        if (is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false) {
            $intValue = (int) $value;
            $this->validateIntegerRange($intValue);

            return $intValue;
        }

        throw InvalidValueException::notInteger();
    }

    private function validateIntegerRange(int $value): void
    {
        if ($value < -2_147_483_648 || $value > 2_147_483_647) {
            throw InvalidValueException::integerOutOfRange();
        }
    }

}
