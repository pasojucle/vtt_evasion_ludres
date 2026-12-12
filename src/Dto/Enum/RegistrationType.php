<?php

declare(strict_types=1);

namespace App\Dto\Enum;

use App\Entity\Enum\EnumTrait;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum RegistrationType: string implements TranslatableInterface
{
    case SCHOOL_TRIAL = 'school_trial';

    case SCHOOL_YEARLY = 'school_yearly';

    case ADULT_TRIAL = 'adult_trial';

    case ADULT_YEARLY = 'adult_yearly';

    use EnumTrait;


    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('registration_step.type.' . $this->value, locale: $locale);
    }
}
