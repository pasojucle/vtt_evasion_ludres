<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Handler\ActionFormHandler;
use App\Core\Handler\ActionJsonHandler;
use App\Core\Handler\ListPaginatedHandler;
use App\Dto\Payload\SortablePayload;
use App\Entity\RegistrationStep;
use App\Entity\RegistrationStepGroup;
use App\Form\Admin\RegistrationStepType;
use App\Repository\RegistrationStepGroupRepository;
use App\Service\OrderByService;
use App\State\RegistrationStep\Processor\RegistrationStepDeleteProcessor;
use App\State\RegistrationStep\Processor\RegistrationStepOrderProcessor;
use App\State\RegistrationStep\Processor\RegistrationStepUpdateProcessor;
use App\State\RegistrationStep\Provider\RegistrationStepDeleteProvider;
use App\State\RegistrationStep\Provider\RegistrationStepListProvider;
use App\State\RegistrationStep\Provider\RegistrationStepUpdateProvider;
use App\UseCase\Registration\GetRegistrationByTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/param/inscription', name: 'admin_registration_step', methods: ['GET'])]
class RegistrationStepController extends AbstractController
{
    public function __construct(
        private RegistrationStepGroupRepository $registrationStepGroupRepository,
        private OrderByService $orderByService,
    ) {
    }

    #[Route('/list', name: '_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminRegistrationSteps(
        Request $request,
        RegistrationStepListProvider $provider,
        ListPaginatedHandler $handler,
        GetRegistrationByTypes $registrationByTypes
    ): Response {
        return $handler->handle(
            $request,
            $provider,
        );
    }

    #[Route('/Group/ordonner/{group}', name: '_group_order', methods: ['GET', 'POST'], options:['expose' => true])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminregistrationStepGroupOrder(
        Request $request,
        RegistrationStepGroup $group
    ): Response {
        $newOrder = $request->request->get('newOrder');
        $regitrationStepGroups = $this->registrationStepGroupRepository->findAll();

        $this->orderByService->setNewOrders($group, $regitrationStepGroups, (int) $newOrder);

        return $this->redirectToRoute('admin_registration_step_list');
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

    #[Route('/edit/{registrationStep}', name: '_edit', defaults:['registrationStep' => null], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        RegistrationStepUpdateProvider $provider,
        RegistrationStepUpdateProcessor $processor,
        ?RegistrationStep $registrationStep,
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
