<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\View\DropdownView;

readonly class SlideshowImageView implements ComponentViewInterface
{
    public function __construct(
        public string $path,
        public string $filename,
        public DropdownView $dropdown,
    ) {
    }

    public function getName(): string
    {
        return 'image';
    }
    public function getTemplate(): string
    {
        return 'slideshow/admin/_image.html.twig';
    }
}
