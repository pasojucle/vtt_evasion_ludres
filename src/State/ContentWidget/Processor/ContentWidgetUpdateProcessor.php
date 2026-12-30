<?php

declare(strict_types=1);

namespace App\State\ContentWidget\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Entity\ContentWidget;
use App\Service\UrlContextService;
use App\UseCase\v2\ContentWidget\UpdateContentWidget;

class ContentWidgetUpdateProcessor implements RedirectProcessorInterface
{
    public function __construct(
        private UpdateContentWidget $updateContentWidget,
        private UrlContextService $urlContextService,
    ) {
    }

    /**
     * @param ActionPayload $payload
     */
    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        /** @var ContentWidget $contentWidget*/
        $contentWidget = $payload->data;
        $file = $payload->files['file'] ?? null;

        $id = $contentWidget->getId();

        ($this->updateContentWidget)($contentWidget, $file);

        $messageKey = 'content_widget.flash.success.edit';
        if (!$id) {
            $messageKey = 'content_widget.flash.success.create';
        }

        return new RedirectProcessorResult(
            success: true,
            targetUrl: $this->urlContextService->decodeUrl($context->encodedFallback),
            messageKey: $messageKey,
        );
    }
}
