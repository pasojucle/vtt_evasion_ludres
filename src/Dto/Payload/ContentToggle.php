<?php

declare(strict_types=1);

namespace App\Dto\Payload;

use App\Entity\Content;

class ContentToggle
{
    public function __construct(
        public Content $content,
        public ?string $token
    ) {
    }
}
