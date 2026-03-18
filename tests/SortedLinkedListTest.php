<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Tests;

use PHPUnit\Framework\TestCase;
use ShipMonk\SortedLinkedList\Exception\EmptyListException;
use ShipMonk\SortedLinkedList\Exception\TypeMismatchException;
use ShipMonk\SortedLinkedList\SortedLinkedList;
use ShipMonk\SortedLinkedList\ValueType;
use function array_key_first;
use function array_key_last;
use function iterator_to_array;
use function range;
use function shuffle;
use function str_starts_with;

final class SortedLinkedListTest extends TestCase
{

    // === Factory Tests ===

    public function testOfIntegersCreatesEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();

        self::assertTrue($list->isEmpty());
        self::assertSame(0, $list->count());
        self::assertSame([], $list->toArray());
    }

    public function testOfStringsCreatesEmptyList(): void
    {
        $list = SortedLinkedList::ofStrings();

        self::assertTrue($list->isEmpty());
        self::assertSame(0, $list->count());
        self::assertSame([], $list->toArray());
    }

    // === Add / Sorting Tests (Integers) ===

    public function testAddSingleInteger(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(42);

        self::assertSame([42], $list->toArray());
        self::assertSame(1, $list->count());
    }

    public function testAddMaintainsSortedOrderForIntegers(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        self::assertSame([1, 2, 3], $list->toArray());
    }

    public function testAddDuplicateIntegers(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(1);
        $list->add(2);
        $list->add(1);

        self::assertSame([1, 1, 1, 2, 2], $list->toArray());
    }

    public function testAddNegativeIntegers(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(0);
        $list->add(-5);
        $list->add(3);
        $list->add(-10);

        self::assertSame([-10, -5, 0, 3], $list->toArray());
    }

    public function testAddIntegersInDescendingOrder(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(5);
        $list->add(4);
        $list->add(3);
        $list->add(2);
        $list->add(1);

        self::assertSame([1, 2, 3, 4, 5], $list->toArray());
    }

    public function testAddIntegersInAscendingOrder(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);
        $list->add(4);
        $list->add(5);

        self::assertSame([1, 2, 3, 4, 5], $list->toArray());
    }

    // === Add / Sorting Tests (Strings) ===

    public function testAddSingleString(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('hello');

        self::assertSame(['hello'], $list->toArray());
    }

    public function testAddMaintainsSortedOrderForStrings(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('banana');
        $list->add('apple');
        $list->add('cherry');

        self::assertSame(['apple', 'banana', 'cherry'], $list->toArray());
    }

    public function testAddDuplicateStrings(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('a');
        $list->add('b');
        $list->add('a');

        self::assertSame(['a', 'a', 'b'], $list->toArray());
    }

    public function testAddEmptyString(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('');
        $list->add('a');

        self::assertSame(['', 'a'], $list->toArray());
    }

    // === Type Safety Tests ===

    public function testIntegerListRejectsString(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage('Expected value of type int, got string.');

        /** @phpstan-ignore argument.type */
        $list->add('hello');
    }

    public function testStringListRejectsInteger(): void
    {
        $list = SortedLinkedList::ofStrings();

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage('Expected value of type string, got int.');

        /** @phpstan-ignore argument.type */
        $list->add(42);
    }

    public function testRemoveWithWrongTypeThrowsException(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $this->expectException(TypeMismatchException::class);

        /** @phpstan-ignore argument.type */
        $list->remove('nope');
    }

    public function testContainsWithWrongTypeThrowsException(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $this->expectException(TypeMismatchException::class);

        /** @phpstan-ignore argument.type */
        $list->contains('nope');
    }

    // === Remove Tests ===

    public function testRemoveExistingValue(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertTrue($list->remove(2));
        self::assertSame([1, 3], $list->toArray());
    }

    public function testRemoveHeadValue(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertTrue($list->remove(1));
        self::assertSame([2, 3], $list->toArray());
    }

    public function testRemoveTailValue(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertTrue($list->remove(3));
        self::assertSame([1, 2], $list->toArray());
    }

    public function testRemoveNonExistentReturnsFalse(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        self::assertFalse($list->remove(99));
        self::assertSame([1, 2], $list->toArray());
    }

    public function testRemoveFromEmptyListReturnsFalse(): void
    {
        $list = SortedLinkedList::ofIntegers();

        self::assertFalse($list->remove(1));
    }

    public function testRemoveOnlyFirstDuplicate(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(1);
        $list->add(2);

        self::assertTrue($list->remove(1));
        self::assertSame([1, 2], $list->toArray());
    }

    public function testRemoveLastRemainingElement(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);

        self::assertTrue($list->remove(1));
        self::assertTrue($list->isEmpty());
        self::assertSame(0, $list->count());
    }

    // === Contains Tests ===

    public function testContainsFindsExistingValue(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertTrue($list->contains(2));
    }

    public function testContainsReturnsFalseForMissing(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        self::assertFalse($list->contains(99));
    }

    public function testContainsOnEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();

        self::assertFalse($list->contains(1));
    }

    // === First / Last Tests ===

    public function testFirstReturnsSmallestElement(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        self::assertSame(1, $list->first());
    }

    public function testLastReturnsLargestElement(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        self::assertSame(3, $list->last());
    }

    public function testFirstOnEmptyListThrowsException(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $this->expectException(EmptyListException::class);
        $this->expectExceptionMessage('Cannot call first() on an empty list.');

        $list->first();
    }

    public function testLastOnEmptyListThrowsException(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $this->expectException(EmptyListException::class);
        $this->expectExceptionMessage('Cannot call last() on an empty list.');

        $list->last();
    }

    public function testFirstAndLastOnSingleElement(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(42);

        self::assertSame(42, $list->first());
        self::assertSame(42, $list->last());
    }

    // === Clear Tests ===

    public function testClearEmptiesList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        $list->clear();

        self::assertTrue($list->isEmpty());
        self::assertSame(0, $list->count());
        self::assertSame([], $list->toArray());
    }

    public function testClearOnAlreadyEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->clear();

        self::assertTrue($list->isEmpty());
    }

    // === Count Tests ===

    public function testCountReflectsAdditions(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);
        $list->add(4);
        $list->add(5);

        self::assertSame(5, $list->count());
    }

    public function testCountReflectsRemovals(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);
        $list->remove(2);

        self::assertSame(2, $list->count());
    }

    public function testCountWithPhpCountFunction(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertCount(3, $list);
    }

    // === Iterator Tests ===

    public function testForeachIteratesInSortedOrder(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        $values = [];
        $keys = [];

        foreach ($list as $key => $value) {
            $keys[] = $key;
            $values[] = $value;
        }

        self::assertSame([0, 1, 2], $keys);
        self::assertSame([1, 2, 3], $values);
    }

    public function testForeachOnEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $count = 0;

        foreach ($list as $value) {
            $count = $value; // will never execute
        }

        self::assertSame(0, $count);
    }

    // === Filter Tests ===

    public function testFilterReturnsNewList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $filtered = $list->filter(static fn (int $v): bool => $v > 0);

        self::assertNotSame($list, $filtered);
    }

    public function testFilterWithMatchingPredicate(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);
        $list->add(4);
        $list->add(5);

        $filtered = $list->filter(static fn (int $v): bool => $v > 2);

        self::assertSame([3, 4, 5], $filtered->toArray());
    }

    public function testFilterWithNoMatches(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $filtered = $list->filter(static fn (int $v): bool => $v > 100);

        self::assertTrue($filtered->isEmpty());
    }

    public function testFilterPreservesTypeConstraint(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $filtered = $list->filter(static fn (int $v): bool => $v > 0);

        $this->expectException(TypeMismatchException::class);

        /** @phpstan-ignore argument.type */
        $filtered->add('string');
    }

    public function testFilterDoesNotMutateOriginal(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        $list->filter(static fn (int $v): bool => $v > 2);

        self::assertSame([1, 2, 3], $list->toArray());
    }

    public function testFilterStrings(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('apple');
        $list->add('banana');
        $list->add('avocado');
        $list->add('cherry');

        $filtered = $list->filter(static fn (string $v): bool => str_starts_with($v, 'a'));

        self::assertSame(['apple', 'avocado'], $filtered->toArray());
    }

    // === Merge Tests ===

    public function testMergeInterleavesCorrectly(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listA->add(1);
        $listA->add(3);
        $listA->add(5);

        $listB = SortedLinkedList::ofIntegers();
        $listB->add(2);
        $listB->add(4);
        $listB->add(6);

        $listA->merge($listB);

        self::assertSame([1, 2, 3, 4, 5, 6], $listA->toArray());
    }

    public function testMergeWithEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $empty = SortedLinkedList::ofIntegers();
        $list->merge($empty);

        self::assertSame([1, 2], $list->toArray());
    }

    public function testMergeIntoEmptyList(): void
    {
        $empty = SortedLinkedList::ofIntegers();

        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $empty->merge($list);

        self::assertSame([1, 2], $empty->toArray());
    }

    public function testMergeWithDuplicates(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listA->add(1);
        $listA->add(2);

        $listB = SortedLinkedList::ofIntegers();
        $listB->add(2);
        $listB->add(3);

        $listA->merge($listB);

        self::assertSame([1, 2, 2, 3], $listA->toArray());
    }

    public function testMergeDoesNotMutateSource(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listA->add(1);

        $listB = SortedLinkedList::ofIntegers();
        $listB->add(2);

        $listA->merge($listB);

        self::assertSame([2], $listB->toArray());
    }

    // === Edge Cases ===

    public function testLargeListMaintainsSortedOrder(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $values = range(1, 1000);
        shuffle($values);

        foreach ($values as $value) {
            $list->add($value);
        }

        self::assertSame(range(1, 1000), $list->toArray());
        self::assertSame(1000, $list->count());
    }

    public function testToArrayReturnsListType(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(3);
        $list->add(1);
        $list->add(2);

        $array = $list->toArray();

        self::assertSame([1, 2, 3], $array);
        self::assertSame(0, array_key_first($array));
        self::assertSame(2, array_key_last($array));
    }

    public function testStringLexicographicOrdering(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('B');
        $list->add('a');
        $list->add('A');
        $list->add('b');

        // PHP string comparison is case-sensitive: uppercase < lowercase
        self::assertSame(['A', 'B', 'a', 'b'], $list->toArray());
    }

    // === getType() Tests ===

    public function testGetTypeReturnsIntegerForIntList(): void
    {
        $list = SortedLinkedList::ofIntegers();

        self::assertSame(ValueType::Integer, $list->getType());
    }

    public function testGetTypeReturnsStringForStringList(): void
    {
        $list = SortedLinkedList::ofStrings();

        self::assertSame(ValueType::String, $list->getType());
    }

    // === Clone Tests ===

    public function testCloneCreatesIndependentCopy(): void
    {
        $original = SortedLinkedList::ofIntegers();
        $original->add(1);
        $original->add(2);
        $original->add(3);

        $clone = clone $original;

        $clone->add(4);
        $clone->remove(1);

        self::assertSame([1, 2, 3], $original->toArray());
        self::assertSame([2, 3, 4], $clone->toArray());
    }

    public function testCloneOfEmptyList(): void
    {
        $original = SortedLinkedList::ofIntegers();
        $clone = clone $original;

        $clone->add(1);

        self::assertTrue($original->isEmpty());
        self::assertSame([1], $clone->toArray());
    }

    public function testClonePreservesType(): void
    {
        $original = SortedLinkedList::ofStrings();
        $clone = clone $original;

        self::assertSame(ValueType::String, $clone->getType());

        $this->expectException(TypeMismatchException::class);

        /** @phpstan-ignore argument.type */
        $clone->add(42);
    }

    // === Additional Merge Tests ===

    public function testMergeStrings(): void
    {
        $listA = SortedLinkedList::ofStrings();
        $listA->add('apple');
        $listA->add('cherry');

        $listB = SortedLinkedList::ofStrings();
        $listB->add('banana');
        $listB->add('date');

        $listA->merge($listB);

        self::assertSame(['apple', 'banana', 'cherry', 'date'], $listA->toArray());
    }

    public function testMergeWhereOtherHasSmallerHead(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listA->add(5);
        $listA->add(10);

        $listB = SortedLinkedList::ofIntegers();
        $listB->add(1);
        $listB->add(7);

        $listA->merge($listB);

        self::assertSame([1, 5, 7, 10], $listA->toArray());
        self::assertSame(4, $listA->count());
    }

    public function testMergeBothEmpty(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listB = SortedLinkedList::ofIntegers();

        $listA->merge($listB);

        self::assertTrue($listA->isEmpty());
    }

    public function testMergeCountIsCorrect(): void
    {
        $listA = SortedLinkedList::ofIntegers();
        $listA->add(1);
        $listA->add(3);

        $listB = SortedLinkedList::ofIntegers();
        $listB->add(2);
        $listB->add(4);
        $listB->add(5);

        $listA->merge($listB);

        self::assertSame(5, $listA->count());
    }

    // === Additional Filter Tests ===

    public function testFilterOnEmptyList(): void
    {
        $list = SortedLinkedList::ofIntegers();

        $filtered = $list->filter(static fn (int $v): bool => $v > 0);

        self::assertTrue($filtered->isEmpty());
    }

    // === Additional Iterator Tests ===

    public function testIteratorIsRewindable(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);

        $first = iterator_to_array($list, false);
        $second = iterator_to_array($list, false);

        self::assertSame($first, $second);
    }

    // === Additional Remove Tests ===

    public function testRemoveString(): void
    {
        $list = SortedLinkedList::ofStrings();
        $list->add('apple');
        $list->add('banana');
        $list->add('cherry');

        self::assertTrue($list->remove('banana'));
        self::assertSame(['apple', 'cherry'], $list->toArray());
    }

    public function testRemoveAllElements(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        $list->remove(2);
        $list->remove(1);
        $list->remove(3);

        self::assertTrue($list->isEmpty());
        self::assertSame(0, $list->count());
    }

    public function testRemoveValueGreaterThanAll(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->add(3);

        self::assertFalse($list->remove(100));
    }

    public function testRemoveValueBetweenExisting(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(3);
        $list->add(5);

        self::assertFalse($list->remove(2));
        self::assertSame([1, 3, 5], $list->toArray());
    }

    // === Boundary / Edge Cases ===

    public function testContainsEarlyExitOnSortedList(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(10);
        $list->add(20);
        $list->add(30);

        // Value 5 is smaller than head (10), should return false immediately
        self::assertFalse($list->contains(5));
    }

    public function testAddAfterClear(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(1);
        $list->add(2);
        $list->clear();

        $list->add(3);

        self::assertSame([3], $list->toArray());
        self::assertSame(1, $list->count());
    }

    public function testIntegerBoundaryValues(): void
    {
        $list = SortedLinkedList::ofIntegers();
        $list->add(PHP_INT_MAX);
        $list->add(PHP_INT_MIN);
        $list->add(0);

        self::assertSame([PHP_INT_MIN, 0, PHP_INT_MAX], $list->toArray());
    }

}
