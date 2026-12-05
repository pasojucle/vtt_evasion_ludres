<?php

declare(strict_types=1);

namespace App\UseCase\v2\Slideshow;

use App\Entity\SlideshowDirectory;
use App\Entity\SlideshowImage;
use App\Repository\Interface\SlideshowImageRepositoryInterface;
use App\Service\FileLocation\SlideshowFileLocation;
use App\Service\UploadService;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadSlideshowImage
{
    public function __construct(
        private SlideshowImageRepositoryInterface $slideShowImageRepository,
        private SlideshowFileLocation $location,
        private UploadService $uploadService,
    ) {
    }

    /**
     * @param UploadedFile[] $files
     */
    public function __invoke(SlideshowDirectory $directory, array $files): int
    {
        $totalUpload = 0;

        foreach ($files as $file) {
            $slideShowImage = new SlideshowImage();
            $slideShowImage->setDirectory($directory)
                ->setCreatedAt(new DateTimeImmutable());
            $filename = $this->uploadService->uploadFile($file, $slideShowImage);
            if ($filename) {
                $slideShowImage->setFilename($filename);
                $absoluteFilePath = $this->location->getFilePath($slideShowImage);
                if ($absoluteFilePath) {
                    $this->uploadService->resize($absoluteFilePath, UploadService::HD);
                }
                $this->slideShowImageRepository->save($slideShowImage);

                $totalUpload++;
            }
        };

        return $totalUpload;
    }
}
