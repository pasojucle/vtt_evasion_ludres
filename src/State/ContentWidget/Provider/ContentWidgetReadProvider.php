<?php

declare(strict_types=1);

namespace App\State\ContentWidget\Provider;

use App\Core\Contract\Provider\FilterInitializerInterface;
use App\Core\Contract\Provider\ListLoadMoreProviderInterface;
use App\Core\Dto\FlashMessage;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\Filter\AbstractFilter;
use App\Dto\Filter\ContentWidgetFilter;
use App\Dto\View\ListLoadMoreView;
use App\Dto\View\SheetView;
use App\Entity\Content;
use App\Mapper\ContentWidget\ContentWidgetListMapper;
use App\Repository\ContentWidgetRepository;
use App\Service\PaginatorService;
use Doctrine\ORM\QueryBuilder;

/**
 * @implements ListLoadMoreProviderInterface<ContentWidgetFilter>
 */
class ContentWidgetReadProvider implements ListLoadMoreProviderInterface, FilterInitializerInterface
{
    use FilterHydratorTrait;

    public function __construct(
        private ContentWidgetListMapper $widgetListMapper,
        private PaginatorService $paginator,
        private ContentWidgetRepository $contentWidgetRepository,
    ) {
    }

    public function getView(object $data, ?HandlerContext $context = null): SheetView
    {
        return new SheetView(
            title: 'Filtrer',
            description: 'Modifier le filtre de recherche',
            action: 'Modifier'
        );
    }

    public function getFormOptions(object $data, ?HandlerContext $context = null): array
    {
        return [
            'attr' => [
                'data-controller' => 'form-modifier',
            ],
        ];
    }

    /**
     * @param ContentWidgetFilter $filter
     */
    public function initializeFilters(AbstractFilter $filter, ?HandlerContext $context): void
    {
        $filter->setDefaultContent($context->parent);
    }


    public function getStreamView(object $data, ?FlashMessage $flashMessage = null, ?HandlerContext $context = null): ListLoadMoreView
    {
        $currentPage = $context->page;
        $content = $context->parent;
        $filterConfig = $this->getFilterConfig('admin_content_widget_filter');

        $qb = $this->getQueryBuilder($data, $content);

        return $this->widgetListMapper->mapToView(
            content: $content,
            filter: $data,
            filterConfig: $filterConfig,
            paginatedWidgets: $this->paginator->paginate(
                $qb,
                $currentPage,
                PaginatorService::PAGINATOR_PER_PAGE
            ),
            context: $context,
        );
    }

    private function getQueryBuilder(ContentWidgetFilter $filter, Content $content): QueryBuilder
    {
        $qb = $this->contentWidgetRepository->getContentWidgetQuery();

        if ($filter->title) {
            $this->contentWidgetRepository->filterTitle($qb, $filter->title);
        }

        if (true !== $filter->disabled) {
            $this->contentWidgetRepository->filterEnabled($qb);
        }

        if ($filter->startAt && $filter->endAt) {
            $this->contentWidgetRepository->filterPeriod($qb, $filter->startAt, $filter->endAt);
        };

        if ($filter->type) {
            $this->contentWidgetRepository->filterType($qb, $filter->type);
        }
        
        return $qb;
    }
}
