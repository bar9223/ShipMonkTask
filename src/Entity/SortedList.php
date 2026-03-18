<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ShipMonk\SortedLinkedList\ValueType;

#[ORM\Entity]
#[ORM\Table(name: 'sorted_list')]
final class SortedList
{

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    /** @var Collection<int, SortedListItem> */
    #[ORM\OneToMany(
        targetEntity: SortedListItem::class,
        mappedBy: 'list',
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $items;

    public function __construct(
        #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
        private readonly string $name,
        #[ORM\Column(type: Types::STRING, length: 6, enumType: ValueType::class)]
        private readonly ValueType $valueType,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private readonly DateTimeImmutable $createdAt
    )
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValueType(): ValueType
    {
        return $this->valueType;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, SortedListItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(SortedListItem $item): void
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
        }
    }

    public function clearItems(): void
    {
        $this->items->clear();
    }

}
