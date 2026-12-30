<?php

declare(strict_types=1);

namespace App\Dto\View\ContentArticle;

use App\Core\Contract\View\TurboStreamViewInterface;
use App\Dto\View\EmptyView;
use App\Dto\View\ListItemView;

class ContentArticlesView implements TurboStreamViewInterface
{
    /**
     * @param ListItemView[] $items
     */
    public function __construct(
        public string $id,
        public string $title,
        public int $counter,
        public array $items,
        public EmptyView $empty,
        public ?string $sortableUrl = null,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }

    public function getStreamTemplate(): string
    {
        return 'content_article/admin/upload.lazy.html.twig';
    }
}
