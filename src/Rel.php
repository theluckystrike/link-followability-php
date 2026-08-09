<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * Reader for the rel attribute of an anchor.
 *
 * rel is an unordered set of space-separated link types. Real publishing
 * forms also emit comma-separated lists, so both separators are accepted.
 */
final class Rel
{
    /** rel token that removes a link's ability to pass ranking signals. */
    public const NOFOLLOW = 'nofollow';

    /** User-generated content; treated by search engines as nofollow. */
    public const UGC = 'ugc';

    /** Paid or advertising placement; treated as nofollow. */
    public const SPONSORED = 'sponsored';

    /** The tokens that stop a link passing ranking signals. */
    public const BLOCKING = [self::NOFOLLOW, self::SPONSORED, self::UGC];

    /**
     * Split a rel attribute into lower-cased tokens, in the order they
     * appeared, without duplicates.
     *
     * @return list<string>
     */
    public static function tokens(string $rel): array
    {
        $fields = preg_split('/[\s,]+/', $rel, -1, PREG_SPLIT_NO_EMPTY);
        if ($fields === false) {
            return [];
        }

        $out = [];
        foreach ($fields as $field) {
            $token = strtolower($field);
            if (!in_array($token, $out, true)) {
                $out[] = $token;
            }
        }

        return $out;
    }

    /**
     * Whether the attribute contains a token that stops the link passing
     * ranking signals.
     */
    public static function blocksFollow(string $rel): bool
    {
        return self::blockingTokens($rel) !== [];
    }

    /**
     * The blocking tokens present, sorted so the result is stable regardless
     * of the order the publishing form wrote them in.
     *
     * @return list<string>
     */
    public static function blockingTokens(string $rel): array
    {
        $found = array_values(array_intersect(self::tokens($rel), self::BLOCKING));
        sort($found);

        return $found;
    }

    /** Whether the attribute carries a given token, case-insensitively. */
    public static function has(string $rel, string $token): bool
    {
        return in_array(strtolower($token), self::tokens($rel), true);
    }
}
