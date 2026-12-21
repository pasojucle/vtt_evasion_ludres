<?php

declare(strict_types=1);

namespace App\State\Content\Provider;

use App\Core\Contract\Provider\TurboStreamProviderInterface;
use App\Core\Dto\FlashMessage;
use App\Core\Dto\HandlerContext;
use App\Dto\View\FlashesView;
use App\Dto\View\ListItemUpdateView;
use App\Entity\Content;
use App\Mapper\Content\ContentMapper;
use App\Service\UrlContextService;

/**
 * @implements TurboStreamProviderInterface<Content>
 */
class ContentToggleProvider implements TurboStreamProviderInterface
{
    public function __construct(
        private ContentMapper $ContentMapper,
        private UrlContextService $urlContextService,
    ) {
    }

    public function getStreamView(object $data, ?FlashMessage $flashMessage = null, ?HandlerContext $context = null): ListItemUpdateView
    {
        return new ListItemUpdateView(
            item: $this->ContentMapper->mapToView(
                $data,
                $this->urlContextService->decodeUrl($context->encodedFallback),
            ),
            flashesView: ($flashMessage) ? FlashesView::create($flashMessage->type, $flashMessage->messageKey) : null,
        );
    }
}
