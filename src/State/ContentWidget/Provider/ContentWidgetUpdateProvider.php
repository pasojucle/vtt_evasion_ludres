<?php

declare(strict_types=1);

namespace App\State\ContentWidget\Provider;

use App\Core\Contract\Provider\FormComponentProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\View\ContentWidget\Tab\TabMainView;
use App\Dto\View\SheetFormWrapperView;
use App\Dto\View\SheetTabsView;
use App\Dto\View\TabMediaView;
use App\Dto\View\TabView;
use App\Entity\ContentWidget;
use App\Mapper\MediaMapper;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements FormComponentProviderInterface<ContentWidget
>
 */
class ContentWidgetUpdateProvider implements FormComponentProviderInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private MediaMapper $mediaMapper,
    ) {
    }

    public function getView(object $data, ?HandlerContext $context = null): SheetFormWrapperView
    {
        $action = 'Modifier';
        $type = $data->getType()->trans($this->translator);
        $currentTab = $context->tab;

        return new SheetFormWrapperView(
            title: sprintf('%s un %s', $action, $type),
            description: sprintf('%s un %s en définissant le titre, le texte, la période, une image...', $action, $type),
            action: $action,
            frameId: sprintf('product-update-%s', $data->getId() ?? ''),
            formView: new SheetTabsView([
                new TabView(
                    title: 'Général',
                    index: 1,
                    isActive: 1 === $currentTab,
                    icon: 'lucide:info',
                    view: new TabMainView(),
                ),
                new TabView(
                    title: 'Médias',
                    index: 4,
                    isActive: 4 === $currentTab,
                    icon: 'lucide:image',
                    view: new TabMediaView(
                        tabId: 'conten-widget-media',
                        uploadFile:$this->mediaMapper->mapToView($data),
                    )
                ),
            ]),
        );
    }

    public function getFormOptions(object $data, ?HandlerContext $context = null): array
    {
        return [
            'attr' => [
                'data-action' => 'turbo:submit-end->sheet#handleFormSubmit',
                'data-turbo-frame' => '_top',
            ],
        ];
    }
}
