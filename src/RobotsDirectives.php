<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * Parser for one robots directive string.
 *
 * The same grammar is used by the content attribute of a robots meta tag and
 * by the value of an X-Robots-Tag response header, which is why one parser
 * serves both.
 */
final class RobotsDirectives
{
    /**
     * Directives that legitimately carry a colon, so their name must never be
     * mistaken for a leading crawler name.
     */
    private const VALUED = [
        'max-snippet',
        'max-image-preview',
        'max-video-preview',
        'unavailable_after',
    ];

    /**
     * Parse a directive string into its directives.
     *
     * A leading crawler name ('googlebot: noindex, nofollow') is split off and
     * applied to every directive in that string. Directives that take a value,
     * such as 'max-snippet:-1', keep the whole fragment as the value.
     *
     * @return list<Directive>
     */
    public static function parse(string $s): array
    {
        [$agent, $body] = self::splitAgent(trim($s));

        $out = [];
        foreach (explode(',', $body) as $part) {
            $raw = trim($part);
            if ($raw === '') {
                continue;
            }
            $out[] = new Directive($agent, strtolower($raw), $raw);
        }

        return $out;
    }

    /**
     * Split a leading crawler name off a directive string.
     *
     * @return array{0: string, 1: string} lower-cased agent ('' if none), and
     *                                     the remaining directive body
     */
    private static function splitAgent(string $body): array
    {
        $i = strpos($body, ':');
        if ($i === false || $i === 0) {
            return ['', $body];
        }

        $head = trim(substr($body, 0, $i));
        $tail = trim(substr($body, $i + 1));

        $looksLikeAgent = $tail !== ''
            && strpbrk($head, " ,\t") === false
            && !in_array(strtolower($head), self::VALUED, true);

        return $looksLikeAgent ? [strtolower($head), $tail] : ['', $body];
    }
}
