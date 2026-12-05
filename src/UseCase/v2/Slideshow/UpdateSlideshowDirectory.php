<?php

declare(strict_types=1);

namespace App\UseCase\v2\Slideshow;

use App\Entity\SlideshowDirectory;
use App\Repository\Interface\SlideshowDirectoryRepositoryInterface;

class UpdateSlideshowDirectory
{
    public function __construct(
        private SlideshowDirectoryRepositoryInterface $SlideshowDirectoryRepository,
    ) {
    }

    public function __invoke(SlideshowDirectory $slideshowDirectory): void
    {
        $this->SlideshowDirectoryRepository->save($slideshowDirectory);
    }
}
