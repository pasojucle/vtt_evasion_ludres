<?php

declare(strict_types=1);

namespace App\UseCase\v2\BoardRole;

use App\Repository\Interface\BoardRoleRepositoryInterface;
use App\Service\OrderByService;

class OrderBoardRole
{
    public function __construct(
        private BoardRoleRepositoryInterface $boardRoleRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $ids): void
    {
        $boardRoles = $this->boardRoleRepository->findByIds($ids);

        $this->orderByService->reorder($ids, $boardRoles);

        $this->boardRoleRepository->flush();
    }
}
