<?php

declare(strict_types=1);

namespace App\UseCase\v2\Level;

use App\Repository\Interface\LevelRepositoryInterface;
use App\Service\OrderByService;

class ReorderLevel
{
    public function __construct(
        private LevelRepositoryInterface $levelRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $reodoredIds): void
    {
        $entities = $this->levelRepository->findByIds($reodoredIds);

        $this->orderByService->reorder($reodoredIds, $entities);
        
        $this->levelRepository->flush();
    }
}
