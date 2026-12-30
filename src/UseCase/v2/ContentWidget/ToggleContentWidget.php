<?php

declare(strict_types=1);

namespace App\UseCase\v2\ContentWidget;

use App\Entity\ContentWidget;
use App\Repository\Interface\ContentWidgetRepositoryInterface;
use App\Service\DisableService;

class ToggleContentWidget
{
    public function __construct(
        private ContentWidgetRepositoryInterface $contentWidgetRepository,
        private DisableService $disableService,
    ) {
    }

    public function __invoke(ContentWidget $widget): void
    {
        $this->disableService->toggle($widget);
        
        $this->contentWidgetRepository->save($widget);
    }
}
