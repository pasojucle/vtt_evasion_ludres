<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\ListViewInterface;
use App\Dto\View\DropdownView;
use App\Dto\View\FilterChipView;
use App\Dto\View\LinkView;
use App\Dto\View\ListItemGroupView;

readonly class ListGroupView implements ListViewInterface
{
    /**
     * @param string $name,
     * @param string $title,
     * @param string $description,
     * @param ListItemGroupView[] $groups
     * @param ?DropdownView $dropdown
     * @param ?LinkView $addItem
     * @param ?LinkView $advancedFilter
     * @param FilterChipView[] $filterChipViews
     */
    public function __construct(
        public string $name,
        public string $title,
        public string $description,
        public array $groups,
        public ?DropdownView $dropdown = null,
        public ?LinkView $addItem = null,
        public ?LinkView $advancedFilter = null,
        public array $filterChipViews = [],
        public ?LinkView $fallback = null,
    ) {
    }

    public function getName(): string
    {
        return 'list';
    }

    public function getTemplate(): string
    {
        return 'components/list/_list.html.twig';
    }
}
