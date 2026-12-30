<?php

declare(strict_types=1);

namespace App\Dto\Filter;

use App\Entity\Content;
use App\Entity\Enum\ContentWidgetType;
use DateTimeImmutable;

class ContentWidgetFilter extends AbstractFilter
{
    public function __construct(
        public ?Content $content,
        public ?ContentWidgetType $type,
        public ?string $title = null,
        public ?bool $disabled = null,
        public ?DateTimeImmutable $startAt = null,
        public ?DateTimeImmutable $endAt = null,
        public ?int $itemsPerPage = null,
        public ?int $page = null,
    ) {
    }

    public function setDefaultContent(Content $content): void
    {
        $this->content = $content;
    }
}
