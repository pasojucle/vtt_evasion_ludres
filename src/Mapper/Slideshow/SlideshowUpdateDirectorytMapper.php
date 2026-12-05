<?php

declare(strict_types=1);

namespace App\Mapper\Slideshow;

use App\Dto\Payload\SlideshowImagePayload;
use App\Dto\View\LinkView;
use App\Dto\View\Slideshow\SlideshowUpdateView;
use App\Entity\SlideshowDirectory;
use App\Entity\SlideshowImage;
use App\Mapper\Slideshow\SlideshowImageMapper;
use App\Service\FileLocation\SlideshowFileLocation;
use App\Service\UrlContextService;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SlideshowUpdateDirectorytMapper
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UrlGeneratorInterface $urlGenerator,
        private SlideshowFileLocation $slideshowFileLocation,
        private SlideshowDirectoryMapper $slideshowDirectoryMapper,
        private SlideshowImageMapper $slideshowImageMapper,
        private SlideshowWidgetsMapper $slideshowWidgetsMapper,
    ) {
    }

    /**
     * @param SlideshowDirectory[] $directories
     */
    public function mapToView(
        SlideshowDirectory $directory,
        array $directories,
        int $totalDirectories,
        ?Collection $slideshowImages,
        int $totalImages,
        int $diskUsage,
        string $allocatedDiskSpace,
    ): SlideshowUpdateView {
        $targetUrl = $this->urlContextService->encodeUrl('admin_slideshow_list', ['directory' => $directory->getId()]);
        $location = $this->slideshowFileLocation->getBaseDirectoryName();

        return new SlideshowUpdateView(
            id: (string)$directory->getId(),
            widgets: $this->slideshowWidgetsMapper->mapToView($directory, $targetUrl, $totalDirectories, $totalImages, $diskUsage, $allocatedDiskSpace),
            directory: new LinkView(
                url: $this->urlGenerator->generate('admin_slideshow_list', ['directory' => $directory->getId()]),
                label: $directory->getName(),
            ),
            directories: array_map(
                fn (SlideshowDirectory $directory) =>
                $this->slideshowDirectoryMapper->mapToView($directory, $targetUrl),
                $directories
            ),
            images: $slideshowImages
                ? $slideshowImages->map(
                    fn (SlideshowImage $image) =>
                    $this->slideshowImageMapper->mapToView($image, $location, $targetUrl)
                )->toArray()
                : [],
            dropZone: null !== $directory,
        );
    }
}
