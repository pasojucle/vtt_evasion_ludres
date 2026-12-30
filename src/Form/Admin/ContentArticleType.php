<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\ContentArticle;
use App\Form\Type\TiptapType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ContentArticleType extends AbstractType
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
                ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContentArticle::class,
        ]);
    }
}
