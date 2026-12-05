<?php

declare(strict_types=1);

namespace App\State\SlideshowDirectory\Processor;

use App\Core\Contract\PayloadInterface;
use App\Core\Contract\Processor\JsonProcessorInterface;
use App\Core\Dto\ActionPayload;
use App\Core\Dto\HandlerContext;
use App\Core\Dto\JsonProcessorResult;
use App\UseCase\v2\Slideshow\UploadSlideshowImage;

/**
 * @implements JsonProcessorInterface<ActionPayload>
 */
class SlideshowDirectoryProcessor implements JsonProcessorInterface
{
    public function __construct(
        private UploadSlideshowImage $uploadSlideshowImage,
    ) {
    }

    public function process(PayloadInterface $payload, ?HandlerContext $context = null): JsonProcessorResult
    {
        $slideshowImagePayload = $payload->data;
        $slideshowDirectory = $slideshowImagePayload->directory;

        $totalUploads = ($this->uploadSlideshowImage)($slideshowDirectory, $payload->files);

        return new JsonProcessorResult(
            success: true,
            data: ['errorCode' => 0, 'message' => sprintf('%d image(s) traitée(s)', $totalUploads)]
        );
    }
}
