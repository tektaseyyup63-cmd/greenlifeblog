<?php

namespace App\Services;

use App\Models\Post;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Http;

class WebhookDispatcher
{
    public function postPublished(Post $post): void
    {
        $payload = ['event' => 'post.published', 'data' => ['id' => $post->id, 'title' => $post->title, 'url' => route('post.show', $post), 'published_at' => $post->published_at?->toIso8601String()]];
        foreach (WebhookEndpoint::where('is_active', true)->whereJsonContains('events', 'post.published')->get() as $endpoint) {
            if (! $this->safeUrl($endpoint->url)) {
                continue;
            }
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $headers = $endpoint->secret ? ['X-GreenLife-Signature' => hash_hmac('sha256', $body, $endpoint->secret)] : [];
            try {
                Http::timeout(4)->withOptions(['allow_redirects' => false])->withHeaders($headers)->withBody($body, 'application/json')->post($endpoint->url);
            } catch (\Throwable $exception) {
                logger()->warning('GreenLife webhook delivery failed.', ['endpoint_id' => $endpoint->id, 'exception_type' => $exception::class]);
            }
        }
    }

    public function safeUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $host = strtolower(rtrim($parts['host'], '.'));
        if (in_array($host, ['localhost', 'localhost.localdomain'], true) || str_ends_with($host, '.local')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        if ($records === []) {
            return false;
        }
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (! $address) {
                continue;
            }
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
