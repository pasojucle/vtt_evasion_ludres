<?php

declare(strict_types=1);

namespace App\Service\FileLocation;

use App\Entity\ContentWidget;

class ContentWindgetFileLocation extends AbstractFileLocation
{
    public function supports(string $className): bool
    {
        return $className === ContentWidget::class;
    }

    public function getBaseDirectoryName(): string
    {
        return 'content';
    }
}
