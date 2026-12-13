<?php

declare(strict_types=1);

namespace App\Service\Filter;

use App\Core\Contract\Filter\AdvancedFilterFlields;
use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Filter\FilterFieldConfig;
use App\Dto\Filter\RegistrationStepGroupFilter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class RegistrationStepGroupFilterConfig implements FilterConfigInterface
{
    public function getRouteName(): string
    {
        return 'admin_registration_step_group_list';
    }

    public function supports(string $route): bool
    {
        return $route === $this->getRouteName();
    }

    public function getEventSubscriber(): ?EventSubscriberInterface
    {
        return null;
    }
    
    public function isPaginated(): bool
    {
        return true;
    }

    public function getFields(): array
    {
        return [
            new FilterFieldConfig(
                name: 'title',
                type: TextType::class,
                options: [
                    'label' => false,
                    'required' => false,
                    'attr' => [
                        'placeholder' => 'Nom',
                        'data-action' => 'input->filter#submit'
                    ],
                ],
            )
        ];
    }

    public function getAdvancedFields(): array
    {
        return [
            AdvancedFilterFlields::createItemsPerPageField(),
        ];
    }

    public function getDataClass(): ?string
    {
        return RegistrationStepGroupFilter::class;
    }
}
