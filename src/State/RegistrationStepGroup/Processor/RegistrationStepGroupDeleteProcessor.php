<?php

declare(strict_types=1);

namespace App\State\RegistrationStepGroup\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Service\UrlContextService;
use App\UseCase\v2\RegistrationStepGroup\DeleteRegistrationStepGroup;

/**
 * @implements RedirectProcessorInterface<ActionPayload>
 */
class RegistrationStepGroupDeleteProcessor implements RedirectProcessorInterface
{
    public function __construct(
        private DeleteRegistrationStepGroup $deleteRegistrationStepGroup,
        private UrlContextService $urlContextService,
    ) {
    }

    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        $registrationStepGroup = $payload->data;

        ($this->deleteRegistrationStepGroup)($registrationStepGroup);

        return new RedirectProcessorResult(
            success: true,
            messageKey: 'registration_step_group.flash.success.delete',
            targetUrl: $this->urlContextService->decodeUrl($context->encodedFallback),
            flashType: 'success'
        );
    }
}
