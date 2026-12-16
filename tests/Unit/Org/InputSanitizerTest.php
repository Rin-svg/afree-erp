<?php

declare(strict_types=1);

namespace Tests\Unit\Org;

use Afree\Org\Support\InputSanitizer;
use PHPUnit\Framework\TestCase;

final class InputSanitizerTest extends TestCase
{
    public function test_clean_text_strips_xss_tags_and_control_chars(): void
    {
        $dirty = "  <script>alert('xss')</script>Siège\x00 Paris  ";

        self::assertSame("alert('xss')Siège Paris", InputSanitizer::cleanText($dirty));
        self::assertNull(InputSanitizer::cleanText(null));
    }

    public function test_clean_array_sanitizes_only_selected_fields(): void
    {
        $result = InputSanitizer::cleanArray([
            'name' => '<b>Direction</b>',
            'code' => 'DIR-01',
        ], ['name']);

        self::assertSame('Direction', $result['name']);
        self::assertSame('DIR-01', $result['code']);
    }

    public function test_like_pattern_escapes_postgres_wildcards(): void
    {
        self::assertSame('%100!% !_!!test%', InputSanitizer::likePattern('100% _!test'));
    }
}
