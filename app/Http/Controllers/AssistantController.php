<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\LocalArticleAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function summary(Request $request, LocalArticleAssistant $assistant): JsonResponse
    {
        abort_unless($request->user()->hasRole('admin', 'editor', 'author'), 403);
        $data = $request->validate(['body' => ['required', 'string', 'min:80', 'max:100000']]);

        return response()->json(['summary' => $assistant->summarize($data['body'])]);
    }

    public function suggestions(Request $request, LocalArticleAssistant $assistant): JsonResponse
    {
        abort_unless($request->user()->hasRole('admin', 'editor', 'author'), 403);
        $data = $request->validate(['title' => ['nullable', 'string', 'max:180'], 'body' => ['required', 'string', 'min:50', 'max:100000']]);

        return response()->json($assistant->suggest($data['title'] ?? '', $data['body']));
    }

    public function ask(Request $request, Post $post, LocalArticleAssistant $assistant): JsonResponse
    {
        abort_unless($post->status === 'published', 404);
        $data = $request->validate(['question' => ['required', 'string', 'min:4', 'max:500']]);

        return response()->json(['answer' => $assistant->explain($post, $data['question']), 'source' => $post->title]);
    }
}
