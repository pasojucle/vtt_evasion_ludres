<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\DtoTransformer\RegistrationStepDtoTransformer;
use App\Entity\Enum\DisplayModeEnum;
use App\Entity\Enum\RegistrationFormEnum;
use App\Entity\Member;
use App\Entity\RegistrationStep;
use App\Entity\User;
use App\Repository\ContentRepository;
use App\Repository\MembershipFeeRepository;
use App\Security\SelfAuthentication;
use App\Service\MessageService;
use App\Service\ParameterService;
use App\Service\ProjectDirService;
use App\Service\ReplaceKeywordsService;
use App\State\Registration\Provider\SchoolRegistrationProvider;
use App\UseCase\Registration\EditRegistration;
use App\UseCase\Registration\GetProgress;
use App\UseCase\Registration\GetRegistrationFile;
use App\UseCase\Registration\GetStatusWarning;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use ZipArchive;

class RegistrationController extends AbstractController
{
    public function __construct(
        private GetProgress $getProgress,
        private ContentRepository $contentRepository
    ) {
    }

    #[Route('/inscription/info', name: 'registration_detail', methods: ['GET'])]
    public function registrationDetail(
        ContentRepository $contentRepository
    ): Response {
        return $this->render('registration/detail.html.twig', [
            'content' => $contentRepository->findOneByRoute('registration_detail'),
        ]);
    }

    #[Route('/inscription/tarifs', name: 'registration_membership_fee', methods: ['GET'])]
    public function registrationMemberShipFee(
        MembershipFeeRepository $membershipFeeRepository,
        ContentRepository $contentRepository
    ): Response {
        return $this->render('registration/membership_fee_page.html.twig', [
            'all_membership_fee' => $membershipFeeRepository->findAll(),
            'content' => $contentRepository->findOneByRoute('registration_membership_fee'),
        ]);
    }

    #[Route('/inscription/tuto', name: 'registration_tuto', methods: ['GET'])]
    public function registrationTuto(
        ContentRepository $contentRepository
    ): Response {
        return $this->render('registration/tuto.html.twig', [
            'content' => $contentRepository->findOneByRoute('registration_tuto'),
        ]);
    }

    #[Route('/inscription/{step}', name: 'registration_form', methods: ['GET', 'POST'], requirements:['step' => '\d+'], defaults:['step' => 1])]
    #[Route('/mon-compte/inscription/{step}', name: 'user_registration_form', requirements:['step' => '\d+'], methods: ['GET', 'POST'])]
    public function registerForm(
        Request $request,
        MembershipFeeRepository $membershipFeeRepository,
        ParameterService $parameterService,
        EditRegistration $editRegistration,
        SelfAuthentication $selfAuthentication,
        SchoolRegistrationProvider $schoolRegistrationProvider,
        int $step
    ): Response {
        if ('user_registration_form' === $request->attributes->get('_route') || 1 < $step) {
            $this->denyAccessUnlessGranted('ROLE_USER');
        }
        $session = $request->getSession();
        /** @var Member $member */
        $member = $this->getUser();
        if ((int) $session->get('registrationMaxStep') < $step) {
            $session->set('registrationMaxStep', $step);
        }
        $progress = $this->getProgress->execute($step);
    
        if ($member && $progress->nextStep && 'registration_form' === $request->attributes->get('_route')) {
            return $this->redirectToRoute('user_registration_form', ['step' => $step]);
        };

        if (!$progress->nextStep && 'registration_form' === $request->attributes->get('_route') && null !== $this->getUser()) {
            $selfAuthentication->logout();
        }

        if ($progress->redirecToRoute) {
            return $this->redirectToRoute($progress->redirecToRoute);
        }

        $form = $progress->current->formObject;

        $schoolTestingRegistration = $schoolRegistrationProvider->getSettings();
        if ($step === 1 && !$schoolTestingRegistration['value'] && RegistrationFormEnum::MEMBER === $progress->current->form && !$progress->user->licenceNumber) {
            $message = str_replace(['<p>', '</p>'], '', html_entity_decode($schoolTestingRegistration['message']));
            $this->addFlash('success', $message);
        }

        $maxStep = $step;
        $session->set('registrationMaxStep', $maxStep);

        if (null !== $form) {
            $form->handleRequest($request);
        }

        if ($request->isMethod('POST') && $form->isSubmitted() && $form->isValid()) {
            [$route, $params] = $editRegistration->execute($request, $form, $progress);

            return $this->redirectToRoute($route, $params);
        }

        return $this->render('registration/registrationForm.html.twig', [
            'step' => $step,
            'progress' => $progress,
            'form' => (null !== $form) ? $form->createView() : null,
            'maxStep' => $request->getSession()->get('registrationMaxStep'),
            'all_membership_fee' => $membershipFeeRepository->findAll(),
            'membership_fee_content' => $this->contentRepository->findOneByRoute('registration_membership_fee')?->getArticles(),
            'media' => DisplayModeEnum::SCREEN,
        ]);
    }

    #[Route('/inscription/file/{user}', name: 'registration_file', methods: ['GET'])]
    #[IsGranted('IS_MEMBER')]
    public function registrationFile(
        GetRegistrationFile $getRegistrationFile,
        ProjectDirService $projectDir,
        User $user
    ): Response {
        if (!$user instanceof Member) {
            throw new NotFoundHttpException();
        }
        if (!$registrationFiles = $getRegistrationFile->execute($user)) {
            return $this->render('registration/unregistrable.html.twig', [
                'warning' => sprintf('Le dossier %s ne peux plus être téléchargé.', $user->getLastLicence()->getSeason()),
            ]);
        }
        $zipName = $projectDir->path('tmp', 'inscription_vtt_evasion_ludres.zip');
        if (file_exists($zipName)) {
            unlink($zipName);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipName, ZipArchive::CREATE) === true) {
            foreach ($registrationFiles as $registrationFile) {
                $zip->addFile($registrationFile, basename($registrationFile));
            }
            $zip->close();
        }

        $fileContent = file_get_contents($zipName);

        $response = new Response($fileContent);
        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            basename($zipName)
        );

        $response->headers->set('Content-Disposition', $disposition);
        $response->headers->set('Content-Type', 'application/zip');

        return $response;
    }
 
    #[Route('/inscription/notice/{registrationStep}', name: 'registration_notice', methods: ['GET'])]
    public function registrationNotice(
        RegistrationStepDtoTransformer $registrationStepDtoTransformer,
        RegistrationStep $registrationStep
    ): Response {
        if ($registrationStep->getFilename()) {
            $registrationStepDto = $registrationStepDtoTransformer->fromEntity($registrationStep);
            if ($registrationStepDto->pdfPath && file_exists($registrationStepDto->pdfPath)) {
                $fileContent = file_get_contents($registrationStepDto->pdfPath);
                $response = new Response($fileContent);
                $disposition = HeaderUtils::makeDisposition(
                    HeaderUtils::DISPOSITION_INLINE,
                    'inscription_vtt_evasion_ludres.pdf'
                );

                $response->headers->set('Content-Disposition', $disposition);
                $response->headers->set('Content-Type', 'application/pdf');

                return $response;
            }
        }
        return new Response(null, Response::HTTP_NOT_FOUND);
    }

    #[Route('/inscription/existante', name: 'registration_existing', methods: ['GET'])]
    #[IsGranted('IS_MEMBER')]
    public function registrationDownload(
        GetStatusWarning $getStatusWarning
    ): Response {
        /** @var Member $member */
        $member = $this->getUser();
        return $this->render('registration/unregistrable.html.twig', [
            'user_id' => $member->getId(),
            'warning' => $getStatusWarning->execute($member),
        ]);
    }

    #[Route('/reinscription/impossible', name: 'unregistrable_new_saison', methods: ['GET'])]
    public function unregistrableNewSeason(
        MessageService $messageService,
    ): Response {
        return $this->render('registration/unregistrable.html.twig', [
            'warning' => $messageService->getMessageById('NEW_SEASON_RE_REGISTRATION_DISABLED_MESSAGE'),
         ]);
    }

    #[Route('/inscription/school/testing/disabled', name: 'registration_scholl_testing_disabled', methods: ['GET', 'POST'], options:['expose' => true])]
    public function schollTestingDisabled(
        ParameterService $parameterService,
        ReplaceKeywordsService $replaceKeywordsService,
        Request $request,
    ): Response {
        $form = $this->createForm(FormType::class, null, [
            'action' => $request->getUri(),
            'attr' => ['data-turbo-frame' => '_top']
        ]);
        $form->handleRequest($request);
        if ($request->isMethod('POST') && $form->isSubmitted() && $form->isValid()) {
            return $this->redirectToRoute('contact', [], Response::HTTP_SEE_OTHER);
        }
        $message = $parameterService->getParameterById('SCHOOL_TESTING_REGISTRATION_MESSAGE');
    
        return $this->render('components/alert.modal.html.twig', [
            'form' => $form->createView(),
            'title' => 'Inscription école vtt',
            'message' => $replaceKeywordsService->replace($message),
            'btn_label' => 'Nous contacter',
            'icon' => 'lucide:mail',
        ]);
    }

    #[Route('/inscription/error', name: 'registration_error', methods: ['GET'])]
    public function error(
    ): Response {
        return $this->render('registration/unregistrable.html.twig', [
            'warning' => 'Une erreure s\'est produite pendant l\'enregistrement de l\'inscription.',
        ]);
    }
}
