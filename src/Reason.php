<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * One directive that shaped a verdict.
 *
 * The reasons matter more than the booleans: a link recorded as dead should
 * say which directive killed it, and from which of the three sources.
 */
final class Reason
{
    public function __construct(
        public readonly Source $source,
        /** The token that applied, e.g. 'nofollow'. */
        public readonly string $directive,
        /** The crawler the directive named, or '' if unprefixed. */
        public readonly string $userAgent = '',
    ) {
    }

    /** Compact rendering, e.g. 'rel:nofollow' or 'meta-robots:googlebot:noindex'. */
    public function __toString(): string
    {
        if ($this->userAgent !== '') {
            return $this->source->value . ':' . $this->userAgent . ':' . $this->directive;
        }

        return $this->source->value . ':' . $this->directive;
    }
}
