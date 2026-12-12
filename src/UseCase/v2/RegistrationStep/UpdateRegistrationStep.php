<?php

declare(strict_types=1);

namespace App\UseCase\v2\RegistrationStep;

use App\Entity\RegistrationStep;
use App\Repository\Interface\RegistrationStepRepositoryInterface;
use App\Service\UploadService;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UpdateRegistrationStep
{
    public function __construct(
        private RegistrationStepRepositoryInterface $registrationStepRepository,
        private UploadService $uploadService,
    ) {
    }

    public function __invoke(RegistrationStep $registrationStep, ?UploadedFile $pdfFile): void
    {
        if ($pdfFile) {
            $filename = $this->uploadService->uploadFile($pdfFile, $registrationStep);
            if (null !== $filename) {
                $registrationStep->setFilename($filename);
            }
        }

        if (null === $registrationStep->getOrderBy()) {
            $order = $this->registrationStepRepository->findNexOrderByGroup($registrationStep->getRegistrationStepGroup());
            $registrationStep->setOrderBy($order);
        }

        $this->registrationStepRepository->save($registrationStep);
    }
}
