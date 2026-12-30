<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\ContentWidget;
use App\Form\Type\TiptapType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ContentWidgetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('text', TiptapType::class, [
                    'label' => 'Contenu',
                    'config_name' => 'full',
                    'required' => false,
                ])
            ->add('startAt', DateTimeType::class, [
                'label' => 'Date de départ',
                'attr' => [
                    'autocomplete' => 'off',
                ],
                'required' => false,
            ])
            ->add('endAt', DateTimeType::class, [
                'label' => 'Date de fin (optionnel)',
                'attr' => [
                    'autocomplete' => 'off',
                ],
                'required' => false,
            ])
            ->add('file', FileType::class, [
                'label' => 'Fichier (optionnel)',
                'mapped' => false,
                'required' => false,
                'block_prefix' => 'custom_file',
                'attr' => [
                    'accept' => '.bmp,.jpeg,.jpg,.png, .pdf',
                ],
                'row_attr' => [
                    'data-controller' => "input-file"
                ],
                'constraints' => [
                    new File([
                        'maxSize' => '2048k',
                        'mimeTypes' => [
                            'image/bmp',
                            'image/jpeg',
                            'image/png',
                            'application/pdf',
                        ],
                        'mimeTypesMessage' => 'Format image bmp, jpeg, png ou pdf autorisé',
                    ]),
                ],
            ])
            ->add('url', TextType::class, [
                'label' => 'Url du bouton (optionnel)',
                'required' => false,
            ])
            ->add('buttonLabel', TextType::class, [
                'label' => 'Libellé du bouton (optionnel)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContentWidget::class,
        ]);
    }
}
