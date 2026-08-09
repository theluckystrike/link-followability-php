<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * One robots instruction: an optional crawler name and the directive itself.
 *
 * Produced by {@see RobotsDirectives::parse()}. Values are lower-cased; the
 * raw fragment is kept so a caller can report exactly what was served.
 */
final class Directive
{
    /**
     * @param string $userAgent Crawler the directive was addressed to,
     *                          lower-cased, or '' when unprefixed and so
     *                          binding on every crawler.
     * @param string $value     The directive, lower-cased, e.g. 'noindex'.
     * @param string $raw       The fragment as it appeared, trimmed.
     */
    public function __construct(
        public readonly string $userAgent,
        public readonly string $value,
        public readonly string $raw,
    ) {
    }

    /**
     * Whether this directive binds the named crawler.
     *
     * An unprefixed directive binds every crawler. Matching is
     * case-insensitive. An empty $userAgent means "evaluate for a generic
     * crawler", under which only unprefixed directives apply.
     */
    public function appliesTo(string $userAgent): bool
    {
        if ($this->userAgent === '') {
            return true;
        }

        return strcasecmp($this->userAgent, $userAgent) === 0;
    }
}
