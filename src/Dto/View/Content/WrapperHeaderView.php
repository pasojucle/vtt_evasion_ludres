<?php

declare(strict_types=1);

namespace App\Dto\View\Content;

use App\Core\Contract\View\TabWrapperHeaderInterface;
use App\Dto\View\BadgeView;

readonly class WrapperHeaderView implements TabWrapperHeaderInterface
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }

    public function getName(): string
    {
        return 'header';
    }

    public function getTemplate(): string
    {
        return 'content/admin/show/tab_header.html.twig';
    }
}
