<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\CheckTypoRequest;
use App\Http\Requests\Ai\CompleteFindingsRequest;
use App\Services\Ai\AiFindingCompletionService;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function checkTypo(CheckTypoRequest $request, AiFindingCompletionService $service): JsonResponse
    {
        $result = $service->checkTypo($request->validated()['text']);

        return response()->json($result['payload'], $result['status']);
    }

    public function completeFindings(CompleteFindingsRequest $request, AiFindingCompletionService $service): JsonResponse
    {
        $result = $service->completeFindings($request->validated()['text']);

        return response()->json($result['payload'], $result['status']);
    }
}
