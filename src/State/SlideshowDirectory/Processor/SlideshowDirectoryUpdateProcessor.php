<?php

declare(strict_types=1);

namespace App\State\SlideshowDirectory\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Service\UrlContextService;
use App\UseCase\v2\Slideshow\UpdateSlideshowDirectory;

/**
 * @implements RedirectProcessorInterface<ActionPayload>
 */
class SlideshowDirectoryUpdateProcessor implements RedirectProcessorInterface
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UpdateSlideshowDirectory $updateSlideshowDirectory,
    ) {
    }


    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        $directory = $payload->data;
        ($this->updateSlideshowDirectory)($directory);

        return new RedirectProcessorResult(
            success: true,
            targetUrl: $this->urlContextService->decodeUrl($context->encodedFallback),
            messageKey: 'slideshowDirectory.flash.success.update',
            flashType: 'success',
        );
    }
}
