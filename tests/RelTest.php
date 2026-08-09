<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheLuckyStrike\LinkFollowability\Rel;

final class RelTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function tokenCases(): iterable
    {
        yield 'empty' => ['', []];
        yield 'single' => ['noopener', ['noopener']];
        yield 'padded and mixed case' => ['  NOOPENER   NoReferrer ', ['noopener', 'noreferrer']];
        yield 'comma separated' => ['nofollow,ugc', ['nofollow', 'ugc']];
        yield 'duplicates collapse' => ['nofollow nofollow', ['nofollow']];
        yield 'mixed whitespace' => ["noopener\tnoreferrer\nnofollow", ['noopener', 'noreferrer', 'nofollow']];
        yield 'comma and space' => ['nofollow, noopener', ['nofollow', 'noopener']];
        yield 'only separators' => ["  ,\t ", []];
    }

    /**
     * @param list<string> $want
     */
    #[DataProvider('tokenCases')]
    public function testTokens(string $rel, array $want): void
    {
        self::assertSame($want, Rel::tokens($rel));
    }

    /**
     * @return iterable<string, array{string, bool, list<string>}>
     */
    public static function blockingCases(): iterable
    {
        yield 'absent' => ['', false, []];
        yield 'harmless' => ['noopener noreferrer', false, []];
        yield 'nofollow' => ['nofollow', true, ['nofollow']];
        yield 'ugc upper case' => ['UGC', true, ['ugc']];
        yield 'sponsored among others' => ['sponsored noopener', true, ['sponsored']];
        yield 'all three sorted' => ['ugc nofollow sponsored', true, ['nofollow', 'sponsored', 'ugc']];
        // The exact rel Packagist serves on an external package homepage link.
        yield 'packagist homepage' => [
            'nofollow noopener external noindex ugc',
            true,
            ['nofollow', 'ugc'],
        ];
    }

    /**
     * @param list<string> $tokens
     */
    #[DataProvider('blockingCases')]
    public function testBlocksFollow(string $rel, bool $blocked, array $tokens): void
    {
        self::assertSame($blocked, Rel::blocksFollow($rel));
        self::assertSame($tokens, Rel::blockingTokens($rel));
    }

    public function testHas(): void
    {
        self::assertTrue(Rel::has('noopener NOFOLLOW', 'nofollow'));
        self::assertFalse(Rel::has('noopener', 'nofollow'));
    }

    public function testRelNoindexTokenIsNotAFollowBlocker(): void
    {
        // rel="noindex" is not a registered link type and no crawler honours
        // it, so it must not be mistaken for a robots noindex directive.
        self::assertSame([], Rel::blockingTokens('noindex external'));
        self::assertTrue(Rel::has('noindex external', 'noindex'));
    }
}
