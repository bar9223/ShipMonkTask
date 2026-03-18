<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList;

use Iterator;

/**
 * Walks the node chain without materializing an array.
 *
 * @template T of int|string
 * @implements Iterator<int, T>
 * @internal
 */
final class NodeIterator implements Iterator
{

    /** @var Node<T>|null */
    private ?Node $current;

    private int $index = 0;

    /** @param Node<T>|null $head */
    public function __construct(private readonly ?Node $head)
    {
        $this->current = $head;
    }

    /** @return T */
    public function current(): int|string
    {
        assert($this->current !== null);

        return $this->current->value;
    }

    public function key(): int
    {
        return $this->index;
    }

    public function next(): void
    {
        assert($this->current !== null);
        $this->current = $this->current->next;
        $this->index++;
    }

    public function rewind(): void
    {
        $this->current = $this->head;
        $this->index = 0;
    }

    public function valid(): bool
    {
        return $this->current !== null;
    }

}
