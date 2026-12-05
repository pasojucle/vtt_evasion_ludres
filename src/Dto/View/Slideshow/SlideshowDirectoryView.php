<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\View\DropdownView;

readonly class SlideshowDirectoryView implements ComponentViewInterface
{
    public function __construct(
        public string $url,
        public string $name,
        public DropdownView $dropdown,
    ) {
    }

    public function getName(): string
    {
        return 'view';
    }
    public function getTemplate(): string
    {
        return 'slideshow/admin/_directory.html.twig';
    }
}
