<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\GenerateProductImageRequest;
use App\Jobs\GenerateProductImageJob;
use App\Models\ProductImageGeneration;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductImageController
{
    public function store(GenerateProductImageRequest $request): JsonResponse
    {
        $id = $request->user()->id;

        return DB::transaction(function () use ($id, $request) {
            User::whereKey($id)->lockForUpdate()->firstOrFail();
            $active = ProductImageGeneration::where('user_id', $id)->whereIn('status', ['pending', 'processing']);
            (clone $active)->where('updated_at', '<', now()->subSeconds(config('product-images.timeout') + 60))->update(['status' => 'failed', 'error' => 'Worker timed out.']);
            abort_if($active->exists(), 409, 'An image is already being generated.');
            $item = ProductImageGeneration::create(['user_id' => $id, 'status' => 'pending', 'expires_at' => now()->addDay()]);
            GenerateProductImageJob::dispatch($item->id, $request->validated('prompt'));

            return response()->json(['id' => $item->id, 'status' => 'pending'], 202);
        });
    }

    private function authorizePreview(Request $request, ProductImageGeneration $generation): void
    {
        abort_unless($request->user()->id === $generation->user_id && $generation->expires_at->isFuture(), 404);
    }

    public function show(Request $request, ProductImageGeneration $generation): JsonResponse
    {
        $this->authorizePreview($request, $generation);

        return response()->json($generation->only('id', 'status', 'error'))->header('Cache-Control', 'no-store');
    }

    public function preview(Request $request, ProductImageGeneration $generation): StreamedResponse
    {
        $this->authorizePreview($request, $generation);
        abort_unless($generation->status === 'completed' && $generation->path && Storage::disk('local')->exists($generation->path), 404);

        return Storage::disk('local')->response($generation->path, null, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    public function destroy(Request $request, ProductImageGeneration $generation): Response
    {
        $this->authorizePreview($request, $generation);
        $generation->discard();

        return response()->noContent();
    }
}
