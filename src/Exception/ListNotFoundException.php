<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Exception;

use RuntimeException;

final class ListNotFoundException extends RuntimeException
{

    public static function create(string $name): self
    {
        return new self("List '{$name}' not found.");
    }

}
