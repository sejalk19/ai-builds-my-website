<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Configurable web-search adapter. It returns attributable result references;
 * snippets are evidence candidates and are never promoted to verified facts.
 */
class ResearchService
{
    public function research(string $query): array
    {
        $driver = config('services.search.driver', 'google_cse');
        $url = config('services.search.url');
        $key = config('services.search.key');
        $engine = config('services.search.engine');

        if (! $url || ! $key || ($driver === 'google_cse' && ! $engine)) {
            return ['status' => 'not_configured', 'results' => [], 'message' => 'Configure the search provider credentials.'];
        }

        try {
            $params = match ($driver) {
                'google_cse' => ['key' => $key, 'cx' => $engine, 'q' => $query],
                'serpapi' => ['api_key' => $key, 'engine' => 'google', 'q' => $query],
                'custom' => ['key' => $key, 'cx' => $engine, 'q' => $query],
                default => null,
            };

            if ($params === null) {
                return ['status' => 'unavailable', 'results' => [], 'message' => 'Unsupported search provider.'];
            }

            $response = Http::acceptJson()
                ->timeout(config('services.search.timeout', 12))
                ->get($url, $params);

            if (! $response->successful()) {
                return ['status' => 'unavailable', 'results' => [], 'message' => 'The search provider returned HTTP '.$response->status().'.'];
            }

            $payload = $response->json();
            $items = $driver === 'serpapi'
                ? ($payload['organic_results'] ?? [])
                : ($payload['items'] ?? $payload['results'] ?? []);

            $results = collect($items)
                ->take(8)
                ->map(function ($item) {
                    $url = trim((string) ($item['link'] ?? $item['url'] ?? ''));
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

                    return [
                        'title' => trim((string) ($item['title'] ?? '')),
                        'url' => $url,
                        'snippet' => trim((string) ($item['snippet'] ?? $item['description'] ?? '')),
                        'safe_url' => in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL),
                    ];
                })
                ->filter(fn ($item) => $item['title'] !== '' && $item['safe_url'])
                ->map(fn ($item) => ['title' => $item['title'], 'url' => $item['url'], 'snippet' => $item['snippet']])
                ->values()
                ->all();

            return ['status' => 'complete', 'results' => $results, 'message' => null];
        } catch (Throwable $exception) {
            logger()->warning('Configured web search request failed.', ['driver' => $driver, 'exception' => $exception::class]);
            return ['status' => 'unavailable', 'results' => [], 'message' => 'The search provider could not be reached.'];
        }
    }
}
