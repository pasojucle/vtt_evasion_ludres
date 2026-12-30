<?php

declare(strict_types=1);

namespace App\Dto\View;

use App\Core\Contract\View\TurboStreamViewInterface;

readonly class ListItemUpdateStatusView implements TurboStreamViewInterface
{
    public function __construct(
        public BadgeView $status,
        public ?FlashesView $flashesView = null,
    ) {
    }

    public function getStreamTemplate(): string
    {
        return 'components/list/update_status.lazy.html.twig';
    }
}
