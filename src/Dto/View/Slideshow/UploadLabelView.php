<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\RoundedVariant;
use App\Dto\Enum\Size;

readonly class UploadLabelView implements ComponentViewInterface
{
    public function __construct(
        public string $label,
        public string $icon,
        public ColorVariant $variant = ColorVariant::DEFAULT,
        public RoundedVariant $rounded = RoundedVariant::ROUNDED,
        public Size $size = Size::SM,
    ) {
    }

    public function getName(): string
    {
        return 'upload';
    }
    public function getTemplate(): string
    {
        return 'slideshow/admin/_upload_label.html.twig';
    }
}
