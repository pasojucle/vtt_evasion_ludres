<?php

declare(strict_types=1);

namespace App\Dto\View\ContentBackground;

use App\Core\Contract\View\TurboStreamViewInterface;
use App\Dto\View\EmptyView;
use App\Dto\View\ImageView;

class ContentBackgroundView implements TurboStreamViewInterface
{
    /**
     * @param ImageView[] $items
     */
    public function __construct(
        public string $id,
        public string $title,
        public int $counter,
        public array $items,
        public EmptyView $empty,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }

    public function getStreamTemplate(): string
    {
        return 'content_background/admin/upload.lazy.html.twig';
    }
}
