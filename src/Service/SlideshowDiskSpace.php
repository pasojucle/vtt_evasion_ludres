<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

class SlideshowDiskSpace
{
    public function __construct(
        private readonly ProjectDirService $projectDir,
        private readonly ParameterService $parameterService,
        private readonly FileService $fileService,
    ) {
    }

    public function getUsage(): int
    {
        $finder = new Finder();
        
        $finder->files()->in($this->projectDir->path('slideshow'));
        $slideshowSize = 0;
        /** @var SplFileInfo $file */
        foreach ($finder as $file) {
            $slideshowSize += $file->getSize();
        }

        return $slideshowSize;
    }

    public function getMaxSize(): string
    {
        return $this->parameterService->getParameterById('SLIDESHOW_MAX_DISK_SIZE');
    }

    public function isFull(): bool
    {
        return $this->fileService->humanToBytes($this->getMaxSize()) <= $this->getUsage();
    }
}
