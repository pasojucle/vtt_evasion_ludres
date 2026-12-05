<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Dto\Payload\SlideshowImagePayload;
use App\Service\UploadService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class SlideshowImageType extends AbstractType
{
    public function __construct(
        private UploadService $uploadService
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $maxSize = $this->uploadService->getMaxAllowedUploadSize();
        $builder
            ->add('uploadFile', FileType::class, [
                'label' => false,
                'attr' => [
                    'accept' => '.bmp,.jpeg,.jpg,.png',
                    'data-max-size' => $maxSize['toBytes'],
                    'data-max-size-value' => $maxSize['value'],
                    'data-upload-file-target' => 'input',
                    'class' => 'hidden',
                ],
                'constraints' => [
                    new File([
                        'maxSize' => $maxSize['toBytes'],
                        'mimeTypes' => [
                            'image/bmp',
                            'image/jpeg',
                            'image/png',
                        ],
                        'mimeTypesMessage' => 'Format image bmp, jpeg ou png autorisé',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SlideshowImagePayload::class,
        ]);
    }
}
