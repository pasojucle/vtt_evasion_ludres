<?php

declare(strict_types=1);

namespace App\State\ContentArticle\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Entity\ContentArticle;
use App\Service\UrlContextService;
use App\UseCase\v2\ContentArticle\UpdateContentArticle;

class ContentArticleUpdateProcessor implements RedirectProcessorInterface
{
    public function __construct(
        // private UpdateContentArticle $updateContentArticle,
        private UrlContextService $urlContextService,
    ) {
    }

    /**
     * @param ActionPayload $payload
     */
    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        /** @var ContentArticle $contentArticle*/
        $contentArticle = $payload->data;
        $file = $payload->files['file'] ?? null;

        $id = $contentArticle->getId();

        // ($this->updateContentArticle)($contentArticle, $file);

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
