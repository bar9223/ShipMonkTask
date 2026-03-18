<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList;

/**
 * @template T of int|string
 * @internal
 */
final class Node
{

    /** @var self<T>|null */
    public ?self $next;

    /**
     * @param T $value
     * @param self<T>|null $next
     */
    public function __construct(public readonly int|string $value, ?self $next = null)
    {
        $this->next = $next;
    }

}
