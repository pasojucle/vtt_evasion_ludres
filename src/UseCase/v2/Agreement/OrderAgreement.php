<?php

declare(strict_types=1);

namespace App\UseCase\v2\Agreement;

use App\Entity\Agreement;
use App\Repository\Interface\AgreementRepositoryInterface;
use App\Service\OrderByService;

class OrderAgreement
{
    public function __construct(
        private AgreementRepositoryInterface $agreementRepository,
        private OrderByService $orderByService
    ) {
    }

    public function __invoke(array $reordoredIds): void
    {
        $entities = $this->agreementRepository->findByIds($reordoredIds);

        $this->orderByService->reorder($reordoredIds, $entities);

        $this->agreementRepository->flush();
    }
}
