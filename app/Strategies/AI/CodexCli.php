<?php

namespace App\Strategies\AI;

use DomainException;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

final class CodexCli
{
    public function run(string $prompt, int $timeout, ?array $schema = null): string
    {
        $home = getenv('HOME');
        if (! $home) {
            throw new DomainException('The local worker needs a home directory and a ChatGPT login.');
        }
        // Only the worker's login and system binaries are available to the CLI.
        $command = ['/usr/bin/env', '-i', 'HOME='.$home, 'PATH='.getenv('PATH'), config('product-images.binary')];
        $dir = sys_get_temp_dir().'/codex-'.Str::uuid();
        if (! mkdir($dir, 0700)) {
            throw new DomainException('Could not create a private working directory.');
        }
        try {
            $login = Process::path($dir)->timeout(10)->run([...$command, 'login', 'status']);
            if (! $login->successful() || ! str_contains($login->output().$login->errorOutput(), 'Logged in using ChatGPT')) {
                throw new DomainException('Sign in to Codex with ChatGPT on the worker Mac and check CODEX_BINARY.');
            }
            $options = [];
            if ($schema !== null) {
                file_put_contents($dir.'/output.json', json_encode($schema, JSON_THROW_ON_ERROR));
                $options = ['--output-schema', $dir.'/output.json'];
            }
            $result = Process::path($dir)->input($prompt)->timeout($timeout)->run([...$command, 'exec', ...$options, '--json', '--ephemeral', '--skip-git-repo-check', '--ignore-user-config', '--ignore-rules', '--no-subagents', '--sandbox', 'read-only', '--disable', 'shell_tool', '--disable', 'unified_exec', '--disable', 'plugins', '--disable', 'apps', '-c', 'web_search="disabled"', '-c', 'forced_login_method="chatgpt"', '-']);
            if (! $result->successful()) {
                if (preg_match('/usage limit|quota exceeded|rate limit/i', $result->output().$result->errorOutput())) {
                    throw new DomainException('Codex usage limit reached. Wait for your allowance to reset.');
                }
                throw new DomainException('Codex could not complete this request. Check the local CLI and ChatGPT access.');
            }

            return $result->output();
        } finally {
            if (is_file($dir.'/output.json')) {
                unlink($dir.'/output.json');
            }
            if (is_dir($dir) && count(scandir($dir) ?: []) === 2) {
                rmdir($dir);
            }
        }
    }
}
