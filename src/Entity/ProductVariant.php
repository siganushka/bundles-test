<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductVariantRepository;
use Doctrine\ORM\Mapping as ORM;
use Siganushka\OrderBundle\Model\OrderItemSubjectInterface;
use Siganushka\OrderBundle\Model\OrderItemSubjectSnapshot;
use Siganushka\OrderBundle\Model\QuantityGroupableInterface;
use Siganushka\OrderBundle\Model\QuantityLimitableInterface;
use Siganushka\OrderBundle\Model\StockableInterface;
use Siganushka\ProductBundle\Entity\AbstractProductVariant;

/**
 * @extends AbstractProductVariant<Product, ProductOptionValue>
 */
#[ORM\Entity(repositoryClass: ProductVariantRepository::class)]
class ProductVariant extends AbstractProductVariant implements OrderItemSubjectInterface, QuantityGroupableInterface, StockableInterface, QuantityLimitableInterface
{
    public function getSubjectIdentifier(): int|string
    {
        return $this->id ?? spl_object_id($this);
    }

    public function getQuantityGroupKey(): int|string|null
    {
        return $this->product?->getId();
    }

    public function getSubjectSnapshot(int $quantity): OrderItemSubjectSnapshot
    {
        $fn = static fn ($_, ProductOptionValue $item) => null !== $item->getImg();
        $img = $this->optionValues->findFirst($fn)?->getImg() ?? $this->product?->getImg();

        return new OrderItemSubjectSnapshot(
            title: $this->product?->getName(),
            subtitle: $this->name,
            price: $this->price,
            img: $img?->getUrl(),
        );
    }

    public function availableStock(): ?int
    {
        return $this->stock;
    }

    public function decrementStock(int $quantity): void
    {
        \is_int($this->stock) && $this->stock -= $quantity;
    }

    public function incrementStock(int $quantity): void
    {
        \is_int($this->stock) && $this->stock += $quantity;
    }

    public function getMinQuantityLimit(): ?int
    {
        return $this->product?->getMinLimit();
    }

    public function getMaxQuantityLimit(): ?int
    {
        return $this->product?->getMaxLimit();
    }
}
