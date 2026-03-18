<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Repository;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use ShipMonk\SortedLinkedList\Entity\SortedList;
use ShipMonk\SortedLinkedList\Entity\SortedListItem;
use ShipMonk\SortedLinkedList\SortedLinkedList;
use ShipMonk\SortedLinkedList\ValueType;
use function is_int;

final class SortedListRepository implements SortedListRepositoryInterface
{

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * Persists a SortedLinkedList to the database under the given name.
     * If a list with this name already exists, its items are replaced.
     *
     * @param SortedLinkedList<int>|SortedLinkedList<string> $list
     */
    public function save(string $name, SortedLinkedList $list): void
    {
        $this->entityManager->wrapInTransaction(function () use ($name, $list): void {
            $entity = $this->findOrCreateEntity($name, $list);
            $this->persistItems($entity, $list);
            $this->entityManager->flush();
        });
    }

    /**
     * Loads a SortedLinkedList from the database by name.
     *
     * @return SortedLinkedList<int>|SortedLinkedList<string>|null
     */
    public function load(string $name): ?SortedLinkedList
    {
        $entity = $this->findByName($name);

        if ($entity === null) {
            return null;
        }

        return $entity->getValueType() === ValueType::Integer
            ? $this->loadIntegerList($entity)
            : $this->loadStringList($entity);
    }

    public function delete(string $name): void
    {
        $entity = $this->findByName($name);

        if ($entity === null) {
            return;
        }

        $this->entityManager->wrapInTransaction(function () use ($entity): void {
            $this->entityManager->remove($entity);
            $this->entityManager->flush();
        });
    }

    public function exists(string $name): bool
    {
        return $this->findByName($name) !== null;
    }

    /** @return list<SortedList> */
    public function findAll(): array
    {
        /** @var list<SortedList> */
        return $this->entityManager
            ->getRepository(SortedList::class)
            ->findAll();
    }

    public function findByName(string $name): ?SortedList
    {
        return $this->entityManager
            ->getRepository(SortedList::class)
            ->findOneBy(['name' => $name]);
    }

    public function createEntity(string $name, ValueType $valueType): void
    {
        $entity = new SortedList(name: $name, valueType: $valueType, createdAt: new DateTimeImmutable());
        $this->entityManager->persist($entity);
        $this->entityManager->flush();
    }

    /** @param SortedLinkedList<int>|SortedLinkedList<string> $list */
    private function findOrCreateEntity(string $name, SortedLinkedList $list): SortedList
    {
        $entity = $this->findByName($name);

        if ($entity !== null) {
            $entity->clearItems();
            $this->entityManager->flush();

            return $entity;
        }

        $entity = new SortedList(
            name: $name,
            valueType: $list->getType(),
            createdAt: new DateTimeImmutable()
        );
        $this->entityManager->persist($entity);

        return $entity;
    }

    /** @param SortedLinkedList<int>|SortedLinkedList<string> $list */
    private function persistItems(SortedList $entity, SortedLinkedList $list): void
    {
        $position = 0;

        foreach ($list->toArray() as $value) {
            $item = new SortedListItem(
                list: $entity,
                valueInt: is_int($value) ? $value : null,
                valueString: is_int($value) ? null : $value,
                position: $position
            );
            $entity->addItem($item);
            $this->entityManager->persist($item);
            $position++;
        }
    }

    /** @return SortedLinkedList<int> */
    private function loadIntegerList(SortedList $entity): SortedLinkedList
    {
        $list = SortedLinkedList::ofIntegers();

        foreach ($entity->getItems() as $item) {
            $list->add($item->getValueInt() ?? 0);
        }

        return $list;
    }

    /** @return SortedLinkedList<string> */
    private function loadStringList(SortedList $entity): SortedLinkedList
    {
        $list = SortedLinkedList::ofStrings();

        foreach ($entity->getItems() as $item) {
            $list->add($item->getValueString() ?? '');
        }

        return $list;
    }

}
