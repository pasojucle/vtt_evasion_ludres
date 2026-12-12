<?php

declare(strict_types=1);

namespace App\State\BoardRole\Provider;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Contract\Provider\ListProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\Filter\AbstractFilter;
use App\Dto\Filter\BoardRoleFilter;
use App\Dto\View\ListView;
use App\Mapper\BoardRole\BoardRoleListMapper;
use App\Repository\BoardRoleRepository;
use App\Service\PaginatorService;
use Doctrine\ORM\QueryBuilder;

class BoardRoleListProvider implements ListProviderInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private BoardRoleRepository $boardRoleRepository,
        private PaginatorService $paginator,
        private BoardRoleListMapper $mapper,
    ) {
    }

    public function getCollection(AbstractFilter $filter, FilterConfigInterface $filterConfig, ?HandlerContext $context): ListView
    {
        /** @var BoardRoleFilter $filter */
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
            $filterConfig
        );
    }

    private function getQueryBuilder(BoardRoleFilter $filter): QueryBuilder
    {
        $qb = $this->boardRoleRepository->getBoardRoleQuery();

        if ($filter->name) {
            $this->boardRoleRepository->filterName($qb, $filter->name);
        }

        if ($filter->sort) {
            $this->boardRoleRepository->filterSortByName($qb, $filter->sort);
        } else {
            $this->boardRoleRepository->filterSortByOrder($qb);
        }
    
        if (!$filter->showDeleted) {
            $this->boardRoleRepository->filterActive($qb);
        }

        return $qb;
    }
}
