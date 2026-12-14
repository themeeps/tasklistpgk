<?php

namespace Tests\Unit;

use App\Support\LineDiff;
use PHPUnit\Framework\TestCase;

class LineDiffTest extends TestCase
{
    public function test_lists_only_added_and_removed_lines(): void
    {
        $this->assertSame([
            ['type' => '-', 'line' => 'b'],
            ['type' => '+', 'line' => 'B'],
            ['type' => '+', 'line' => 'd'],
        ], LineDiff::changes("a\nb\nc", "a\nB\nc\nd"));
    }

    public function test_empty_text_and_line_endings(): void
    {
        $this->assertSame([['type' => '+', 'line' => 'baru']], LineDiff::changes(null, 'baru'));
        $this->assertSame([['type' => '-', 'line' => 'lama']], LineDiff::changes('lama', null));
        $this->assertSame([], LineDiff::changes("a\r\nb", "a\nb\n"));
    }
}
