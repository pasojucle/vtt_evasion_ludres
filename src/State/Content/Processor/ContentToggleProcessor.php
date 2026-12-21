<?php

declare(strict_types=1);

namespace App\State\Content\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\TurboStreamProcessorInterface;
use App\Core\Dto\ActionDirectPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\TurboStreamProcessorResult;
use App\Dto\Payload\ContentToggle;
use App\Service\CsrfTokenService;
use App\UseCase\v2\Content\ToggleContent;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @implements TurboStreamProcessorInterface<ActionDirectPayload>
 */
class ContentToggleProcessor implements TurboStreamProcessorInterface
{
    public function __construct(
        private ToggleContent $toggleContent,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private CsrfTokenService $csrfTokenService,
    ) {
    }
    
    /**
     * @implements TurboStreamProcessorResult<ContentToggle>
     */
    public function process(PayloadInterface $payload, ?HandlerContext $context = null): TurboStreamProcessorResult
    {
        $survey = $payload->data;
        $tokenId = $this->csrfTokenService->getTokenId($survey);
        $csrfToken = new CsrfToken($tokenId, $payload->token);

        if (!$this->csrfTokenManager->isTokenValid($csrfToken)) {
            new TurboStreamProcessorResult(
                success: false,
                messageKey: 'Jeton CSRF invalide.',
                flashType: 'danger',
            );
        }

        ($this->toggleContent)($survey);

        return new TurboStreamProcessorResult(
            success: true,
            messageKey: $survey->isDisabled()
                ? 'survey.flash.success.disabled'
                : 'survey.flash.success.enabled',
            flashType: 'success',
            data: $survey,
        );
    }
}
