<?php

declare(strict_types=1);

namespace App\UseCase\v2\RegistrationStep;

use App\Repository\Interface\RegistrationStepRepositoryInterface;
use App\Service\OrderByService;

class OrderRegistrationStep
{
    public function __construct(
        private RegistrationStepRepositoryInterface $registrationStepRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $reordoredIds): void
    {
        $entities = $this->registrationStepRepository->findByIds($reordoredIds);

        $this->orderByService->reorder($reordoredIds, $entities);

        $this->registrationStepRepository->flush();
    }
}
