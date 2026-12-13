<?php

declare(strict_types=1);

namespace App\Dto\Filter;

use App\Dto\Enum\RegistrationOutput;
use App\Dto\Enum\RegistrationType;

class RegistrationStepGroupFilter extends AbstractFilter
{
    public function __construct(
        public ?string $title = null,
        public ?int $page = null,
        public ?int $itemsPerPage = null,
    ) {
    }
}
