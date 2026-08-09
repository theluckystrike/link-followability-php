<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * Everything read off one fetched page for one anchor.
 *
 * Nothing here is fetched for you. You hand it strings you already have, so
 * the library needs no network access and no HTML parser.
 */
final class Input
{
    /**
     * @param string       $rel        The rel attribute of the anchor, exactly
     *                                 as served. '' means the attribute was
     *                                 absent, which is followable.
     * @param list<string> $metaRobots The content attribute of every
     *                                 <meta name="robots"> or crawler-specific
     *                                 robots meta on the page.
     * @param list<string> $xRobotsTag The value of every X-Robots-Tag response
     *                                 header. A header sent more than once
     *                                 contributes one entry per occurrence.
     * @param string       $userAgent  The crawler being evaluated for, e.g.
     *                                 'googlebot'. '' evaluates for a generic
     *                                 crawler, so crawler-specific directives
     *                                 are ignored.
     */
    public function __construct(
        public readonly string $rel = '',
        public readonly array $metaRobots = [],
        public readonly array $xRobotsTag = [],
        public readonly string $userAgent = '',
    ) {
    }

    /**
     * Build an Input from a raw response header map, picking out every
     * X-Robots-Tag however the server cased it.
     *
     * Accepts the shape most HTTP clients hand back: header name => value, or
     * header name => list of values for a repeated header.
     *
     * @param array<string, string|list<string>> $headers
     * @param list<string>                       $metaRobots
     */
    public static function fromHeaders(
        string $rel,
        array $headers,
        array $metaRobots = [],
        string $userAgent = '',
    ): self {
        $tags = [];
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'x-robots-tag') !== 0) {
                continue;
            }
            foreach ((array) $value as $one) {
                $tags[] = (string) $one;
            }
        }

        return new self($rel, $metaRobots, $tags, $userAgent);
    }
}
