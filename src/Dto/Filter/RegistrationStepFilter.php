<?php

declare(strict_types=1);

namespace App\Dto\Filter;

use App\Dto\Enum\RegistrationOutput;
use App\Dto\Enum\RegistrationType;

class RegistrationStepFilter extends AbstractFilter
{
    public function __construct(
        public ?RegistrationType $type = null,
        public ?RegistrationOutput $output = null,
        public ?int $page = null,
    ) {
    }
}
