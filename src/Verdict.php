<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * The combined answer for one anchor on one fetched page.
 */
final class Verdict
{
    /**
     * @param bool         $followable False when an applicable directive
     *                                 removes the link's ability to pass
     *                                 ranking signals.
     * @param bool         $indexable  False when an applicable directive keeps
     *                                 the page carrying the link out of the
     *                                 index.
     * @param list<Reason> $reasons    Every applicable restriction found, in
     *                                 source order: rel, then meta robots,
     *                                 then X-Robots-Tag.
     */
    public function __construct(
        public readonly bool $followable,
        public readonly bool $indexable,
        public readonly array $reasons = [],
    ) {
    }

    /** Whether the link is not both followable and indexable. */
    public function blocked(): bool
    {
        return !$this->followable || !$this->indexable;
    }

    /**
     * The reasons that came from one source.
     *
     * @return list<Reason>
     */
    public function reasonsFrom(Source $source): array
    {
        return array_values(array_filter(
            $this->reasons,
            static fn (Reason $r): bool => $r->source === $source,
        ));
    }

    /**
     * Compact rendering, e.g.
     * 'followable=false indexable=true (rel:nofollow)'.
     */
    public function __toString(): string
    {
        $head = sprintf(
            'followable=%s indexable=%s',
            $this->followable ? 'true' : 'false',
            $this->indexable ? 'true' : 'false',
        );

        if ($this->reasons === []) {
            return $head;
        }

        $parts = array_map(static fn (Reason $r): string => (string) $r, $this->reasons);

        return $head . ' (' . implode(', ', $parts) . ')';
    }
}
