<?php

declare(strict_types=1);

namespace App\Dto\View\ContentWidget\Tab;

use App\Core\Contract\View\TabContentInterface;

readonly class TabMainView implements TabContentInterface
{
    public function getName(): string
    {
        return 'content';
    }

    public function getTemplate(): string
    {
        return 'content_widget/admin/edit/tab_main.html.twig';
    }
}
