<?php

namespace App\Services;

use Illuminate\Support\Str;

class WebsiteSectionResponseParser
{
    private const TYPES = [
        'hero', 'about', 'services', 'products', 'pricing',
        'gallery', 'contact', 'location', 'footer',
    ];

    private const ALIASES = [
        'hero_section' => 'hero', 'banner' => 'hero', 'welcome' => 'hero',
        'about_us' => 'about', 'aboutus' => 'about', 'our_story' => 'about',
        'brand_story' => 'about', 'company_profile' => 'about', 'introduction' => 'about',
        'service' => 'services', 'our_services' => 'services', 'what_we_do' => 'services', 'offerings' => 'services',
        'product' => 'products', 'menu' => 'products', 'catalog' => 'products', 'catalogue' => 'products',
        'price' => 'pricing', 'price_list' => 'pricing', 'packages' => 'pricing',
        'photo_gallery' => 'gallery', 'portfolio' => 'gallery', 'our_work' => 'gallery',
        'contact_us' => 'contact', 'get_in_touch' => 'contact', 'reach_us' => 'contact',
        'visit_us' => 'location', 'find_us' => 'location', 'our_location' => 'location',
    ];

    private const UNSUPPORTED_CLAIM_SECTIONS = [
        'testimonial', 'testimonials', 'review', 'reviews', 'customer_review',
        'customer_reviews', 'ratings', 'rating',
    ];

    public function __construct(private readonly GeminiJsonParser $jsonParser) {}

    /** Return section records ready for website_sections persistence. */
    public function parse(string $response): array
    {
        $payload = $this->jsonParser->parse($response);
        $sections = $payload['sections'] ?? $payload['website']['sections'] ?? null;

        if (! is_array($sections)) {
            // Also accept a top-level array of sections.
            if (array_is_list($payload)) {
                $sections = $payload;
            } else {
                throw new InvalidGeminiResponse('sections_missing');
            }
        }

        if ($sections === []) {
            throw new InvalidGeminiResponse('sections_empty');
        }
        if (count($sections) > 20) {
            throw new InvalidGeminiResponse('too_many_sections');
        }

        $normalized = [];
        foreach ($sections as $key => $section) {
            if (! is_array($section)) {
                continue;
            }

            $rawType = $section['type'] ?? $section['section_type'] ?? $section['name'] ?? (is_string($key) ? $key : null);
            if (! is_string($rawType) || trim($rawType) === '') {
                continue;
            }

            $typeKey = Str::snake(Str::lower(trim($rawType)));
            if (in_array($typeKey, self::UNSUPPORTED_CLAIM_SECTIONS, true)
                || preg_match('/testimonial|review|rating/', $typeKey)) {
                continue;
            }

            $type = self::ALIASES[$typeKey] ?? (in_array($typeKey, self::TYPES, true) ? $typeKey : 'about');
            $unknownType = ! in_array($typeKey, self::TYPES, true) && ! array_key_exists($typeKey, self::ALIASES);

            $title = $this->toText($section['title'] ?? $section['heading'] ?? $section['headline'] ?? '');
            if ($title === '') {
                $title = Str::headline($type);
            }

            $bodyValue = '';
            foreach (['body', 'content', 'description', 'text'] as $bodyKey) {
                if (isset($section[$bodyKey]) && $this->toText($section[$bodyKey]) !== '') {
                    $bodyValue = $section[$bodyKey];
                    break;
                }
            }
            if ($this->toText($bodyValue) === '') {
                foreach (['items', 'services', 'products', 'features', 'data'] as $bodyKey) {
                    if (isset($section[$bodyKey]) && $this->toText($section[$bodyKey]) !== '') {
                        $bodyValue = $section[$bodyKey];
                        break;
                    }
                }
            }
            $body = $this->toText($bodyValue);

            if (mb_strlen($title) > 190 || mb_strlen($body) > 12000) {
                throw new InvalidGeminiResponse('section_content_too_long');
            }

            $normalized[] = [
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => [],
                'visible' => true,
                'owner_reviewed' => false,
                'content_kind' => $unknownType || ($section['content_kind'] ?? null) === 'suggestion' ? 'suggestion' : 'factual',
            ];
        }

        if ($normalized === []) {
            throw new InvalidGeminiResponse('no_supported_sections');
        }

        return $normalized;
    }

    private function toText(mixed $value): string
    {
        if (is_string($value) || is_numeric($value)) {
            return trim((string) $value);
        }
        if (! is_array($value)) {
            return '';
        }

        $lines = [];
        foreach ($value as $key => $item) {
            $text = $this->toText($item);
            if ($text === '') {
                continue;
            }
            $label = is_string($key) ? Str::headline($key).': ' : '• ';
            $lines[] = $label.$text;
        }

        return implode("\n", $lines);
    }
}
