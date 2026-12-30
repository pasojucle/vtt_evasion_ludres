<?php

declare(strict_types=1);

namespace App\State\ContentWidget\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\TurboStreamProcessorInterface;
use App\Core\Dto\ActionDirectPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\TurboStreamProcessorResult;
use App\Service\CsrfTokenService;
use App\UseCase\v2\ContentWidget\ToggleContentWidget;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @implements TurboStreamProcessorInterface<ActionDirectPayload>
 */
class ContentWidgetToggleProcessor implements TurboStreamProcessorInterface
{
    public function __construct(
        private ToggleContentWidget $toggleContentWidget,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private CsrfTokenService $csrfTokenService,
    ) {
    }
    
    public function process(PayloadInterface $payload, ?HandlerContext $context = null): TurboStreamProcessorResult
    {
        $widget = $payload->data;
        $tokenId = $this->csrfTokenService->getTokenId($widget);
        $csrfToken = new CsrfToken($tokenId, $payload->token);

        if (!$this->csrfTokenManager->isTokenValid($csrfToken)) {
            new TurboStreamProcessorResult(
                success: false,
                messageKey: 'Jeton CSRF invalide.',
                flashType: 'danger',
            );
        }

        ($this->toggleContentWidget)($widget);

        return new TurboStreamProcessorResult(
            success: true,
            messageKey: $widget->isDisabled()
                ? 'content_widget.flash.success.disabled'
                : 'content_widget.flash.success.enabled',
            flashType: 'success',
            data: $widget,
        );
    }
}
