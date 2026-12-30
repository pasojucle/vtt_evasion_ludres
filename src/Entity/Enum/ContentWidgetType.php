<?php

declare(strict_types=1);

namespace App\Entity\Enum;

use App\Entity\Enum\EnumTrait;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum ContentWidgetType: string implements TranslatableInterface
{
    case FLASH = 'flash';

    case TEXT = 'text';


    use EnumTrait;


    public function icon(): string
    {
        if (self::FLASH === $this) {
            return 'lucide:zap';
        }

        return  'lucide:square-text';
    }

    public function title(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('content.widget.title.' . $this->value, locale: $locale);
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('content.widget.type.' . $this->value, locale: $locale);
    }
}
