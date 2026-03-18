<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Tests\Service;

use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ShipMonk\SortedLinkedList\Entity\SortedList;
use ShipMonk\SortedLinkedList\Exception\DuplicateListException;
use ShipMonk\SortedLinkedList\Exception\InvalidValueException;
use ShipMonk\SortedLinkedList\Exception\ListNotFoundException;
use ShipMonk\SortedLinkedList\Repository\SortedListRepositoryInterface;
use ShipMonk\SortedLinkedList\Service\SortedListService;
use ShipMonk\SortedLinkedList\SortedLinkedList;
use ShipMonk\SortedLinkedList\ValueType;

final class SortedListServiceTest extends TestCase
{

    private SortedListService $service;

    /** @var SortedListRepositoryInterface&MockObject */
    private SortedListRepositoryInterface $repository;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(SortedListRepositoryInterface::class);
        $this->service = new SortedListService($this->repository);
    }

    // === getAll ===

    public function testGetAllReturnsListSummaries(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());

        $this->repository->method('findAll')->willReturn([$entity]);

        $result = $this->service->getAll();

        self::assertCount(1, $result);
        self::assertSame('scores', $result[0]->jsonSerialize()['name']);
        self::assertSame('int', $result[0]->jsonSerialize()['valueType']);
        self::assertSame(0, $result[0]->jsonSerialize()['itemCount']);
    }

    public function testGetAllReturnsEmptyArray(): void
    {
        $this->repository->method('findAll')->willReturn([]);

        $result = $this->service->getAll();

        self::assertSame([], $result);
    }

    // === create ===

    public function testCreateReturnsListSummary(): void
    {
        $this->repository->method('exists')->with('scores')->willReturn(false);
        $this->repository->expects(self::once())->method('createEntity')->with('scores', ValueType::Integer);

        $result = $this->service->create('scores', ValueType::Integer);

        self::assertSame('scores', $result->jsonSerialize()['name']);
        self::assertSame('int', $result->jsonSerialize()['valueType']);
        self::assertSame(0, $result->jsonSerialize()['itemCount']);
    }

    public function testCreateThrowsDuplicateException(): void
    {
        $this->repository->method('exists')->with('scores')->willReturn(true);

        $this->expectException(DuplicateListException::class);
        $this->expectExceptionMessage("List 'scores' already exists.");

        $this->service->create('scores', ValueType::Integer);
    }

    // === getDetail ===

    public function testGetDetailReturnsListDetail(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $result = $this->service->getDetail('scores');
        $data = $result->jsonSerialize();

        self::assertSame('scores', $data['name']);
        self::assertSame('int', $data['valueType']);
        self::assertSame([1, 2, 3], $data['items']);
    }

    public function testGetDetailThrowsNotFoundForMissingEntity(): void
    {
        $this->repository->method('findByName')->with('missing')->willReturn(null);

        $this->expectException(ListNotFoundException::class);

        $this->service->getDetail('missing');
    }

    public function testGetDetailThrowsNotFoundForMissingList(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn(null);

        $this->expectException(ListNotFoundException::class);

        $this->service->getDetail('scores');
    }

    // === addItem ===

    public function testAddItemToIntegerList(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(3);

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);
        $this->repository->expects(self::once())->method('save');

        $result = $this->service->addItem('scores', 2);

        self::assertSame([1, 2, 3], $result);
    }

    public function testAddItemAcceptsIntegerString(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);
        $this->repository->expects(self::once())->method('save');

        $result = $this->service->addItem('scores', '42');

        self::assertSame([42], $result);
    }

    public function testAddItemRejectsFloatStringForIntList(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Value must be an integer.');

        $this->service->addItem('scores', '3.14');
    }

    public function testAddItemRejectsStringForIntList(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Value must be an integer.');

        $this->service->addItem('scores', 'hello');
    }

    public function testAddItemToStringList(): void
    {
        $entity = new SortedList(name: 'names', valueType: ValueType::String, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofStrings();
        $list->add('apple');
        $list->add('cherry');

        $this->repository->method('findByName')->with('names')->willReturn($entity);
        $this->repository->method('load')->with('names')->willReturn($list);
        $this->repository->expects(self::once())->method('save');

        $result = $this->service->addItem('names', 'banana');

        self::assertSame(['apple', 'banana', 'cherry'], $result);
    }

    public function testAddItemRejectsIntForStringList(): void
    {
        $entity = new SortedList(name: 'names', valueType: ValueType::String, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofStrings();

        $this->repository->method('findByName')->with('names')->willReturn($entity);
        $this->repository->method('load')->with('names')->willReturn($list);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Value must be a string.');

        $this->service->addItem('names', 42);
    }

    public function testAddItemRejectsIntegerOutOfRange(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Integer value must be between -2147483648 and 2147483647.');

        $this->service->addItem('scores', 65_546_457_658_568);
    }

    public function testAddItemRejectsNegativeIntegerOutOfRange(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Integer value must be between -2147483648 and 2147483647.');

        $this->service->addItem('scores', -3_000_000_000);
    }

    public function testAddItemThrowsNotFoundForMissingList(): void
    {
        $this->repository->method('findByName')->with('missing')->willReturn(null);

        $this->expectException(ListNotFoundException::class);

        $this->service->addItem('missing', 1);
    }

    // === removeItem ===

    public function testRemoveItemReturnsRemainingItems(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);
        $this->repository->expects(self::once())->method('save');

        $result = $this->service->removeItem('scores', '2');

        self::assertSame([1, 3], $result);
    }

    public function testRemoveItemReturnsNullForMissingValue(): void
    {
        $entity = new SortedList(name: 'scores', valueType: ValueType::Integer, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);

        $this->repository->method('findByName')->with('scores')->willReturn($entity);
        $this->repository->method('load')->with('scores')->willReturn($list);

        $result = $this->service->removeItem('scores', '99');

        self::assertNull($result);
    }

    public function testRemoveItemFromStringList(): void
    {
        $entity = new SortedList(name: 'names', valueType: ValueType::String, createdAt: new DateTimeImmutable());
        $list = SortedLinkedList::ofStrings();
        $list->add('apple');
        $list->add('banana');

        $this->repository->method('findByName')->with('names')->willReturn($entity);
        $this->repository->method('load')->with('names')->willReturn($list);
        $this->repository->expects(self::once())->method('save');

        $result = $this->service->removeItem('names', 'apple');

        self::assertSame(['banana'], $result);
    }

    // === delete ===

    public function testDeleteSucceeds(): void
    {
        $this->repository->method('exists')->with('scores')->willReturn(true);
        $this->repository->expects(self::once())->method('delete')->with('scores');

        $this->service->delete('scores');
    }

    public function testDeleteThrowsNotFound(): void
    {
        $this->repository->method('exists')->with('missing')->willReturn(false);

        $this->expectException(ListNotFoundException::class);
        $this->expectExceptionMessage("List 'missing' not found.");

        $this->service->delete('missing');
    }

}
