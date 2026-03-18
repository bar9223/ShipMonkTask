<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList;

use Countable;
use IteratorAggregate;
use ShipMonk\SortedLinkedList\Exception\EmptyListException;
use ShipMonk\SortedLinkedList\Exception\TypeMismatchException;
use function is_int;
use function is_string;
use function max;

/**
 * A linked list that maintains values in ascending sorted order.
 * Holds exclusively int or string values, but never both in the same instance.
 *
 * @template T of int|string
 * @implements IteratorAggregate<int, T>
 */
final class SortedLinkedList implements IteratorAggregate, Countable
{

    /** @var Node<T>|null */
    private ?Node $head = null;

    /** @var int<0, max> */
    private int $count = 0;

    private function __construct(private readonly ValueType $type)
    {
    }

    /**
     * Creates a new sorted linked list that accepts only integer values.
     *
     * @return self<int>
     */
    public static function ofIntegers(): self
    {
        /** @var self<int> */
        return new self(ValueType::Integer);
    }

    /**
     * Creates a new sorted linked list that accepts only string values.
     *
     * @return self<string>
     */
    public static function ofStrings(): self
    {
        /** @var self<string> */
        return new self(ValueType::String);
    }

    public function getType(): ValueType
    {
        return $this->type;
    }

    /**
     * Inserts a value into the list, maintaining ascending sorted order.
     * Duplicate values are allowed and placed after existing equal values.
     *
     * @param T $value
     */
    public function add(int|string $value): void
    {
        $this->assertType($value);

        $newNode = new Node($value);

        if (
            $this->head === null
            || $value < $this->head->value // @phpstan-ignore shipmonk.comparingNonComparableTypes (runtime type check guarantees same type)
        ) {
            $newNode->next = $this->head;
            $this->head = $newNode;
            $this->count++;

            return;
        }

        $current = $this->head;

        while (
            $current->next !== null
            && $current->next->value <= $value // @phpstan-ignore shipmonk.comparingNonComparableTypes
        ) {
            $current = $current->next;
        }

        $newNode->next = $current->next;
        $current->next = $newNode;
        $this->count++;
    }

    /**
     * Removes the first occurrence of the given value.
     *
     * @param T $value
     * @return bool Whether the value was found and removed
     */
    public function remove(int|string $value): bool
    {
        $this->assertType($value);

        if ($this->head === null) {
            return false;
        }

        if ($this->head->value === $value) {
            $this->head = $this->head->next;
            $this->decrementCount();

            return true;
        }

        return $this->removeAfterHead($value);
    }

    /**
     * Checks whether the list contains the given value.
     *
     * @param T $value
     */
    public function contains(int|string $value): bool
    {
        $this->assertType($value);

        $current = $this->head;

        while ($current !== null) {
            if ($current->value === $value) {
                return true;
            }

            if ($current->value > $value) { // @phpstan-ignore shipmonk.comparingNonComparableTypes
                return false;
            }

            $current = $current->next;
        }

        return false;
    }

    /**
     * Returns the smallest (first) element in the list.
     *
     * @return T
     */
    public function first(): int|string
    {
        if ($this->head === null) {
            throw EmptyListException::create('first');
        }

        return $this->head->value;
    }

    /**
     * Returns the largest (last) element in the list.
     *
     * @return T
     */
    public function last(): int|string
    {
        if ($this->head === null) {
            throw EmptyListException::create('last');
        }

        $current = $this->head;

        while ($current->next !== null) {
            $current = $current->next;
        }

        return $current->value;
    }

    public function isEmpty(): bool
    {
        return $this->head === null;
    }

    public function clear(): void
    {
        $this->head = null;
        $this->count = 0;
    }

    public function count(): int
    {
        return $this->count;
    }

    /**
     * Returns all values as a zero-indexed array in sorted order.
     *
     * @return list<T>
     */
    public function toArray(): array
    {
        $result = [];
        $current = $this->head;

        while ($current !== null) {
            $result[] = $current->value;
            $current = $current->next;
        }

        return $result;
    }

    /**
     * Returns a new SortedLinkedList containing only values matching the predicate.
     *
     * @param callable(T): bool $predicate
     * @return self<T>
     */
    public function filter(callable $predicate): self
    {
        /** @var self<T> $filtered */
        $filtered = new self($this->type);
        $current = $this->head;

        /** @var Node<T>|null $tail */
        $tail = null;

        while ($current !== null) {
            if ($predicate($current->value)) {
                $newNode = new Node($current->value);

                if ($filtered->head === null) {
                    $filtered->head = $newNode;
                } else {
                    assert($tail !== null);
                    $tail->next = $newNode;
                }

                $tail = $newNode;
                $filtered->count++;
            }

            $current = $current->next;
        }

        return $filtered;
    }

    /**
     * Merges all values from another sorted list into this list in O(n+m) time.
     * The other list is not modified.
     *
     * @param self<T> $other
     */
    public function merge(self $other): void
    {
        if ($other->head === null) {
            return;
        }

        if ($this->head === null) {
            $this->copyNodesFrom($other);

            return;
        }

        $this->mergeSortedChains($other);
    }

    /** @return NodeIterator<T> */
    public function getIterator(): NodeIterator
    {
        return new NodeIterator($this->head);
    }

    public function __clone(): void
    {
        if ($this->head === null) {
            return;
        }

        $original = $this->head;
        $this->head = new Node($original->value);
        $current = $this->head;
        $original = $original->next;

        while ($original !== null) {
            $current->next = new Node($original->value);
            $current = $current->next;
            $original = $original->next;
        }
    }

    /** @param T $value */
    private function assertType(int|string $value): void
    {
        if ($this->type === ValueType::Integer && !is_int($value)) {
            throw TypeMismatchException::create($this->type, $value);
        }

        if ($this->type === ValueType::String && !is_string($value)) {
            throw TypeMismatchException::create($this->type, $value);
        }
    }

    private function decrementCount(): void
    {
        $newCount = max(0, $this->count - 1);
        /** @var int<0, max> $newCount */
        $this->count = $newCount;
    }

    /**
     * Walks the list past the head node to find and remove the target value.
     *
     * @param T $value
     */
    private function removeAfterHead(int|string $value): bool
    {
        assert($this->head !== null);

        $current = $this->head;

        while ($current->next !== null) {
            if ($current->next->value === $value) {
                $current->next = $current->next->next;
                $this->decrementCount();

                return true;
            }

            if ($current->next->value > $value) { // @phpstan-ignore shipmonk.comparingNonComparableTypes
                return false;
            }

            $current = $current->next;
        }

        return false;
    }

    /** @param self<T> $other */
    private function copyNodesFrom(self $other): void
    {
        $current = $other->head;

        /** @var Node<T>|null $tail */
        $tail = null;

        while ($current !== null) {
            $newNode = new Node($current->value);

            if ($this->head === null) {
                $this->head = $newNode;
            } else {
                assert($tail !== null);
                $tail->next = $newNode;
            }

            $tail = $newNode;
            $this->count++;
            $current = $current->next;
        }
    }

    /** @param self<T> $other */
    private function mergeSortedChains(self $other): void
    {
        assert($this->head !== null && $other->head !== null);

        $a = $this->head;
        $b = $other->head;

        if ($b->value < $a->value) { // @phpstan-ignore shipmonk.comparingNonComparableTypes
            $this->head = new Node($b->value);
            $b = $b->next;
        } else {
            $this->head = $a;
            $a = $a->next;
        }

        $this->interleaveNodes($this->head, $a, $b);
        $this->count += $other->count;
    }

    /**
     * Interleaves remaining nodes from two sorted chains after the initial head selection.
     *
     * @param Node<T> $tail Last node in the merged chain so far
     * @param Node<T>|null $a Remaining nodes from this list (reused in place)
     * @param Node<T>|null $b Remaining nodes from other list (copied)
     */
    private function interleaveNodes(Node $tail, ?Node $a, ?Node $b): void
    {
        while ($a !== null && $b !== null) {
            if ($a->value <= $b->value) { // @phpstan-ignore shipmonk.comparingNonComparableTypes
                $tail->next = $a;
                $tail = $a;
                $a = $a->next;
            } else {
                $newNode = new Node($b->value);
                $tail->next = $newNode;
                $tail = $newNode;
                $b = $b->next;
            }
        }

        if ($a !== null) {
            $tail->next = $a;

            return;
        }

        while ($b !== null) {
            $newNode = new Node($b->value);
            $tail->next = $newNode;
            $tail = $newNode;
            $b = $b->next;
        }
    }

}
