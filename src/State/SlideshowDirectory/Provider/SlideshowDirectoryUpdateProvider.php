<?php

declare(strict_types=1);

namespace App\State\SlideshowDirectory\Provider;

use App\Core\Contract\Provider\FormComponentProviderInterface;
use App\Core\Contract\Provider\InputInitializerInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\View\SheetView;
use App\Entity\SlideshowDirectory;
use DateTimeImmutable;

/**
 * @implements FormComponentProviderInterface<SlideshowDirectory>
 * @implements InputInitializerInterface<SlideshowDirectory>
*/
class SlideshowDirectoryUpdateProvider implements FormComponentProviderInterface, InputInitializerInterface
{
    public function getView(object $data, ?HandlerContext $context = null): SheetView
    {
        $action = $data->getId() ? 'Modifier' : 'Ajouter';
        return new SheetView(
            title: 'Répertoire',
            description: sprintf('%s un répertoire du diaporama.', $action),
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

    public function setDefaultValues(object $data): object
    {
        if (null === $data->getCreatedAt()) {
            $data->setCreatedAt(new DateTimeImmutable());
        }

        return $data;
    }
}
