<?php

declare(strict_types=1);

namespace App\Mapper;

use App\Dto\View\UploadFileView;
use App\Entity\Interface\UploadableInterface;
use App\Service\FileLocation\DefaultFileLocation;
use App\Service\FileLocation\FileLocationResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class MediaMapper
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private FileLocationResolver $location,
        private DefaultFileLocation $defaultFileLocation,
    ) {
    }
    public function mapToView(UploadableInterface $entity, ?string $label = null): UploadFileView
    {
        [$directoy, $filename] = $entity->getFilename()
            ? [$this->location->resolve($entity)->getBaseDirectoryName(), $entity->getFilename()]
            : [$this->defaultFileLocation->getBaseDirectoryName(), 'camera.jpg'];

        return new UploadFileView(
            alt: $entity->__toString(),
            filename: $entity->getFilename(),
            filePath: $this->urlGenerator->generate('get_data_file', [
                'directory' => $directoy,
                'filename' => $filename,
            ]),
            label: $label,
        );
    }
}
