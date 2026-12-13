<?php

declare(strict_types=1);

namespace App\State\RegistrationStepGroup\Provider;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Contract\Provider\ListProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\Filter\AbstractFilter;
use App\Dto\Filter\RegistrationStepGroupFilter;
use App\Dto\View\ListView;
use App\Mapper\RegistrationStepGroup\RegistrationStepGroupListMapper;
use App\Repository\RegistrationStepGroupRepository;
use App\Service\PaginatorService;
use Doctrine\ORM\QueryBuilder;

/**
 * @implements ListProviderInterface<RegistrationStepGroupFilter>
 */
class RegistrationStepGroupListProvider implements ListProviderInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private RegistrationStepGroupRepository $registrationStepGroupRepository,
        private RegistrationStepGroupListMapper $mapper,
        private PaginatorService $paginator,
    ) {
    }

    public function getCollection(AbstractFilter $filter, FilterConfigInterface $filterConfig, HandlerContext $context): ListView
    {
        $qb = $this->getQueryBuilder($filter);

        $entities = $this->paginator->paginate(
            $qb,
            $context->page,
            $filter->itemsPerPage ?? PaginatorService::PAGINATOR_PER_PAGE
        );

        return $this->mapper->mapToView(
            $entities,
            $context,
            $filter,
            $filterConfig,
        );
    }


    private function getQueryBuilder(RegistrationStepGroupFilter $filter): QueryBuilder
    {
        $qb = $this->registrationStepGroupRepository->getRegistrationStepGroupQuery();

        if ($filter->title) {
            $this->registrationStepGroupRepository->filterName($qb, $filter->title);
        }

        return $qb;
    }
}
