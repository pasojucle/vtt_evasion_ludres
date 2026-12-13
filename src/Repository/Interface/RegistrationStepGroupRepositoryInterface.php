<?php

declare(strict_types=1);

namespace App\Repository\Interface;

use App\Entity\RegistrationStepGroup;
use App\Entity\RegistrationStepGroupGroup;

interface RegistrationStepGroupRepositoryInterface
{
    public function save(RegistrationStepGroup $registrationStepGroup, bool $flush = true): void;

    public function flush(): void;

    public function remove(RegistrationStepGroup $registrationStepGroup, bool $flush = true): void;

    public function findNexOrder(): int;

    public function findByIds(array $ids): array;

    public function findAll(): array;
}
