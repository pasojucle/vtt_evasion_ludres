<?php

declare(strict_types=1);

namespace App\Mapper\Content;

use App\Dto\View\Content\WrapperHeaderView;
use App\Entity\Content;

class TabHeaderMapper
{
    public function mapToView(Content $entity): WrapperHeaderView
    {
        return new WrapperHeaderView(
            id: $entity->getId(),
            title: $entity->getTitle(),
        );
    }
}
