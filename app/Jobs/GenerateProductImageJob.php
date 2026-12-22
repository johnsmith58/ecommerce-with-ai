<?php

namespace App\Jobs;

use App\Actions\AI\GenerateProductImage;
use App\Models\ProductImageGeneration;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class GenerateProductImageJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public bool $failOnTimeout = true;

    public function __construct(public string $id, private string $prompt)
    {
        $this->timeout = config('product-images.timeout') + 30;
        $this->onQueue('product-images');
    }

    public function handle(GenerateProductImage $generate): void
    {
        $query = ProductImageGeneration::whereKey($this->id);
        if (! (clone $query)->where('status', 'pending')->where('expires_at', '>', now())->update(['status' => 'processing'])) {
            return;
        }
        $item = $query->first();
        if (! $item) {
            return;
        }
        $path = 'generated-products/'.$this->id.'.jpg';
        try {
            if (! User::find($item->user_id)?->can('generate-product-image')) {
                throw new DomainException('Generation is disabled for this account.');
            }
            // A discarded request may still be running in the CLI on a second worker.
            $bytes = Cache::lock('product-image:'.$item->user_id, $this->timeout)
                ->get(fn () => $generate->execute($this->prompt));
            if ($bytes === false) {
                throw new DomainException('Another image is still generating. Wait for it to finish.');
            }
            if (! Storage::disk('local')->put($path, $bytes)) {
                throw new DomainException('Could not store the preview.');
            }
            if (! $query->where('status', 'processing')->update(['status' => 'completed', 'path' => $path])) {
                Storage::disk('local')->delete($path);
            }
        } catch (Throwable $e) {
            $this->failGeneration($e instanceof DomainException ? $e->getMessage() : 'Generation failed or timed out. Check the local worker.');
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->failGeneration('The image worker stopped. Please try again.');
    }

    private function failGeneration(string $error): void
    {
        ProductImageGeneration::whereKey($this->id)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed', 'error' => $error]);
    }
}
