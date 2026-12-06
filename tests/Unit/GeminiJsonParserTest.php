<?php

namespace Tests\Unit;

use App\Services\GeminiJsonParser;
use App\Services\InvalidGeminiResponse;
use PHPUnit\Framework\TestCase;

class GeminiJsonParserTest extends TestCase
{
    public function test_it_parses_json_and_markdown_fenced_json(): void
    {
        $parser = new GeminiJsonParser;

        $this->assertSame(['sections' => []], $parser->parse('{"sections":[]}'));
        $this->assertSame(['sections' => []], $parser->parse("```json\n{\"sections\":[]}\n```"));
        $this->assertSame(['sections' => []], $parser->parse("Result:\n{\"sections\":[]}\nDone."));
    }

    public function test_it_rejects_empty_and_malformed_json(): void
    {
        $parser = new GeminiJsonParser;

        try {
            $parser->parse('  ');
            $this->fail('Expected empty response validation to fail.');
        } catch (InvalidGeminiResponse $exception) {
            $this->assertSame('empty_response', $exception->reason);
        }

        try {
            $parser->parse('{"sections":[');
            $this->fail('Expected malformed JSON validation to fail.');
        } catch (InvalidGeminiResponse $exception) {
            $this->assertSame('malformed_json', $exception->reason);
        }
    }
}
