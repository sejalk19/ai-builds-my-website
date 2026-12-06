<?php

namespace App\Services;

use JsonException;

class GeminiJsonParser
{
    /** Decode JSON, including a complete JSON value wrapped in a Markdown fence. */
    public function parse(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            throw new InvalidGeminiResponse('empty_response');
        }

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $text, $matches)) {
            $text = trim($matches[1]);
        }

        try {
            $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $starts = array_filter([
                strpos($text, '{'),
                strpos($text, '['),
            ], fn ($position) => $position !== false);
            sort($starts);
            $decoded = null;

            foreach ($starts as $start) {
                $closing = $text[$start] === '{' ? '}' : ']';
                $end = strrpos($text, $closing);
                if ($end === false || $end < $start) {
                    continue;
                }

                try {
                    $decoded = json_decode(substr($text, $start, $end - $start + 1), true, 512, JSON_THROW_ON_ERROR);
                    break;
                } catch (JsonException) {
                    continue;
                }
            }

            if (! is_array($decoded)) {
                throw new InvalidGeminiResponse('malformed_json');
            }
        }

        if (! is_array($decoded)) {
            throw new InvalidGeminiResponse('unexpected_json_root');
        }

        return $decoded;
    }
}
