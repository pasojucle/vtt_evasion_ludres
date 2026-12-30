<?php

declare(strict_types=1);

namespace App\State\Product\Provider;

use App\Core\Contract\Provider\TurboStreamProviderInterface;
use App\Core\Dto\FlashMessage;
use App\Core\Dto\HandlerContext;
use App\Dto\View\FlashesView;
use App\Dto\View\ListItemUpdateStatusView;
use App\Entity\Product;
use App\Mapper\Product\ProductStatusMapper;

/**
 * @implements TurboStreamProviderInterface<Product>
 */
class ProductToggleProvider implements TurboStreamProviderInterface
{
    public function __construct(
        private ProductStatusMapper $productStatusMapper,
    ) {
    }

    public function getStreamView(object $data, ?FlashMessage $flashMessage = null, ?HandlerContext $context = null): ListItemUpdateStatusView
    {
        return new ListItemUpdateStatusView(
            status: $this->productStatusMapper->mapToView(
                $data,
            ),
            flashesView: ($flashMessage) ? FlashesView::create($flashMessage->type, $flashMessage->messageKey) : null,
        );
    }
}
