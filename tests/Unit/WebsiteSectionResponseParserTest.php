<?php

namespace Tests\Unit;

use App\Services\GeminiJsonParser;
use App\Services\InvalidGeminiResponse;
use App\Services\WebsiteSectionResponseParser;
use PHPUnit\Framework\TestCase;

class WebsiteSectionResponseParserTest extends TestCase
{
    private function parser(): WebsiteSectionResponseParser
    {
        return new WebsiteSectionResponseParser(new GeminiJsonParser);
    }

    public function test_it_maps_section_aliases_and_allows_missing_optional_fields(): void
    {
        $sections = $this->parser()->parse(json_encode(['sections' => [
            ['type' => 'hero_section', 'heading' => 'Welcome'],
            ['type' => 'what_we_do', 'title' => 'Our work', 'items' => [['name' => 'Repairs', 'description' => 'Repairs from owner-provided facts']]],
        ]], JSON_THROW_ON_ERROR));

        $this->assertSame('hero', $sections[0]['type']);
        $this->assertSame('Welcome', $sections[0]['title']);
        $this->assertSame('', $sections[0]['body']);
        $this->assertSame('services', $sections[1]['type']);
        $this->assertStringContainsString('Repairs', $sections[1]['body']);
        $this->assertFalse($sections[0]['owner_reviewed']);
    }

    public function test_it_preserves_unknown_section_content_as_review_required_about_copy(): void
    {
        $sections = $this->parser()->parse('{"sections":[{"type":"our_community","title":"Our community","body":"Owner review required copy."}]}');

        $this->assertSame('about', $sections[0]['type']);
        $this->assertSame('Owner review required copy.', $sections[0]['body']);
        $this->assertSame('suggestion', $sections[0]['content_kind']);
        $this->assertFalse($sections[0]['owner_reviewed']);
    }

    public function test_it_never_keeps_testimonial_or_review_sections(): void
    {
        try {
            $this->parser()->parse('{"sections":[{"type":"testimonials","title":"Reviews","body":"Made-up review."}]}');
            $this->fail('Unsupported testimonial content must not be accepted.');
        } catch (InvalidGeminiResponse $exception) {
            $this->assertSame('no_supported_sections', $exception->reason);
        }
    }

    public function test_it_rejects_missing_or_empty_sections(): void
    {
        foreach (['{}', '{"sections":[]}'] as $response) {
            try {
                $this->parser()->parse($response);
                $this->fail('Expected invalid section payload.');
            } catch (InvalidGeminiResponse $exception) {
                $this->assertContains($exception->reason, ['sections_missing', 'sections_empty']);
            }
        }
    }
}
