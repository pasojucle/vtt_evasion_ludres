<?php

declare(strict_types=1);

namespace App\Entity\Enum;

use App\Entity\Enum\EnumTrait;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum ContentMediaType: string implements TranslatableInterface
{
    case NONE = 'none';

    case BACKGROUND = 'background';

    case CARROUSEL = 'carrousel';

    case YOUTUBE_EMBED = 'youtubeEmbed';

    use EnumTrait;


    public function icon(): string
    {
        return match ($this) {
            self::BACKGROUND => 'lucide:fullscreen',
            self::CARROUSEL => 'lucide:image-play',
            self::YOUTUBE_EMBED => 'lucide:image-play',
            default => 'lucide:square-off'
        };
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('content.media_type.' . $this->value, locale: $locale);
    }
}
