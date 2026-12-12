<?php

declare(strict_types=1);

namespace App\Service\Filter;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Filter\FilterFieldConfig;
use App\Dto\Enum\RegistrationOutput;
use App\Dto\Enum\RegistrationType;
use App\Dto\Filter\RegistrationStepFilter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

class RegistrationStepFilterConfig implements FilterConfigInterface
{
    public function getRouteName(): string
    {
        return 'admin_registration_step_list';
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
                name: 'type',
                type: EnumType::class,
                options: [
                    'label' => false,
                    'class' => RegistrationType::class,
                    'attr' => [
                        'data-action' => 'change->filter#submit'
                    ],
                ],
            )
        ];
    }

    public function getAdvancedFields(): array
    {
        return [
            new FilterFieldConfig(
                name: 'output',
                type: EnumType::class,
                options: [
                    'label' => 'Rendu',
                    'class' => RegistrationOutput::class,
                    'required' => false,
                    'row_attr' => ['class' => 'not-last:border-border not-last:border-b not-last:pb-4'],
                ],
            ),
        ];
    }

    public function getDataClass(): ?string
    {
        return RegistrationStepFilter::class;
    }
}
