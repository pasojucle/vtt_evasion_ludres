<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Core\Handler\ActionJsonHandler;
use App\Core\Handler\ListPaginatedHandler;
use App\Dto\Payload\SortablePayload;
use App\Entity\RegistrationStepGroup;
use App\Form\Admin\RegistrationStepGroupType;
use App\State\RegistrationStepGroup\Processor\RegistrationStepGroupDeleteProcessor;
use App\State\RegistrationStepGroup\Processor\RegistrationStepGroupReorderProcessor;
use App\State\RegistrationStepGroup\Processor\RegistrationStepGroupUpdateProcessor;
use App\State\RegistrationStepGroup\Provider\RegistrationStepGroupDeleteProvider;
use App\State\RegistrationStepGroup\Provider\RegistrationStepGroupListProvider;
use App\State\RegistrationStepGroup\Provider\RegistrationStepGroupUpdateProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param/groupe/inscription', name: 'admin_registration_step_group', methods: ['GET'])]
class RegistrationStepGroupController extends AbstractController
{
    #[Route('/list', name: '_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function list(
        Request $request,
        RegistrationStepGroupListProvider $provider,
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
        RegistrationStepGroupReorderProcessor $processor,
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
        RegistrationStepGroupUpdateProvider $provider,
        RegistrationStepGroupUpdateProcessor $processor,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            new RegistrationStepGroup(),
            $provider,
            $processor,
            RegistrationStepGroupType::class
        );
    }

    #[Route('/edit/{registrationStepGroup}', name: '_edit', requirements: ['registrationStepGroup' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        RegistrationStepGroupUpdateProvider $provider,
        RegistrationStepGroupUpdateProcessor $processor,
        RegistrationStepGroup $registrationStepGroup,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $registrationStepGroup,
            $provider,
            $processor,
            RegistrationStepGroupType::class
        );
    }

    #[Route('/supprimer/{registrationStepGroup}', name: '_delete', methods: ['GET', 'POST'])]
    public function adminRegistrationStepGroupDelete(
        Request $request,
        RegistrationStepGroupDeleteProvider $provider,
        RegistrationStepGroupDeleteProcessor $processor,
        RegistrationStepGroup $registrationStepGroup,
        ActionFormHandler $handler,
    ): Response {
        return $handler->handle(
            $request,
            $registrationStepGroup,
            $provider,
            $processor
        );
    }
}
