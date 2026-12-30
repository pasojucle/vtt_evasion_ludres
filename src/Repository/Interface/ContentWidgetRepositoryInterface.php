<?php

declare(strict_types=1);

namespace App\Repository\Interface;

use App\Entity\ContentWidget;
use App\Entity\Enum\ContentWidgetType;

interface ContentWidgetRepositoryInterface
{
    public function save(ContentWidget $contentWidget, bool $flush = true): void;

    public function flush(): void;

    public function remove(ContentWidget $contentWidget, bool $flush = true): void;

    public function findAllOrdered(): array;

    public function findByIds(array $ids): array;

    public function findNexOrder(ContentWidgetType $type): int;
}
