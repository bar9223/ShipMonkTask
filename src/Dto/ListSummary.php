<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Dto;

use JsonSerializable;

final readonly class ListSummary implements JsonSerializable
{

    public function __construct(
        private string $name,
        private string $valueType,
        private int $itemCount
    )
    {
    }

    /** @return array{itemCount: int, name: string, valueType: string} */
    public function jsonSerialize(): array
    {
        return [
            'itemCount' => $this->itemCount,
            'name' => $this->name,
            'valueType' => $this->valueType,
        ];
    }

}
