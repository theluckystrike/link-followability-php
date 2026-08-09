<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability\Tests;

use PHPUnit\Framework\TestCase;
use TheLuckyStrike\LinkFollowability\RobotsDirectives;

final class RobotsDirectivesTest extends TestCase
{
    public function testUnprefixedDirectives(): void
    {
        $ds = RobotsDirectives::parse('index, follow');

        self::assertCount(2, $ds);
        self::assertSame(['index', 'follow'], [$ds[0]->value, $ds[1]->value]);
        self::assertSame('', $ds[0]->userAgent);
    }

    public function testCrawlerPrefixAppliesToEveryDirectiveInTheString(): void
    {
        $ds = RobotsDirectives::parse('googlebot: noindex, nofollow');

        self::assertCount(2, $ds);
        foreach ($ds as $d) {
            self::assertSame('googlebot', $d->userAgent);
        }
        self::assertSame(['noindex', 'nofollow'], [$ds[0]->value, $ds[1]->value]);
    }

    public function testValuedDirectiveKeepsItsColon(): void
    {
        $ds = RobotsDirectives::parse('max-snippet:-1, max-image-preview:large');

        self::assertCount(2, $ds);
        self::assertSame('', $ds[0]->userAgent);
        self::assertSame('max-snippet:-1', $ds[0]->value);
        self::assertSame('max-image-preview:large', $ds[1]->value);
    }

    public function testValuedDirectiveAloneIsNotReadAsACrawlerName(): void
    {
        $ds = RobotsDirectives::parse('unavailable_after: 25 Jun 2026 15:00:00 PST');

        self::assertCount(1, $ds);
        self::assertSame('', $ds[0]->userAgent);
    }

    public function testRawPreservesTheServedCasing(): void
    {
        $ds = RobotsDirectives::parse('NoIndex');

        self::assertSame('noindex', $ds[0]->value);
        self::assertSame('NoIndex', $ds[0]->raw);
    }

    public function testEmptyAndBlankFragmentsAreDropped(): void
    {
        self::assertSame([], RobotsDirectives::parse(''));
        self::assertSame([], RobotsDirectives::parse('  ,  , '));
    }

    public function testAppliesTo(): void
    {
        $prefixed = RobotsDirectives::parse('Googlebot: noindex')[0];
        $bare = RobotsDirectives::parse('noindex')[0];

        self::assertTrue($prefixed->appliesTo('googlebot'));
        self::assertTrue($prefixed->appliesTo('GoogleBot'));
        self::assertFalse($prefixed->appliesTo('bingbot'));
        self::assertFalse($prefixed->appliesTo(''));

        self::assertTrue($bare->appliesTo(''));
        self::assertTrue($bare->appliesTo('bingbot'));
    }
}
