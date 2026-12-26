<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TavilySearchService
{
    public function isConfigured(): bool
    {
        return filled(config('services.tavily.api_key'));
    }

    public function shouldSearch(string $message): bool
    {
        return (bool) preg_match(
            '/\b(search (the )?(web|internet)|web search|latest|current|today|news|recent)\b|ওয়েবে খুঁজ|সাম্প্রতিক|আজকের/iu',
            $message
        );
    }

    public function search(string $query): array
    {
        $response = Http::timeout(20)->post('https://api.tavily.com/search', [
            'api_key' => config('services.tavily.api_key'),
            'query' => Str::limit($query, 400, ''),
            'search_depth' => 'basic',
            'include_answer' => true,
            'max_results' => 5,
        ]);

        if ($response->failed()) {
            throw new TavilySearchException('Tavily returned HTTP '.$response->status());
        }

        $data = $response->json();
        if (! is_array($data)
            || (isset($data['results']) && ! is_array($data['results']))
            || (isset($data['answer']) && ! is_string($data['answer']))) {
            throw new TavilySearchException('Tavily returned an invalid response.');
        }

        $sources = [];
        foreach (($data['results'] ?? []) as $result) {
            if (! is_array($result)
                || (isset($result['url']) && ! is_string($result['url']))
                || (isset($result['title']) && ! is_string($result['title']))
                || (isset($result['content']) && ! is_string($result['content']))) {
                throw new TavilySearchException('Tavily returned an invalid source.');
            }

            $url = $result['url'] ?? '';
            $scheme = parse_url($url, PHP_URL_SCHEME);
            if (! in_array($scheme, ['http', 'https'], true)) {
                continue;
            }

            $sources[] = [
                'title' => Str::limit($result['title'] ?? $url, 180),
                'url' => $url,
                'snippet' => Str::limit($result['content'] ?? '', 1200),
            ];
        }

        return [
            'answer' => Str::limit($data['answer'] ?? '', 3000),
            'sources' => $sources,
        ];
    }

    public function formatContext(array $results): string
    {
        $lines = [];
        if ($results['answer'] !== '') {
            $lines[] = 'Search summary: '.$results['answer'];
        }

        foreach ($results['sources'] as $source) {
            $lines[] = sprintf(
                'Source: %s (%s) — %s',
                $source['title'],
                $source['url'],
                $source['snippet']
            );
        }

        return implode("\n", $lines);
    }
}
