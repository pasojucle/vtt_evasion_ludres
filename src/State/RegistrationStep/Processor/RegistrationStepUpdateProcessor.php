<?php

declare(strict_types=1);

namespace App\State\RegistrationStep\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\RedirectProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\RedirectProcessorResult;
use App\Service\UrlContextService;
use App\UseCase\v2\RegistrationStep\UpdateRegistrationStep;

/**
 * @implements RedirectProcessorInterface<ActionPayload>
 */
class RegistrationStepUpdateProcessor implements RedirectProcessorInterface
{
    public function __construct(
        private UrlContextService $urlContextService,
        private UpdateRegistrationStep $updateRegistrationStep,
    ) {
    }

    public function process(PayloadInterface $payload, ?HandlerContext $context = null): RedirectProcessorResult
    {
        $step = $payload->data;
        $pdfFile = $payload->files['passportPhoto'] ?? null;

        ($this->updateRegistrationStep)($step, $pdfFile);

        return new RedirectProcessorResult(
            success: true,
            targetUrl: $this->urlContextService->decodeUrl($context->encodedFallback),
            messageKey: 'registration_step.flash.success.edit',
            flashType: 'success',
        );
    }
}
