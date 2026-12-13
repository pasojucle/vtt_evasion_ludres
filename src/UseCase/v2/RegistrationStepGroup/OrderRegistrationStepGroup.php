<?php

declare(strict_types=1);

namespace App\UseCase\v2\RegistrationStepGroup;

use App\Repository\Interface\RegistrationStepGroupRepositoryInterface;
use App\Service\OrderByService;

class OrderRegistrationStepGroup
{
    public function __construct(
        private RegistrationStepGroupRepositoryInterface $registrationStepGroupRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $reordoredIds): void
    {
        $entities = $this->registrationStepGroupRepository->findByIds($reordoredIds);

        $this->orderByService->reorder($reordoredIds, $entities);

        $this->registrationStepGroupRepository->flush();
    }
}
