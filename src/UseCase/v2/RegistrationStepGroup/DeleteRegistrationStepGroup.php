<?php

declare(strict_types=1);

namespace App\UseCase\v2\RegistrationStepGroup;

use App\Entity\RegistrationStepGroup;
use App\Repository\Interface\RegistrationStepGroupRepositoryInterface;
use App\Service\OrderByService;

class DeleteRegistrationStepGroup
{
    public function __construct(
        private RegistrationStepGroupRepositoryInterface $registrationStepGroupRepository,
        private OrderByService $orderByService,
    ) {
    }

    public function __invoke(RegistrationStepGroup $registrationStepGroup): void
    {
        $this->registrationStepGroupRepository->remove($registrationStepGroup);

        $registrationStepGroups = $this->registrationStepGroupRepository->findAll();
        $this->orderByService->resetOrders($registrationStepGroups);
    }
}
