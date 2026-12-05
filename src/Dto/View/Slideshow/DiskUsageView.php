<?php

declare(strict_types=1);

namespace App\Dto\View\Slideshow;

use App\Core\Contract\View\ComponentViewInterface;
use App\Dto\Enum\ColorVariant;

readonly class DiskUsageView implements ComponentViewInterface
{
    public function __construct(
        public float $value,
        public ColorVariant $variant = ColorVariant::DEFAULT,
    ) {
    }

    public function getName(): string
    {
        return 'disk_usage';
    }
    public function getTemplate(): string
    {
        return 'slideshow/admin/_disk_usage.html.twig';
    }
}
