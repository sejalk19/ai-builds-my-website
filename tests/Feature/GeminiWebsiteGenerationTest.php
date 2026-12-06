<?php

namespace Tests\Feature;

use App\Services\GeminiService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiWebsiteGenerationTest extends TestCase
{
    private function candidate(string $text): array
    {
        return [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $text],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_invalid_gemini_response_is_retried_once_with_schema_and_normalized(): void
    {
        config(['services.gemini.key' => 'test-only-key', 'services.gemini.model' => 'gemini-2.5-flash']);

        $invalid = $this->candidate('{"sections":[');
        $valid = $this->candidate("```json\n{\"sections\":[{\"type\":\"hero_section\",\"title\":\"Shop\"}]}\n```");
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push($invalid, 200)->push($valid, 200)]);

        $sections = app(GeminiService::class)->generateWebsiteSections([
            ['field' => 'name', 'value' => 'Shop', 'source_label' => 'Owner provided'],
        ]);

        $this->assertCount(1, $sections);
        $this->assertSame('hero', $sections[0]['type']);
        $this->assertSame('Shop', $sections[0]['title']);
        $this->assertSame('', $sections[0]['body']);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['generationConfig']['responseMimeType'] === 'application/json'
            && $request['generationConfig']['responseSchema']['properties']['sections']['type'] === 'ARRAY');
    }

    public function test_invalid_structured_response_gets_only_one_retry(): void
    {
        config(['services.gemini.key' => 'test-only-key', 'services.gemini.model' => 'gemini-2.5-flash']);
        $invalid = $this->candidate('not json');
        $stillInvalid = $this->candidate('{"sections":[]}');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push($invalid, 200)->push($stillInvalid, 200)]);

        try {
            app(GeminiService::class)->generateWebsiteSections([
                ['field' => 'name', 'value' => 'Example', 'source_label' => 'Owner provided'],
            ]);
            $this->fail('Expected a user-safe failure after one retry.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gemini returned an invalid response after one retry. Confirm the business information and try again.', $exception->getMessage());
        }

        Http::assertSentCount(2);
    }

    public function test_section_regeneration_retries_when_required_fields_are_missing(): void
    {
        config(['services.gemini.key' => 'test-only-key', 'services.gemini.model' => 'gemini-2.5-flash']);
        $sequence = Http::sequence()
            ->push($this->candidate('{"title":"About"}'), 200)
            ->push($this->candidate('{"title":"About","body":"Confirmed copy."}'), 200);
        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);

        $section = app(GeminiService::class)->rewriteSection([
            'section' => ['type' => 'about', 'title' => 'About', 'body' => 'Draft text'],
            'confirmed_business_facts' => [['field' => 'name', 'value' => 'Example']],
        ]);

        $this->assertSame(['title' => 'About', 'body' => 'Confirmed copy.'], $section);
        Http::assertSentCount(2);
    }
}
