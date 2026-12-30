<?php

declare(strict_types=1);

namespace App\UseCase\v2\ContentWidget;

use App\Repository\Interface\ContentWidgetRepositoryInterface;
use App\Service\OrderByService;

class OrderContentWidget
{
    public function __construct(
        private ContentWidgetRepositoryInterface $contentWidgetRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $ids): void
    {
        $contentWidgets = $this->contentWidgetRepository->findByIds($ids);
        
        $this->orderByService->reorder($ids, $contentWidgets);

        $this->contentWidgetRepository->flush();
    }
}
