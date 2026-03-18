<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'sorted_list_item')]
#[ORM\Index(columns: ['list_id', 'position'], name: 'idx_list_position')]
final class SortedListItem
{

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: SortedList::class, inversedBy: 'items')]
        #[ORM\JoinColumn(name: 'list_id', nullable: false, onDelete: 'CASCADE')]
        private readonly SortedList $list,
        #[ORM\Column(type: Types::INTEGER, nullable: true)]
        private readonly ?int $valueInt,
        #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
        private readonly ?string $valueString,
        #[ORM\Column(type: Types::INTEGER)]
        private readonly int $position
    )
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getList(): SortedList
    {
        return $this->list;
    }

    public function getValueInt(): ?int
    {
        return $this->valueInt;
    }

    public function getValueString(): ?string
    {
        return $this->valueString;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getValue(): int|string
    {
        return $this->valueInt ?? $this->valueString ?? '';
    }

}
