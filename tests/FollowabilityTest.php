<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability\Tests;

use PHPUnit\Framework\TestCase;
use TheLuckyStrike\LinkFollowability\Followability;
use TheLuckyStrike\LinkFollowability\Input;
use TheLuckyStrike\LinkFollowability\Source;

final class FollowabilityTest extends TestCase
{
    public function testBareAnchorOnAnUnrestrictedPageIsFollowableAndIndexable(): void
    {
        $v = Followability::evaluate(new Input());

        self::assertTrue($v->followable);
        self::assertTrue($v->indexable);
        self::assertFalse($v->blocked());
        self::assertSame([], $v->reasons);
        self::assertSame('followable=true indexable=true', (string) $v);
    }

    public function testRelNofollowBlocksFollowOnly(): void
    {
        $v = Followability::fromRel('nofollow noopener');

        self::assertFalse($v->followable);
        self::assertTrue($v->indexable);
        self::assertSame('followable=false indexable=true (rel:nofollow)', (string) $v);
    }

    public function testMetaNoindexBlocksIndexOnly(): void
    {
        $v = Followability::evaluate(new Input(metaRobots: ['noindex']));

        self::assertTrue($v->followable);
        self::assertFalse($v->indexable);
        self::assertCount(1, $v->reasonsFrom(Source::MetaRobots));
    }

    public function testNoneIsNoindexAndNofollow(): void
    {
        $v = Followability::evaluate(new Input(metaRobots: ['none']));

        self::assertFalse($v->followable);
        self::assertFalse($v->indexable);
    }

    public function testRestrictiveDirectiveWinsOverPermissiveOne(): void
    {
        $v = Followability::evaluate(new Input(metaRobots: ['index, noindex']));

        self::assertFalse($v->indexable);

        $reversed = Followability::evaluate(new Input(metaRobots: ['noindex, index']));

        self::assertFalse($reversed->indexable);
    }

    public function testAllAndIndexFollowRemoveNothing(): void
    {
        $v = Followability::evaluate(new Input(
            metaRobots: ['all'],
            xRobotsTag: ['index, follow'],
        ));

        self::assertTrue($v->followable);
        self::assertTrue($v->indexable);
        self::assertSame([], $v->reasons);
    }

    public function testCrawlerSpecificDirectiveOnlyBindsThatCrawler(): void
    {
        $in = static fn (string $ua): Input => new Input(
            rel: 'noopener noreferrer',
            metaRobots: ['index, follow'],
            xRobotsTag: ['googlebot: noindex'],
            userAgent: $ua,
        );

        $google = Followability::evaluate($in('googlebot'));
        self::assertTrue($google->followable);
        self::assertFalse($google->indexable);
        self::assertSame(
            'x-robots-tag:googlebot:noindex',
            (string) $google->reasonsFrom(Source::XRobotsTag)[0],
        );

        $bing = Followability::evaluate($in('bingbot'));
        self::assertTrue($bing->indexable);

        $generic = Followability::evaluate($in(''));
        self::assertTrue($generic->indexable);
    }

    public function testAllThreeSourcesAreReportedInOrder(): void
    {
        $v = Followability::evaluate(new Input(
            rel: 'ugc nofollow',
            metaRobots: ['noindex'],
            xRobotsTag: ['nofollow'],
        ));

        self::assertFalse($v->followable);
        self::assertFalse($v->indexable);
        self::assertSame(
            ['rel:nofollow', 'rel:ugc', 'meta-robots:noindex', 'x-robots-tag:nofollow'],
            array_map(strval(...), $v->reasons),
        );
    }

    public function testRepeatedXRobotsTagHeadersAreAllRead(): void
    {
        $v = Followability::evaluate(new Input(xRobotsTag: ['noarchive', 'nofollow']));

        self::assertFalse($v->followable);
        self::assertTrue($v->indexable);
        self::assertCount(1, $v->reasonsFrom(Source::XRobotsTag));
    }

    public function testFromHeadersPicksUpTheTagWhateverTheCasing(): void
    {
        $in = Input::fromHeaders('noopener', [
            'Content-Type' => 'text/html',
            'X-Robots-Tag' => 'noindex',
            'x-robots-tag' => ['nofollow', 'noarchive'],
        ]);

        self::assertSame(['noindex', 'nofollow', 'noarchive'], $in->xRobotsTag);

        $v = Followability::evaluate($in);
        self::assertFalse($v->followable);
        self::assertFalse($v->indexable);
    }

    /**
     * The measurement this library was written for: a link is only counted
     * once the served HTML has been re-read and the verdict comes back
     * followable. These are rel values observed on real registry pages.
     */
    public function testObservedRegistryRelValues(): void
    {
        // docs.rs crate documentation: no rel at all.
        self::assertTrue(Followability::fromRel('')->followable);

        // Packagist external homepage link.
        self::assertFalse(
            Followability::fromRel('nofollow noopener external noindex ugc')->followable,
        );

        // A plain external link with only security tokens stays followable.
        self::assertTrue(Followability::fromRel('noopener noreferrer external')->followable);
    }
}
