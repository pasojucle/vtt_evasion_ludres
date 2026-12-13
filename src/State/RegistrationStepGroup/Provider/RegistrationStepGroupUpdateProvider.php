<?php

declare(strict_types=1);

namespace App\State\RegistrationStepGroup\Provider;

use App\Core\Contract\Provider\FormComponentProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Dto\View\SheetView;
use App\Entity\RegistrationStepGroup;

/**
 * @implements FormComponentProviderInterface<RegistrationStepGroup>
 */
class RegistrationStepGroupUpdateProvider implements FormComponentProviderInterface
{
    public function getView(object $data, ?HandlerContext $context = null): SheetView
    {
        $action = $data->getId() ? 'Modifier' : 'Ajouter';
        return new SheetView(
            title: 'Étape d\'inscription',
            description: sprintf('%s une étape d\'inscription.', $action),
            action: $action,
        );
    }

    public function getFormOptions(object $data, ?HandlerContext $context = null): array
    {
        return [
            'attr' => [
                'data-action' => 'turbo:submit-end->sheet#handleFormSubmit',
                'data-turbo-frame' => '_top'
            ],
        ];
    }
}
