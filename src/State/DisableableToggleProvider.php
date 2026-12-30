<?php

declare(strict_types=1);

namespace App\State;

use App\Core\Contract\Provider\TurboStreamProviderInterface;
use App\Core\Dto\FlashMessage;
use App\Core\Dto\HandlerContext;
use App\Dto\View\FlashesView;
use App\Dto\View\ListItemUpdateStatusView;
use App\Entity\Interface\DisableableInterface;
use App\Mapper\DisableableStatusMapper;

/**
 * @implements TurboStreamProviderInterface<DisableableInterface>
 */
class DisableableToggleProvider implements TurboStreamProviderInterface
{
    public function __construct(
        private DisableableStatusMapper $disableableStatusMapper,
    ) {
    }

    public function getStreamView(object $data, ?FlashMessage $flashMessage = null, ?HandlerContext $context = null): ListItemUpdateStatusView
    {
        return new ListItemUpdateStatusView(
            status: $this->disableableStatusMapper->mapToView(
                $data,
            ),
            flashesView: ($flashMessage) ? FlashesView::create($flashMessage->type, $flashMessage->messageKey) : null,
        );
    }
}
