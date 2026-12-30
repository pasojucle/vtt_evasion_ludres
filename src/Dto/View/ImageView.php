<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\View\DropdownView;

readonly class ImageView implements ComponentViewInterface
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
        return 'components/_image.html.twig';
    }
}
