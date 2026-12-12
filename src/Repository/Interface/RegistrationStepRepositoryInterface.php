<?php

declare(strict_types=1);

namespace App\Repository\Interface;

use App\Entity\RegistrationStep;
use App\Entity\RegistrationStepGroup;

interface RegistrationStepRepositoryInterface
{
    public function save(RegistrationStep $registrationStep, bool $flush = true): void;

    public function flush(): void;

    public function remove(RegistrationStep $registrationStep, bool $flush = true): void;

    public function findByGroup(int $group): array;

    public function findNexOrderByGroup(RegistrationStepGroup $group): int;

    public function findByIds(array $ids): array;
}
