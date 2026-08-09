<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * Turns the three places a page can say "do not follow this" into one answer.
 *
 * A link is only worth counting when the anchor's rel attribute, the page's
 * robots meta tags and the response's X-Robots-Tag headers all permit it, and
 * those three are usually read by three different pieces of code that never
 * compare notes.
 *
 * Rules implemented, all of them from the robots meta and X-Robots-Tag
 * specification: 'none' is equivalent to 'noindex, nofollow'; 'all' is
 * equivalent to 'index, follow'; a directive prefixed with a crawler name
 * applies only to that crawler; an unprefixed directive applies to every
 * crawler; and where directives conflict the restrictive one wins, so
 * 'index, noindex' is noindex.
 */
final class Followability
{
    /**
     * Combine the anchor's rel attribute, the page's robots meta tags and the
     * response's X-Robots-Tag headers into one verdict.
     *
     * Starts from followable and indexable and only ever removes permissions,
     * so the order the sources are read in cannot change the answer.
     */
    public static function evaluate(Input $in): Verdict
    {
        $followable = true;
        $indexable = true;
        $reasons = [];

        foreach (Rel::blockingTokens($in->rel) as $token) {
            $followable = false;
            $reasons[] = new Reason(Source::Rel, $token);
        }

        foreach ([[Source::MetaRobots, $in->metaRobots], [Source::XRobotsTag, $in->xRobotsTag]] as [$source, $values]) {
            foreach (self::applicable($values, $in->userAgent) as $directive) {
                $effect = self::effect($directive->value);
                if ($effect === null) {
                    continue;
                }
                [$blocksFollow, $blocksIndex] = $effect;
                $followable = $followable && !$blocksFollow;
                $indexable = $indexable && !$blocksIndex;
                $reasons[] = new Reason($source, $directive->value, $directive->userAgent);
            }
        }

        return new Verdict($followable, $indexable, $reasons);
    }

    /**
     * Shorthand for the common case: an anchor's rel attribute alone.
     */
    public static function fromRel(string $rel): Verdict
    {
        return self::evaluate(new Input($rel));
    }

    /**
     * Every directive in $values that binds $userAgent.
     *
     * @param list<string> $values
     *
     * @return list<Directive>
     */
    private static function applicable(array $values, string $userAgent): array
    {
        $out = [];
        foreach ($values as $raw) {
            foreach (RobotsDirectives::parse($raw) as $directive) {
                if ($directive->appliesTo($userAgent)) {
                    $out[] = $directive;
                }
            }
        }

        return $out;
    }

    /**
     * What a directive removes, as [blocksFollow, blocksIndex], or null when
     * the directive touches neither.
     *
     * @return array{0: bool, 1: bool}|null
     */
    private static function effect(string $value): ?array
    {
        return match ($value) {
            'none' => [true, true],
            'nofollow' => [true, false],
            'noindex' => [false, true],
            default => null,
        };
    }
}
