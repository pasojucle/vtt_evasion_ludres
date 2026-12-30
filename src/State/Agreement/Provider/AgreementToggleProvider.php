<?php

declare(strict_types=1);

namespace App\State\Agreement\Provider;

use App\Core\Contract\Provider\TurboStreamProviderInterface;
use App\Core\Dto\FlashMessage;
use App\Core\Dto\HandlerContext;
use App\Dto\View\FlashesView;
use App\Dto\View\ListItemUpdateStatusView;
use App\Entity\Agreement;
use App\Mapper\DisableableStatusMapper;

/**
 * @implements TurboStreamProviderInterface<Agreement>
 */
class AgreementToggleProvider implements TurboStreamProviderInterface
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
