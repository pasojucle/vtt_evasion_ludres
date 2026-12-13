<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Core\Handler\ActionJsonHandler;
use App\Core\Handler\ListPaginatedHandler;
use App\Dto\Payload\SortablePayload;
use App\Entity\RegistrationStep;
use App\Form\Admin\RegistrationStepType;
use App\State\RegistrationStep\Processor\RegistrationStepDeleteProcessor;
use App\State\RegistrationStep\Processor\RegistrationStepOrderProcessor;
use App\State\RegistrationStep\Processor\RegistrationStepUpdateProcessor;
use App\State\RegistrationStep\Provider\RegistrationStepDeleteProvider;
use App\State\RegistrationStep\Provider\RegistrationStepListProvider;
use App\State\RegistrationStep\Provider\RegistrationStepUpdateProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param/inscription', name: 'admin_registration_step', methods: ['GET'])]
class RegistrationStepController extends AbstractController
{
    #[Route('/list', name: '_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminRegistrationSteps(
        Request $request,
        RegistrationStepListProvider $provider,
        ListPaginatedHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $provider,
        );
    }


    #[Route('/reorder', name: '_reorder', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function reodor(
        Request $request,
        RegistrationStepOrderProcessor $processor,
        ActionJsonHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            SortablePayload::fromRequest($request),
            $processor
        );
    }

    #[Route('/add', name: '_add', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function add(
        Request $request,
        RegistrationStepUpdateProvider $provider,
        RegistrationStepUpdateProcessor $processor,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            new RegistrationStep(),
            $provider,
            $processor,
            RegistrationStepType::class
        );
    }

    #[Route('/edit/{registrationStep}', name: '_edit', requirements:['registrationStep' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        RegistrationStepUpdateProvider $provider,
        RegistrationStepUpdateProcessor $processor,
        RegistrationStep $registrationStep,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $registrationStep,
            $provider,
            $processor,
            RegistrationStepType::class
        );
    }

    #[Route('/supprimer/{registrationStep}', name: '_delete', methods: ['GET', 'POST'])]
    public function adminRegistrationStepDelete(
        Request $request,
        RegistrationStepDeleteProvider $provider,
        RegistrationStepDeleteProcessor $processor,
        RegistrationStep $registrationStep,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $registrationStep,
            $provider,
            $processor
        );
    }
}
