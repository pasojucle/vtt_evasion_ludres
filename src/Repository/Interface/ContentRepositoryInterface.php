<?php

declare(strict_types=1);

namespace App\Repository\Interface;

use App\Entity\Content;

interface ContentRepositoryInterface
{
    public function save(Content $summary, bool $flush = true): void;

    public function flush(): void;

    public function remove(Content $summary, bool $flush = true): void;
}
