<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Exception;

use LogicException;

final class EmptyListException extends LogicException
{

    public static function create(string $method): self
    {
        return new self("Cannot call {$method}() on an empty list.");
    }

}
