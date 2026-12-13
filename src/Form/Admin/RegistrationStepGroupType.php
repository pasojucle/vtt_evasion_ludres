<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\RegistrationStepGroup;
use App\State\LucideIconProvider;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegistrationStepGroupType extends AbstractType
{
    public function __construct(
        private LucideIconProvider $lucideIconProvider,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $iconChoices = $this->lucideIconProvider->getIconChoices();

        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'row_attr' => ['class' => 'not-last:border-border not-last:border-b not-last:pb-4'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegistrationStepGroup::class,
        ]);
    }
}
