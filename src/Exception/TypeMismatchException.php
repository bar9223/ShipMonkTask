<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Exception;

use InvalidArgumentException;
use ShipMonk\SortedLinkedList\ValueType;
use function get_debug_type;

final class TypeMismatchException extends InvalidArgumentException
{

    public static function create(ValueType $expectedType, int|string $actualValue): self
    {
        $actualType = get_debug_type($actualValue);

        return new self("Expected value of type {$expectedType->value}, got {$actualType}.");
    }

}
