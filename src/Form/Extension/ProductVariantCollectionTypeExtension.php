<?php

declare(strict_types=1);

namespace App\Form\Extension;

use Siganushka\ProductBundle\Form\Type\ProductVariantCollectionType;
use Siganushka\ProductBundle\Model\ProductVariantChoiceGenerator;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\StimulusBundle\Helper\StimulusHelper;

class ProductVariantCollectionTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly StimulusHelper $stimulusHelper,
        private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
            if (!\is_array($data = $event->getData())) {
                return;
            }

            $parent = $event->getForm()->getParent();
            if (!$parent?->has('options') || !is_iterable($optionData = $parent->get('options')->getData())) {
                return;
            }

            // 提交的每一行都带有组合名称，按名称认领，避免新增选项值后按索引整体错位。
            $indexes = [];
            foreach (ProductVariantChoiceGenerator::generate($optionData) as $index => $choice) {
                if (null !== $choice->name) {
                    $indexes[$choice->name][] = $index;
                }
            }

            $matched = [];
            $unmatched = [];
            $hasName = false;
            foreach ($data as $value) {
                if (!\is_array($value)) {
                    continue;
                }

                $name = $value['name'] ?? null;
                unset($value['name']);

                if (\is_string($name)) {
                    $hasName = true;

                    if (!empty($indexes[$name])) {
                        $matched[array_shift($indexes[$name])] = $value;

                        continue;
                    }
                }

                $unmatched[] = $value;
            }

            if (!$hasName) {
                return;
            }

            // 名称为空的组合（无选项商品）或名称全部无法认领时，回退到原有的按索引提交。
            $event->setData($matched ?: $unmatched);
        });
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $url = $this->urlGenerator->generate('app_product_choices');

        $attributes = $this->stimulusHelper->createStimulusAttributes();
        $attributes->addController('product-variants', compact('url'));
        $attributes->addAction('product-variants', 'optionsChanged', 'product-options:changed@document');

        $view->vars['attr'] += $attributes->toArray();
    }

    public static function getExtendedTypes(): iterable
    {
        return [
            ProductVariantCollectionType::class,
        ];
    }
}
