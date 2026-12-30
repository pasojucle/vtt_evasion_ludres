<?php

declare(strict_types=1);

namespace App\Service\Filter;

use App\Core\Contract\Filter\AdvancedFilterFlields;
use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Filter\FilterFieldConfig;
use App\Dto\Filter\ContentWidgetFilter;
use App\Entity\Content;
use App\Entity\Enum\ContentWidgetType;
use App\Form\HiddenEntityType;
use App\Form\HiddenEnumType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class ContentWidgetFilterConfig implements FilterConfigInterface
{
    public function getRouteName(): string
    {
        return 'admin_content_widget_filter';
    }

    public function supports(string $route): bool
    {
        return $route === $this->getRouteName();
    }

    public function getEventSubscriber(): ?EventSubscriberInterface
    {
        return null;
    }
    
    public function isPaginated(): bool
    {
        return true;
    }

    public function getFields(): array
    {
        return [
            new FilterFieldConfig(
                name: 'content',
                type: EntityType::class,
                options: [
                    'class' => Content::class
                ],
            ),
            new FilterFieldConfig(
                name: 'type',
                type: EnumType::class,
                options: [
                    'class' => ContentWidgetType::class
                ],
            ),
        ];
    }

    public function getAdvancedFields(): array
    {
        $period = AdvancedFilterFlields::createPeriodRangeChip();

        return [
            new FilterFieldConfig(
                name: 'title',
                type: TextType::class,
                options: [
                    'label' => 'Titre',
                    'required' => false,
                ],
            ),
            new FilterFieldConfig(
                name: 'disabled',
                type: CheckboxType::class,
                options: [
                    'label' => 'Afficher les éléments inactifs',
                    'required' => false,
                    'block_prefix' => 'switch',
                    'row_attr' => ['class' => 'not-last:border-border not-last:border-b not-last:pb-4 flex gap-2 flex-row'],
                ],
                computedChip: true,
            ),
            AdvancedFilterFlields::createDateField('startAt', 'Date de début', $period),
            AdvancedFilterFlields::createDateField('endAt', 'Date de fin', $period),
            AdvancedFilterFlields::createItemsPerPageField(),
        ];
    }

    public function getDataClass(): ?string
    {
        return ContentWidgetFilter::class;
    }
}
