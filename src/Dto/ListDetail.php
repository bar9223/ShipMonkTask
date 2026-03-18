<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Dto;

use JsonSerializable;

final readonly class ListDetail implements JsonSerializable
{

    /** @param list<int|string> $items */
    public function __construct(
        private string $name,
        private string $valueType,
        private array $items
    )
    {
    }

    /** @return array{items: list<int|string>, name: string, valueType: string} */
    public function jsonSerialize(): array
    {
        return [
            'items' => $this->items,
            'name' => $this->name,
            'valueType' => $this->valueType,
        ];
    }

}
