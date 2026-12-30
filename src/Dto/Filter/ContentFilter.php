<?php

declare(strict_types=1);

namespace App\Dto\Filter;

use App\Entity\Enum\ContentKindEnum;

class ContentFilter extends AbstractFilter
{
    public function __construct(
        public ?string $title = null,
        public ?string $sort = null,
        public ?int $page = null,
        public ?int $itemsPerPage = null,
    ) {
    }

    public function setDefaultOrder(string $direction): void
    {
        $this->sort = $direction;
    }
}
