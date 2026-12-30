<?php

declare(strict_types=1);

namespace App\State\Content\Provider;

use App\Core\Contract\Provider\ComponentProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\Enum\ColorVariant;
use App\Dto\Enum\Size;
use App\Dto\View\LinkView;
use App\Dto\View\TabFrameView;
use App\Dto\View\TabView;
use App\Dto\View\TabWrapperView;
use App\Entity\Content;
use App\Entity\Enum\ContentWidgetType;
use App\Mapper\Content\TabHeaderMapper;
use App\Service\UrlContextService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ComponentProviderInterface<Content>
 */
class ContentReadProvider implements ComponentProviderInterface
{
    public function __construct(
        private TabHeaderMapper $tabHeaderMapper,
        private UrlContextService $urlContext,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
    ) {
    }

    public function getView(object $data, ?HandlerContext $context = null): TabWrapperView
    {
        $id = $data->getId();
        $currentTab = $context->tab;

        $tabs = [];

        if ('home' === $data->getId()) {
            $type = ContentWidgetType::FLASH;
            $title = $type->title($this->translator);

            $tabs[] = new TabView(
                title: $title,
                icon: 'lucide:zap',
                view: new TabFrameView(
                    id: sprintf('widgets-%s-%s', $type->value, $id),
                    title: $title,
                    url: $this->urlGenerator->generate('admin_content_widget_list', ['content' => $id, 'type' => ContentWidgetType::FLASH->value]),
                    skeleton: TabFrameView::SKELETON_LIST_FILTERED,
                ),
                index: 1,
                isActive: 1 === $currentTab,
            );

            $type = ContentWidgetType::TEXT;
            $title = $type->trans($this->translator);
            $tabs[] = new TabView(
                title: $title,
                icon: 'lucide:square-text',
                view: new TabFrameView(
                    id: sprintf('widgets-%s-%s', $type->value, $id),
                    title: $title,
                    url: $this->urlGenerator->generate('admin_content_widget_list', ['content' => $id, 'type' => ContentWidgetType::TEXT->value]),
                    skeleton: TabFrameView::SKELETON_LIST_FILTERED,
                ),
                index: 2,
                isActive: 2 === $currentTab,
            );
        } else {
            $tabs[] = new TabView(
                title: 'Contenu',
                icon: 'lucide:square-text',
                view: new TabFrameView(
                    id: sprintf('articles-%s', $id),
                    title: 'Articles',
                    url: $this->urlGenerator->generate('admin_content_article_list', ['content' => $id]),
                ),
                index: 1,
                isActive: 1 === $currentTab,
            );
        }

        $index = count($tabs) + 1;

        $tabs[] = new TabView(
            title: 'Médias',
            icon: 'lucide:image',
            view: new TabFrameView(
                id: sprintf('backgrounds-%s', $id),
                title: 'Médias',
                url: $this->urlGenerator->generate('admin_content_background_list', ['content' => $id]),
                skeleton: TabFrameView::SKELETON_CARDS,
            ),
            index: $index,
            isActive: $index === $currentTab,
        );

        return new TabWrapperView(
            name: sprintf('content-%s', $data->getId()),
            title: $data->getTitle(),
            header: $this->tabHeaderMapper->mapToView($data),
            tabs: $tabs,
            fallback: new LinkView(
                url: $this->urlContext->decodeUrl($context->encodedFallback),
                variant: ColorVariant::GOST,
                icon: 'lucide:chevron-left',
                size: Size::SM,
                label: 'Retour',
            ),
        );
    }
}
