<?php

declare(strict_types=1);

namespace App\UseCase\v2\Content;

use App\Entity\Content;
use App\Repository\Interface\ContentRepositoryInterface;
use App\Service\DisableService;

class ToggleContent
{
    public function __construct(
        private ContentRepositoryInterface $contentRepository,
        private DisableService $disableService,
    ) {
    }

    public function __invoke(Content $content): void
    {
        $this->disableService->toggle($content);
        
        $this->contentRepository->save($content);
    }
}
