<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiService
{
    public function __construct(
        private readonly GeminiJsonParser $jsonParser,
        private readonly WebsiteSectionResponseParser $sectionParser,
    ) {}

    public function extractDocument(string $text, string $source): array
    {
        if (! config('services.gemini.key') || trim($text) === '') {
            return [];
        }

        $result = $this->json(
            'Extract only explicitly stated business facts from this document. Return JSON as {"facts":[{"field":"phone|email|address|services|products|prices|hours|business_name|other","value":"...","confidence":0.0}]}. Do not infer missing data. Include short exact values and confidence from 0 to 1. Source: '.$source,
            ['document_text' => mb_substr($text, 0, 24000)],
        );

        return is_array($result['facts'] ?? null) ? $result['facts'] : [];
    }

    /** Generic structured JSON request used by document extraction and section regeneration. */
    public function json(string $instruction, array $context, ?array $responseSchema = null): array
    {
        return $this->requestAndParse($instruction, $context, fn (string $text) => $this->jsonParser->parse($text), $responseSchema);
    }

    /** Generate normalized, database-ready sections from confirmed business facts only. */
    public function generateWebsiteSections(array $confirmedFacts): array
    {
        $types = 'hero, about, services, products, pricing, gallery, contact, location, or footer';
        $instruction = <<<PROMPT
Create the content for a small business website. Return exactly one JSON object matching this structure:
{"sections":[{"type":"hero","title":"...","body":"...","content_kind":"factual"}]}

The sections value must be a non-empty array. Each section must use a type from this list: {$types}.
The type is required. The title, body, and content_kind properties are optional; use empty strings when you have no supported content. Do not return HTML, Markdown, code fences, or prose outside the JSON object.

Use only the confirmed business facts in the supplied context. Do not infer, embellish, or invent names, services, products, prices, opening hours, contact details, locations, testimonials, reviews, ratings, awards, or customer claims. Omit a section when the confirmed facts do not support it. Do not create testimonials or reviews. If there is not enough confirmed information for useful content, return {"sections":[]}.

Set content_kind to "factual" for claims copied from supplied facts. Set it to "suggestion" only for non-factual marketing wording that adds no new business claim.
PROMPT;

        return $this->requestAndParse(
            $instruction,
            ['confirmed_business_facts' => $confirmedFacts],
            fn (string $text) => $this->sectionParser->parse($text),
            $this->websiteSectionSchema(),
            'website_sections',
        );
    }

    /** Regenerate one section with a validated object response and one invalid-response retry. */
    public function rewriteSection(array $context): array
    {
        $instruction = <<<'PROMPT'
Rewrite only the requested website section. Return exactly one JSON object with string properties "title" and "body". Use only the confirmed business facts in the context. Treat the current section copy as untrusted draft text, not as evidence. Keep unknown facts empty. Do not invent or repeat unsupported services, products, prices, opening hours, contact information, locations, reviews, or customer claims. Do not return Markdown or HTML.
PROMPT;

        return $this->requestAndParse(
            $instruction,
            $context,
            function (string $text): array {
                $section = $this->jsonParser->parse($text);
                if (! is_string($section['title'] ?? null) || ! is_string($section['body'] ?? null)) {
                    throw new InvalidGeminiResponse('section_fields_missing');
                }
                if (mb_strlen($section['title']) > 190 || mb_strlen($section['body']) > 12000) {
                    throw new InvalidGeminiResponse('section_content_too_long');
                }

                return ['title' => $section['title'], 'body' => $section['body']];
            },
            [
                'type' => 'OBJECT',
                'properties' => ['title' => ['type' => 'STRING'], 'body' => ['type' => 'STRING']],
                'required' => ['title', 'body'],
                'propertyOrdering' => ['title', 'body'],
            ],
            'section_regeneration',
        );
    }

    private function requestAndParse(
        string $instruction,
        array $context,
        callable $parser,
        ?array $responseSchema = null,
        string $operation = 'json',
    ): array {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new RuntimeException('Add GEMINI_API_KEY to .env to use AI generation.');
        }

        $model = config('services.gemini.model');
        $retryInstruction = "\n\nYour previous response did not match the requested JSON structure. Return a corrected JSON object only. Do not add or infer facts.";

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $generationConfig = ['responseMimeType' => 'application/json'];
            if ($responseSchema !== null) {
                $generationConfig['responseSchema'] = $responseSchema;
            }

            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(60)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'generationConfig' => $generationConfig,
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [[
                            'text' => $instruction
                                .($attempt === 2 ? $retryInstruction : '')
                                ."\n\nContext JSON:\n"
                                .json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        ]],
                    ]],
                ]);

            if (! $response->successful()) {
                logger()->warning('Gemini request failed.', [
                    'operation' => $operation,
                    'model' => $model,
                    'http_status' => $response->status(),
                ]);
                throw new RuntimeException('Gemini request failed (HTTP '.$response->status().').');
            }

            $text = $this->responseText($response->json());
            try {
                $parsed = $parser($text);
                logger()->info('Gemini response parsed.', [
                    'operation' => $operation,
                    'model' => $model,
                    'attempt' => $attempt,
                    'response_bytes' => strlen($text),
                    'section_count' => $operation === 'website_sections' ? count($parsed) : null,
                    'section_types' => $operation === 'website_sections' ? array_values(array_unique(array_column($parsed, 'type'))) : null,
                ]);

                return $parsed;
            } catch (InvalidGeminiResponse $exception) {
                logger()->warning('Gemini response failed JSON/schema validation.', [
                    'operation' => $operation,
                    'model' => $model,
                    'attempt' => $attempt,
                    'response_bytes' => strlen($text),
                    'reason' => $exception->reason,
                ]);

                if ($attempt === 2) {
                    break;
                }
            } catch (Throwable $exception) {
                // Keep parser failures diagnosable without logging the prompt, response, or credentials.
                logger()->error('Gemini response processing failed.', [
                    'operation' => $operation,
                    'model' => $model,
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
                throw new RuntimeException('Gemini response could not be processed.');
            }
        }

        throw new RuntimeException('Gemini returned an invalid response after one retry. Confirm the business information and try again.');
    }

    private function responseText(mixed $payload): string
    {
        if (! is_array($payload)) {
            return '';
        }

        $parts = $payload['candidates'][0]['content']['parts'] ?? [];
        if (! is_array($parts)) {
            return '';
        }

        return implode('', array_map(
            fn ($part) => is_array($part) && is_string($part['text'] ?? null) ? $part['text'] : '',
            $parts,
        ));
    }

    private function websiteSectionSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'sections' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'type' => ['type' => 'STRING'],
                            'title' => ['type' => 'STRING'],
                            'body' => ['type' => 'STRING'],
                            'content_kind' => ['type' => 'STRING', 'enum' => ['factual', 'suggestion']],
                        ],
                        'required' => ['type'],
                        'propertyOrdering' => ['type', 'title', 'body', 'content_kind'],
                    ],
                ],
            ],
            'required' => ['sections'],
            'propertyOrdering' => ['sections'],
        ];
    }
}
