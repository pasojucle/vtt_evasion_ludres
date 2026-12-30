<?php

declare(strict_types=1);

namespace App\Core\Contract\Provider;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Contract\View\ListViewInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Filter\AbstractFilter;

/**
 * @template TFilter of AbstractFilter
 */
interface ListStreamProviderInterface extends ListFilteredProviderInterface
{
    /**
     * @param TFilter $filter
     * @param FilterConfigInterface $filterConfig
     * @param HandlerContext $context
     */
    public function getStreamCollection(
        AbstractFilter $filter,
        FilterConfigInterface $filterConfig,
        HandlerContext $context,
    ): ListViewInterface;
}
