<?php

declare(strict_types=1);

namespace App\State\SlideshowDirectory\Provider;

use App\Core\Contract\Provider\FormComponentProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Payload\SlideshowImagePayload;
use App\Dto\View\Slideshow\SlideshowView;
use App\Entity\SlideshowDirectory;
use App\Mapper\Slideshow\SlideshowRootMapper;
use App\Repository\ParameterRepository;
use App\Repository\SlideshowDirectoryRepository;
use App\Repository\SlideshowImageRepository;
use App\Service\SlideshowDiskSpace;

/**
 * @implements FormComponentProviderInterface<SlideshowImagePayload>
 */
class SlideshowDirectoryProvider implements FormComponentProviderInterface
{
    public function __construct(
        private SlideshowRootMapper $mapper,
        private SlideshowDirectoryRepository $slideshowDirectoryRepository,
        private SlideshowImageRepository $slideshowImageRepository,
        private ParameterRepository $parameterRepository,
        private SlideshowDiskSpace $slideshowDiskSpace,
    ) {
    }

    public function getView(object $data, ?HandlerContext $context = null): SlideshowView
    {
        $directory = $data->directory;
        $directories = $this->slideshowDirectoryRepository->findAllASC();
        [$images, $totalImages] = $this->getImages($directory);

        return $this->mapper->mapToView(
            $data,
            !$directory ? $directories : [],
            count($directories),
            $images,
            $totalImages,
            $this->parameterRepository->findBySectionId('SLIDESHOW'),
            $this->slideshowDiskSpace->getUsage(),
            $this->slideshowDiskSpace->getMaxSize(),
            $context,
        );
    }

    public function getFormOptions(object $data, HandlerContext|null $context = null): array
    {
        return [
            'attr' => [
                'data-turbo-frame' => '_top',
                'data-upload-file-target' => 'form'
            ]
        ];
    }

    private function getImages(?SlideshowDirectory $directory): array
    {
        if ($directory) {
            $images = $directory->getSlideshowImages();

            return [ $images, $images->count(), ];
        }

        return [null, $this->slideshowImageRepository->getTotal(), ];
    }
}
