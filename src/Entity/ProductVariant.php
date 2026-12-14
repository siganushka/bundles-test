<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductVariantRepository;
use Doctrine\ORM\Mapping as ORM;
use Siganushka\OrderBundle\Model\LimitableInterface;
use Siganushka\OrderBundle\Model\OrderItemSubjectInterface;
use Siganushka\OrderBundle\Model\OrderItemSubjectSnapshot;
use Siganushka\OrderBundle\Model\QuantityLimit;
use Siganushka\OrderBundle\Model\StockableInterface;
use Siganushka\ProductBundle\Entity\AbstractProductVariant;

/**
 * @extends AbstractProductVariant<Product, ProductOptionValue>
 */
#[ORM\Entity(repositoryClass: ProductVariantRepository::class)]
class ProductVariant extends AbstractProductVariant implements OrderItemSubjectInterface, StockableInterface, LimitableInterface
{
    public function getSubjectIdentifier(): int|string
    {
        return $this->id ?? spl_object_id($this);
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

    public function getQuantityLimit(): ?QuantityLimit
    {
        $min = $this->product?->getMinLimit();
        $max = $this->product?->getMaxLimit();
        if (null === $min && null === $max) {
            return null;
        }

        return QuantityLimit::perGroup($this->product?->getId() ?? $this->getSubjectIdentifier(), $min, $max);
    }

    public function getMinQuantity(): ?int
    {
        return $this->getQuantityLimit()?->min;
    }

    public function getMaxQuantity(): ?int
    {
        return $this->getQuantityLimit()?->max;
    }
}
