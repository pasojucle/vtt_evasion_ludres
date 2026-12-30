<?php

declare(strict_types=1);

namespace App\UseCase\v2\ContentWidget;

use App\Entity\ContentWidget;
use App\Repository\Interface\ContentWidgetRepositoryInterface;
use App\Service\UploadService;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UpdateContentWidget
{
    public function __construct(
        private ContentWidgetRepositoryInterface $contentWidgetRepository,
        private UploadService $uploadService,
    ) {
    }

    public function __invoke(ContentWidget $contentWidget, ?UploadedFile $file): void
    {
        if ($file) {
            $newFilename = $this->uploadService->uploadFile($file, $contentWidget);
            if (null !== $newFilename) {
                $contentWidget->setFilename($newFilename);
            }
        }

        if (null === $contentWidget->getOrderBy()) {
            $order = $this->contentWidgetRepository->findNexOrder($contentWidget->getType());
            $contentWidget->setOrderBy($order);
        }
        
        $this->contentWidgetRepository->save($contentWidget);
    }
}
