<?php

declare(strict_types=1);

namespace App\State\RegistrationStepGroup\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Service\UrlContextService;
use App\UseCase\v2\RegistrationStepGroup\UpdateRegistrationStepGroup;

/**
 * @implements RedirectProcessorInterface<ActionPayload>
 */
class RegistrationStepGroupUpdateProcessor implements RedirectProcessorInterface
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UpdateRegistrationStepGroup $updateRegistrationStepGroup,
    ) {
    }

    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        $step = $payload->data;

        ($this->updateRegistrationStepGroup)($step);

        return new RedirectProcessorResult(
            success: true,
            targetUrl: $this->urlContextService->decodeUrl($context->encodedFallback),
            messageKey: 'registration_step_group.flash.success.edit',
            flashType: 'success',
        );
    }
}
