<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskRequest;
use App\Rag\QuestionAnswerer;
use Illuminate\Http\JsonResponse;

class AskController extends Controller
{
    public function __invoke(AskRequest $request, QuestionAnswerer $answerer): JsonResponse
    {
        $ids = $request->validated('document_ids');

        return response()->json(
            $answerer->ask($request->validated('question'), $ids === null ? null : array_map('intval', $ids))->toArray()
        );
    }
}
