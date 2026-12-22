<?php

namespace App\Strategies\AI;

use DomainException;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

final class CodexImageGenerator implements ImageGenerator
{
    public function generate(string $prompt): string
    {
        $home = getenv('HOME');
        if (! $home) {
            throw new DomainException('The local worker needs a home directory and a ChatGPT login.');
        }
        // Only the worker's login and system binaries are available to the CLI.
        $command = ['/usr/bin/env', '-i', 'HOME='.$home, 'PATH='.getenv('PATH'), config('product-images.binary')];
        $dir = sys_get_temp_dir().'/product-image-'.Str::uuid();
        if (! mkdir($dir, 0700)) {
            throw new DomainException('Could not create a private working directory.');
        }
        try {
            $login = Process::path($dir)->timeout(10)->run([...$command, 'login', 'status']);
            if (! $login->successful() || ! str_contains($login->output().$login->errorOutput(), 'Logged in using ChatGPT')) {
                throw new DomainException('Sign in to Codex with ChatGPT on the worker Mac and check CODEX_BINARY.');
            }
            $result = Process::path($dir)->input($prompt)->timeout(config('product-images.timeout'))->run([...$command, 'exec', '--json', '--ephemeral', '--skip-git-repo-check', '--ignore-user-config', '--ignore-rules', '--no-subagents', '--sandbox', 'read-only', '--disable', 'shell_tool', '--disable', 'unified_exec', '--disable', 'plugins', '--disable', 'apps', '-c', 'web_search="disabled"', '-c', 'forced_login_method="chatgpt"', '-']);
            if (! $result->successful()) {
                if (preg_match('/usage limit|quota exceeded|rate limit/i', $result->output().$result->errorOutput())) {
                    throw new DomainException('Codex usage limit reached. Wait for your allowance to reset.');
                }
                throw new DomainException('Codex could not generate an image. Check the local CLI and ChatGPT access.');
            }
            $thread = null;
            foreach (explode("\n", $result->output()) as $line) {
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
        } finally {
            if (is_dir($dir) && count(scandir($dir) ?: []) === 2) {
                rmdir($dir);
            }
        }
    }
}
