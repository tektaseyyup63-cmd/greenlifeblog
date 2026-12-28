<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Str;

class LocalArticleAssistant
{
    public function summarize(string $text, int $sentences = 3): string
    {
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = preg_split('/(?<=[.!?])\s+/u', trim(preg_replace('/\s+/u', ' ', $plain))) ?: [];
        $selected = array_slice(array_values(array_filter($parts, fn (string $part): bool => mb_strlen($part) > 25)), 0, max(1, min(5, $sentences)));

        return implode(' ', $selected) ?: Str::limit(trim($plain), 480);
    }

    public function suggest(string $title, string $body): array
    {
        $haystack = mb_strtolower($title.' '.$body);
        $categories = Category::query()->get();
        $ranked = $categories->map(function (Category $category) use ($haystack): array {
            $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($category->name.' '.$category->description)) ?: [];
            $score = collect($words)->filter(fn (string $word): bool => mb_strlen($word) > 3 && str_contains($haystack, $word))->count();

            return ['category' => $category, 'score' => $score];
        })->sortByDesc('score')->values();
        $category = $ranked->first()['category'] ?? $categories->first();
        $tokens = collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($title.' '.$body)) ?: [])
            ->filter(fn (string $word): bool => mb_strlen($word) >= 5)
            ->countBy()->sortDesc()->keys()->take(8)->values();

        return [
            'title' => trim($title) ?: Str::title(implode(' ', $tokens->take(5)->all())),
            'tags' => $tokens->all(),
            'category_id' => $category?->id,
            'category' => $category?->name,
        ];
    }

    public function explain(Post $post, string $question): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim(preg_replace('/\s+/u', ' ', strip_tags($post->body)))) ?: [];
        $terms = collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($question)) ?: [])->filter(fn (string $term): bool => mb_strlen($term) > 3);
        $ranked = collect($sentences)->map(fn (string $sentence): array => ['sentence' => $sentence, 'score' => $terms->sum(fn (string $term): int => substr_count(mb_strtolower($sentence), $term))])
            ->filter(fn (array $item): bool => $item['score'] > 0)->sortByDesc('score')->take(3)->pluck('sentence');

        return $ranked->isNotEmpty()
            ? 'Yazıdaki ilgili bölümler: '.$ranked->implode(' ')
            : 'Bu yazının ana fikri: '.$this->summarize($post->excerpt.' '.$post->body, 2);
    }
}
