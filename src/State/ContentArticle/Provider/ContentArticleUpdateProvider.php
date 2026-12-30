<?php

declare(strict_types=1);

namespace App\State\ContentArticle\Provider;

use App\Core\Contract\Provider\FormComponentProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\View\SheetView;
use App\Entity\ContentArticle;

/**
 * @implements FormComponentProviderInterface<ContentArticle
>
 */
class ContentArticleUpdateProvider implements FormComponentProviderInterface
{
    public function getView(object $data, ?HandlerContext $context = null): SheetView
    {
        $action = 'Modifier';

        return new SheetView(
            title: sprintf('%s un article', $action),
            description: sprintf('%s un article en définissant le titre, le texte', $action),
            action: $action,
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
