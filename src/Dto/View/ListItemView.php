<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\ListActionViewInterface;

readonly class ListItemView
{
    /**
     * @param LabelView[] $labels
     * @param ?BadgeView[] $indicators
     * @param ?BadgeView $status
     * @param ?BadgeView $counter
     * @param ?DropdownView $dropdown
     * @param ?string  $background
     * @param ?ListItemUrlView $url
     * @param ?ListActionViewInterface $action
     */
    public function __construct(
        public string $id,
        public string $prefix,
        public array $labels = [],
        public ?string $sortableId = null,
        public ?array $indicators = null,
        public ?BadgeView $status = null,
        public ?BadgeView $counter = null,
        public ?DropdownView $dropdown = null,
        public ?string $background = null,
        public ?ListItemUrlView $url = null,
        public ?bool $isDeleted = false,
        public ?ListActionViewInterface $action = null,
        public string $gridTemplateRow = 'grid-cols-1',
        public string $gridTemplateContent = 'grid-cols-1 lg:grid-cols-2',
        public string $gridTemplateLabels = 'grid-cols-1',
        public string $gridTemplateBadges = 'grid-cols-1',
    ) {
    }

    public function getName(): string
    {
        return "item";
    }

    public function getTemplate(): string
    {
        return "components/list/_list_item.html.twig";
    }
}
