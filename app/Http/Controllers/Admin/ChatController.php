<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Chat\LoadChat;
use App\Http\Requests\Admin\ChatRequest;
use Illuminate\Http\JsonResponse;

final class ChatController
{
    public function __invoke(ChatRequest $request, LoadChat $load): JsonResponse
    {
        return response()->json($load->execute($request))->header('Cache-Control', 'private, no-store');
    }
}
