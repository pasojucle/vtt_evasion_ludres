<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\TurboStreamViewInterface;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowImageView;
use App\Dto\View\WidgetView;

class SlideshowUpdateView implements TurboStreamViewInterface
{
    /**
     * @param WidgetView[] $widgets
     * @param SlideshowImageView[] $images
     */
    public function __construct(
        public string $id,
        public array $widgets,
        public ?LinkView $directory,
        public array $directories,
        public array $images,
        public bool $dropZone,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }

    public function getStreamTemplate(): string
    {
        return 'slideshow/admin/update.lazy.html.twig';
    }
}
