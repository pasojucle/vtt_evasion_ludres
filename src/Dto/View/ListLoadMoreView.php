<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\LoadMoreViewInterface;
use App\Dto\View\FilterChipView;

readonly class ListLoadMoreView implements LoadMoreViewInterface
{
    /**
     * @param ListItemView[] $items
     * @param FilterChipView[] $filterChips
     */
    public function __construct(
        public string $id,
        public string $title,
        public array $filterChips,
        public LinkView $filterAction,
        public ?LinkView $loadMoreAction,
        public int $counter,
        public array $items,
        public EmptyView $empty,
        public ?string $sortableUrl = null,
        public ?string $csrfToken = null,
    ) {
    }


    public function getTemplate(): string
    {
        return 'components/list/_list.html.twig';
    }

    public function getStreamLoadMoreTemplate(): string
    {
        return 'components/tab/append_load_more.html.twig';
    }


    public function getStreamTemplate(): string
    {
        return 'components/tab/update_load_more.html.twig';
    }

    public function getName(): string
    {
        return 'view';
    }
}
