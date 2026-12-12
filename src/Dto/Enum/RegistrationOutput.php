<?php

declare(strict_types=1);

namespace App\Dto\Enum;

use App\Entity\Enum\EnumTrait;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum RegistrationOutput: string implements TranslatableInterface
{
    case SCREEN = 'screen';

    case FILE_PDF = 'file_pdf';

    use EnumTrait;


    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('registration_step.output.' . $this->value, locale: $locale);
    }
}
