<?php

declare(strict_types=1);

namespace App\UseCase\v2\RegistrationStepGroup;

use App\Entity\RegistrationStepGroup;
use App\Repository\Interface\RegistrationStepGroupRepositoryInterface;

class UpdateRegistrationStepGroup
{
    public function __construct(
        private RegistrationStepGroupRepositoryInterface $registrationStepGroupRepository,
    ) {
    }

    public function __invoke(RegistrationStepGroup $registrationStepGroup): void
    {
        if (null === $registrationStepGroup->getOrderBy()) {
            $order = $this->registrationStepGroupRepository->findNexOrder();
            $registrationStepGroup->setOrderBy($order);
        }

        $this->registrationStepGroupRepository->save($registrationStepGroup);
    }
}
