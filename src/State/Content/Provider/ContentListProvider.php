<?php

declare(strict_types=1);

namespace App\State\Content\Provider;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Contract\Provider\FilterInitializerInterface;
use App\Core\Contract\Provider\ListProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\Filter\AbstractFilter;
use App\Dto\Filter\ContentFilter;
use App\Dto\View\ListView;
use App\Mapper\Content\ContentListMapper;
use App\Repository\ContentRepository;
use App\Service\PaginatorService;
use Doctrine\ORM\QueryBuilder;

class ContentListProvider implements ListProviderInterface, FilterInitializerInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private ContentRepository $contentRepository,
        private PaginatorService $paginator,
        private ContentListMapper $mapper,
    ) {
    }

    public function getCollection(AbstractFilter $filter, FilterConfigInterface $filterConfig, ?HandlerContext $context): ListView
    {
        /** @var ContentFilter $filter */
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

    /**
     * @param ContentFilter $filter
     */
    public function initializeFilters(AbstractFilter $filter, ?HandlerContext $context): void
    {
        $filter->setDefaultOrder('ASC');
    }

    private function getQueryBuilder(ContentFilter $filter): QueryBuilder
    {
        $qb = $this->contentRepository->getContentQuery();

        if ($filter->title) {
            $this->contentRepository->filterTitle($qb, $filter->title);
        }

        if ($filter->sort) {
            $this->contentRepository->filterSortByName($qb, $filter->sort);
        }

        return $qb;
    }
}
