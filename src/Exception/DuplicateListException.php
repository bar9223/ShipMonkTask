<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Exception;

use RuntimeException;

final class DuplicateListException extends RuntimeException
{

    public static function create(string $name): self
    {
        return new self("List '{$name}' already exists.");
    }

}
