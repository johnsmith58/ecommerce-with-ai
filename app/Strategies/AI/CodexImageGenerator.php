<?php

namespace App\Strategies\AI;

use DomainException;
use Illuminate\Support\Str;

final class CodexImageGenerator implements ImageGenerator
{
    public function __construct(private CodexCli $cli) {}

    public function generate(string $prompt): string
    {
        $output = $this->cli->run($prompt, config('product-images.timeout'));
        $home = getenv('HOME');
        $thread = null;
        foreach (explode("\n", $output) as $line) {
            $event = json_decode($line, true);
            if (($event['type'] ?? null) === 'thread.started') {
                $thread = $event['thread_id'] ?? null;
            }
        }
        if (! is_string($thread) || ! Str::isUuid($thread)) {
            throw new DomainException('Codex did not return a generation ID.');
        }
        $root = $home.'/.codex/generated_images';
        $folder = $root.'/'.$thread;
        $paths = glob($folder.'/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
        if (count($paths) !== 1 || is_link($folder) || is_link($paths[0]) || ! is_file($paths[0]) || filesize($paths[0]) > 20000000) {
            throw new DomainException('No usable image returned. Check image generation support in Codex.');
        }
        $bytes = file_get_contents($paths[0]);
        if ($bytes === false) {
            throw new DomainException('Could not read generated image.');
        }
        unlink($paths[0]);

        return $bytes;
    }
}
