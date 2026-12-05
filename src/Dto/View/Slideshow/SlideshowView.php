<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\ComponentFormViewInterface;
use App\Dto\View\DropdownView;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowImageView;
use App\Dto\View\WidgetView;

class SlideshowView implements ComponentFormViewInterface
{
    /**
     * @param WidgetView[] $widgets
     * @param SlideshowImageView[] $images
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public array $widgets,
        public ?LinkView $directory,
        public array $directories,
        public array $images,
        public bool $dropZone,
        public DropdownView $dropdown,
        public LinkView $fallback,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }

    public function getTemplate(): string
    {
        return 'slideshow/admin/list.html.twig';
    }
    public function getFormAttr(): array
    {
        return [];
    }
}
