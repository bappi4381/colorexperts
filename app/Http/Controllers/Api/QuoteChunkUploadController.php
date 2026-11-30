<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\QuoteUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class QuoteChunkUploadController extends Controller
{
    public function init(Request $request, QuoteUploadService $uploads): JsonResponse
    {
        $validated = $request->validate([
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1'],
        ]);

        $division = Division::query()->findOrFail($validated['division_id']);

        $result = $uploads->init(
            $division,
            $validated['filename'],
            (int) $validated['size'],
        );

        return response()->json($result);
    }

    public function chunk(Request $request, string $uuid, QuoteUploadService $uploads): JsonResponse
    {
        $validated = $request->validate([
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1'],
            'chunk' => ['required', 'file'],
        ]);

        if (! str($uuid)->isUuid()) {
            throw ValidationException::withMessages([
                'uuid' => 'Invalid upload id.',
            ]);
        }

        $meta = $uploads->appendChunk(
            $uuid,
            (int) $validated['chunk_index'],
            (int) $validated['total_chunks'],
            $validated['chunk'],
        );

        return response()->json([
            'uuid' => $uuid,
            'completed' => (bool) ($meta['completed'] ?? false),
            'chunks_received' => count($meta['chunks_received'] ?? []),
            'total_chunks' => (int) ($meta['total_chunks'] ?? $validated['total_chunks']),
        ]);
    }
}
