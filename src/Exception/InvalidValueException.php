<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Exception;

use InvalidArgumentException;

final class InvalidValueException extends InvalidArgumentException
{

    public static function notInteger(): self
    {
        return new self('Value must be an integer.');
    }

    public static function notString(): self
    {
        return new self('Value must be a string.');
    }

    public static function integerOutOfRange(): self
    {
        return new self('Integer value must be between -2147483648 and 2147483647.');
    }

}
