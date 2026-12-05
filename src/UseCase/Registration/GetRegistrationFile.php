<?php

declare(strict_types=1);

namespace App\UseCase\Registration;

use App\Dto\DtoTransformer\RegistrationStepDtoTransformer;
use App\Dto\DtoTransformer\UserDtoTransformer;
use App\Dto\RegistrationStepDto;
use App\Dto\UserDto;
use App\Entity\Enum\DisplayModeEnum;
use App\Entity\Enum\RegistrationFormEnum;
use App\Entity\Member;
use App\Repository\ContentRepository;
use App\Repository\HistoryRepository;
use App\Repository\MembershipFeeRepository;
use App\Repository\RegistrationStepRepository;
use App\Service\HealthService;
use App\Service\PdfService;
use App\Service\ProjectDirService;
use App\Service\SeasonService;
use Twig\Environment;

class GetRegistrationFile
{
    private array $registrationDocumentSteps = [];
    private array $files = [];
    private array $allmembershipFee;

    public function __construct(
        private MembershipFeeRepository $membershipFeeRepository,
        private PdfService $pdfService,
        private UserDtoTransformer $userDtoTransformer,
        private RegistrationStepDtoTransformer $registrationStepDtoTransformer,
        private Environment $twig,
        private HealthService $healthService,
        private SeasonService $seasonService,
        private RegistrationStepRepository $registrationStepRepository,
        private ContentRepository $contentRepository,
        private HistoryRepository $historyRepository,
        private ProjectDirService $projectDir,
    ) {
    }

    public function execute(Member $member): array|false
    {
        $season = $this->seasonService->getCurrentSeason();
        $lastLicence = $member->getLastLicence();
        if ($season !== $lastLicence->getSeason()) {
            return false;
        }
        $category = $lastLicence->getCategory();
        $steps = $this->registrationStepRepository->findByCategoryAndFinal($category, $lastLicence->getState()->isYearly(), DisplayModeEnum::FILE);
        $this->allmembershipFee = $this->membershipFeeRepository->findAll();
        $this->healthService->getHealthConsents($member);

        $histories = $this->historyRepository->findBySeason($member, $season);
        $userDto = $this->userDtoTransformer->fromEntity($member, $histories);
        foreach ($steps as $step) {
            $step = $this->registrationStepDtoTransformer->fromEntity($step, $member, $userDto, 1, DisplayModeEnum::FILE);
            if (null !== $step->pdfFilename) {
                dump($step);
                $this->files[$step->outputFilename][] = [
                    'filename' => $step->pdfPath,
                    'form' => $step->form,
                    'final_render' => $step->yearlyDisplayMode,
                ];
            }

            if ($step->overviewTemplate) {
                $this->registrationDocumentSteps[$step->form->value] = $step->content;
            } elseif (null !== $step->content) {
                $this->addRegistrationStep($step, $userDto);
            }
        }
    
        $this->addRegistrationDocument($member, $userDto);

        $registrationFiles = [];
        foreach (RegistrationStepDto::OUTPUT_FILENAMES as $key => $outputFilename) {
            $fileTmp = $this->projectDir->path('tmp', $outputFilename);
            $registrationFiles[] = $this->pdfService->joinPdf($this->files[$key], $member, $key, $fileTmp);
        }
        
        return $registrationFiles;
    }

    private function addRegistrationStep(RegistrationStepDto $step, UserDto $userDto)
    {
        $html = null;
        if (RegistrationFormEnum::NONE !== $step->form) {
            $form = $step->formObject;
            $html = $this->twig->render('registration/registrationPdf.html.twig', [
                'user' => $userDto,
                'all_membership_fee' => $this->allmembershipFee,
                'membership_fee_content' => $this->contentRepository->findOneByRoute('registration_membership_fee')?->getContent(),
                'progress' => ['current' => $step],
                'form' => $form?->createView(),
                'media' => DisplayModeEnum::FILE,
                'template' => $step->template,
                'check_img' => base64_encode(file_get_contents($this->projectDir->path('logos', 'check-square-regular.png'))),
            ]);
        } else {
            $html = $step->content;
        }

        if (null !== $html) {
            $pdfFilepath = $this->pdfService->makePdf($html, $step->title);
            $this->files[$step->outputFilename][] = [
                'filename' => $pdfFilepath,
                'form' => $step->form,
            ];
        }
    }

    private function addRegistrationDocument(Member $userEntity, UserDto $userDto)
    {
        if (!empty($this->registrationDocumentSteps)) {
            $registration = $this->twig->render('registration/registrationPdf.html.twig', [
                'user' => $userDto,
                'user_entity' => $userEntity,
                'registration_document_steps' => $this->registrationDocumentSteps,
                'licence' => $userDto->lastLicence,
                'media' => DisplayModeEnum::FILE,
                'check_img' => base64_encode(file_get_contents($this->projectDir->path('logos', 'check-square-regular.png'))),
            ]);
            $pdfFilepath = $this->pdfService->makePdf($registration, 'registration_temp');

            array_unshift($this->files[RegistrationStepDto::OUTPUT_FILENAME_CLUB], [
                'filename' => $pdfFilepath,
                'form' => null,
            ]);
        }
    }
}
