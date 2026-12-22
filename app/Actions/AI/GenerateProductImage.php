<?php

namespace App\Actions\AI;

use App\Strategies\AI\ImageGenerator;
use DomainException;

final class GenerateProductImage
{
    public function __construct(private ImageGenerator $generator, private BuildProductImagePrompt $builder) {}

    public function execute(string $prompt): string
    {
        $bytes = $this->generator->generate($this->builder->execute($prompt));
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 12000000) {
            throw new DomainException('Invalid generated image.');
        }
        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            throw new DomainException('Unable to decode the generated image.');
        }
        $scale = min(1, 1536 / max($info[0], $info[1]));
        $width = max(1, (int) ($info[0] * $scale));
        $height = max(1, (int) ($info[1] * $scale));
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        foreach ([90, 78, 62] as $quality) {
            ob_start();
            try {
                imagejpeg($image, null, $quality);
                $jpeg = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if ($jpeg && strlen($jpeg) <= 1000000) {
                return $jpeg;
            }
        }
        throw new DomainException('Image exceeds the upload limit.');
    }
}
